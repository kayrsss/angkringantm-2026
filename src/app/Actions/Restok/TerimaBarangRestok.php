<?php

namespace App\Actions\Restok;

use App\Models\BarangPemasok;
use App\Models\MutasiStok;
use App\Models\PenerimaanBarang;
use App\Models\PesananRestok;
use App\Models\Produk;
use App\Models\RincianPesananRestok;
use App\Models\RiwayatAktivitas;
use App\Models\RiwayatPengiriman;
use App\Models\Stok;
use App\Models\User;
use App\Services\Inventory\SinkronkanPeringatanStok;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TerimaBarangRestok
{
    public function __construct(
        protected SinkronkanPeringatanStok $peringatanStok
    ) {
    }

    public function jalankan(
        PesananRestok $pesanan,
        array $items,
        User $pengguna,
        ?string $catatan = null
    ): PenerimaanBarang {
        abort_unless(
            $pengguna->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ]),
            403,
            'Anda tidak memiliki akses menerima barang restok.'
        );

        $data = Validator::make([
            'items' => $items,
            'notes' => $catatan,
        ], [
            'items' => [
                'required',
                'array',
                'min:1',
                'max:20',
            ],
            'items.*.restock_order_item_id' => [
                'required',
                'integer',
                'distinct',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'items.max' =>
                'Maksimal 20 jenis barang per penerimaan.',
            'items.*.restock_order_item_id.distinct' =>
                'Barang yang sama tidak boleh dipilih dua kali.',
        ])->validate();

        $barisMasuk = collect($data['items'])->values();

        $ids = $barisMasuk
            ->pluck('restock_order_item_id')
            ->map(fn ($id): int => (int) $id);

        if ($ids->unique()->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'items' =>
                    'Barang yang sama dipilih lebih dari sekali.',
            ]);
        }

        return DB::transaction(function () use (
            $pesanan,
            $barisMasuk,
            $ids,
            $data,
            $pengguna
        ): PenerimaanBarang {

            $pesananTerkunci = PesananRestok::query()
                ->whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($pesananTerkunci->status, [
                PesananRestok::DIKIRIM,
                PesananRestok::DITERIMA_SEBAGIAN,
            ], true)) {
                throw ValidationException::withMessages([
                    'restock_order_id' =>
                        'Barang hanya boleh diterima ' .
                        'setelah pesanan dikirim.',
                ]);
            }

            $rincianTerkunci = RincianPesananRestok::query()
                ->where(
                    'restock_order_id',
                    $pesananTerkunci->id
                )
                ->whereIn('id', $ids->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($rincianTerkunci->count() !== $ids->count()) {
                throw ValidationException::withMessages([
                    'items' =>
                        'Ada barang yang bukan bagian ' .
                        'dari pesanan ini.',
                ]);
            }

            // Ambil informasi kemasan barang Supplier.
            $supplierItemIds = $rincianTerkunci
                ->pluck('supplier_item_id')
                ->unique()
                ->sort()
                ->values();

            $katalogTerkunci = BarangPemasok::query()
                ->whereIn('id', $supplierItemIds->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (
                $katalogTerkunci->count()
                !== $supplierItemIds->count()
            ) {
                throw ValidationException::withMessages([
                    'items' =>
                        'Ada barang katalog Supplier ' .
                        'yang tidak ditemukan.',
                ]);
            }

            $barangDiterima = [];
            $tambahanPerProduk = [];

            foreach ($barisMasuk as $baris) {
                $idRincian =
                    (int) $baris['restock_order_item_id'];

                $jumlahKemasan =
                    (int) $baris['quantity'];

                $rincian = $rincianTerkunci->get(
                    $idRincian
                );

                $barang = $katalogTerkunci->get(
                    $rincian->supplier_item_id
                );

                if (
                    (int) $barang->supplier_id
                    !== (int) $pesananTerkunci->supplier_id
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Barang tidak berasal dari ' .
                            'Supplier pesanan.',
                    ]);
                }

                $sisa =
                    (int) $rincian->quantity
                    - (int) $rincian->received_quantity;

                if ($jumlahKemasan > $sisa) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Penerimaan ' .
                            $rincian->product_name .
                            ' melebihi sisa pesanan (' .
                            $sisa . ').',
                    ]);
                }

                $isiKemasan =
                    (int) $barang->pack_quantity;

                if ($isiKemasan < 1) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Isi kemasan ' .
                            $rincian->product_name .
                            ' tidak valid.',
                    ]);
                }

                // Tidak semua barang Supplier
                // terhubung ke menu Customer.
                $productId =
                    $rincian->product_id === null
                        ? null
                        : (int) $rincian->product_id;

                // Konversi hanya dilakukan jika ada
                // pemetaan langsung ke produk Customer.
                //
                // Asumsi: satu isi kemasan setara
                // dengan satu unit stok produk terkait.
                $stokBertambah =
                    $productId === null
                        ? 0
                        : $jumlahKemasan * $isiKemasan;

                if ($stokBertambah > 2147483647) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Perubahan stok melebihi ' .
                            'batas sistem.',
                    ]);
                }

                if ($productId !== null) {
                    $tambahanPerProduk[$productId] =
                        (
                            $tambahanPerProduk[$productId]
                            ?? 0
                        ) + $stokBertambah;
                }

                $barangDiterima[] = [
                    'rincian' => $rincian,
                    'supplier_item_id' =>
                        (int) $barang->id,
                    'product_id' => $productId,
                    'quantity' => $jumlahKemasan,
                    'pack_quantity' => $isiKemasan,
                    'unit' => $barang->unit,
                    'base_unit' => $barang->base_unit,
                    'stock_change' => $stokBertambah,
                ];
            }

            // Hanya produk yang benar-benar dipetakan
            // yang boleh mengubah tabel stocks.
            $productIds = collect(
                array_keys($tambahanPerProduk)
            )
                ->sort()
                ->values();

            if ($productIds->isNotEmpty()) {
                $produkTerkunci = Produk::withTrashed()
                    ->whereIn(
                        'id',
                        $productIds->all()
                    )
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if (
                    $produkTerkunci->count()
                    !== $productIds->count()
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Ada menu terkait yang ' .
                            'tidak ditemukan.',
                    ]);
                }

                foreach ($productIds as $productId) {
                    Stok::query()->firstOrCreate(
                        [
                            'product_id' => $productId,
                        ],
                        [
                            'quantity' => 0,
                        ]
                    );
                }
            }

            $stokTerkunci = Stok::query()
                ->whereIn(
                    'product_id',
                    $productIds->all()
                )
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            // Cegah jumlah stok melampaui
            // batas unsigned integer database.
            foreach (
                $tambahanPerProduk
                as $productId => $tambahan
            ) {
                $stok = $stokTerkunci->get(
                    $productId
                );

                if (
                    $stok === null
                    || $tambahan >
                        4294967295 - (int) $stok->quantity
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Jumlah stok melebihi ' .
                            'batas penyimpanan.',
                    ]);
                }
            }

            // Simpan dokumen penerimaan barang.
            $penerimaan = PenerimaanBarang::create([
                'number' =>
                    'TRM-' .
                    now()->format('Ymd') .
                    '-' .
                    (string) Str::ulid(),

                'restock_order_id' =>
                    $pesananTerkunci->id,

                'received_by' => $pengguna->id,

                'received_at' => now(),

                'notes' => $data['notes'] ?? null,
            ]);

            $rincianAudit = [];

            foreach ($barangDiterima as $baris) {
                $rincian = $baris['rincian'];

                $jumlahKemasan = $baris['quantity'];

                $productId = $baris['product_id'];

                $stokBertambah =
                    $baris['stock_change'];

                $stokSebelum = null;
                $stokSesudah = null;

                // Jumlah yang dicatat di penerimaan
                // adalah jumlah kemasan pembelian.
                $penerimaan->rincian()->create([
                    'restock_order_item_id' =>
                        $rincian->id,

                    'product_id' => $productId,

                    'quantity' => $jumlahKemasan,
                ]);

                // Tambah jumlah kemasan yang diterima.
                $rincian->update([
                    'received_quantity' =>
                        (int) $rincian->received_quantity
                        + $jumlahKemasan,
                ]);

                // Hanya update stok Customer jika
                // ada pemetaan produk yang sesuai.
                if ($productId !== null) {
                    $stok = $stokTerkunci->get(
                        $productId
                    );

                    $stokSebelum =
                        (int) $stok->quantity;

                    $stokSesudah =
                        $stokSebelum + $stokBertambah;

                    $stok->update([
                        'quantity' => $stokSesudah,
                    ]);

                    MutasiStok::create([
                        'product_id' => $productId,

                        'type' => 'restock',

                        'quantity_change' =>
                            $stokBertambah,

                        'quantity_before' =>
                            $stokSebelum,

                        'quantity_after' =>
                            $stokSesudah,

                        'reference_type' =>
                            PenerimaanBarang::class,

                        'reference_id' =>
                            $penerimaan->id,

                        'reason' =>
                            'Penerimaan barang ' .
                            $penerimaan->number,

                        'created_by' => $pengguna->id,
                    ]);
                }

                // Seluruh barang, termasuk barang
                // tanpa product_id, masuk audit trail.
                $rincianAudit[] = [
                    'supplier_item_id' =>
                        $baris['supplier_item_id'],

                    'restock_order_item_id' =>
                        $rincian->id,

                    'product_id' => $productId,

                    'quantity_received' =>
                        $jumlahKemasan,

                    'unit' => $baris['unit'],

                    'pack_quantity' =>
                        $baris['pack_quantity'],

                    'base_unit' => $baris['base_unit'],

                    'stock_quantity_added' =>
                        $stokBertambah,

                    'stock_before' =>
                        $stokSebelum,

                    'stock_after' =>
                        $stokSesudah,
                ];
            }

            // Pesanan selesai jika semua rincian
            // sudah diterima sepenuhnya.
            $sudahLengkap =
                ! RincianPesananRestok::query()
                    ->where(
                        'restock_order_id',
                        $pesananTerkunci->id
                    )
                    ->whereColumn(
                        'received_quantity',
                        '<',
                        'quantity'
                    )
                    ->exists();

            $statusLama = $pesananTerkunci->status;

            $statusBaru = $sudahLengkap
                ? PesananRestok::SELESAI
                : PesananRestok::DITERIMA_SEBAGIAN;

            $perubahan = [
                'status' => $statusBaru,
            ];

            if ($sudahLengkap) {
                $perubahan['completed_at'] = now();
            }

            $pesananTerkunci->update($perubahan);

            if ($statusLama !== $statusBaru) {
                RiwayatPengiriman::create([
                    'restock_order_id' =>
                        $pesananTerkunci->id,

                    'from_status' => $statusLama,

                    'to_status' => $statusBaru,

                    'notes' =>
                        'Penerimaan barang ' .
                        $penerimaan->number,

                    'created_by' => $pengguna->id,
                ]);
            }

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,

                'action' => 'goods_received',

                'entity_type' => 'goods_receipt',

                'entity_id' => $penerimaan->id,

                'before' => null,

                'after' => [
                    'restock_order_id' =>
                        $pesananTerkunci->id,

                    'receipt_number' =>
                        $penerimaan->number,

                    'status_before' => $statusLama,

                    'status_after' => $statusBaru,

                    'items' => $rincianAudit,
                ],

                'ip_address' => request()->ip(),
            ]);

            // Hanya sinkronkan peringatan stok
            // produk Customer yang berubah.
            foreach ($productIds as $productId) {
                $this->peringatanStok->jalankan(
                    (int) $productId
                );
            }

            return $penerimaan->load([
                'pesananRestok',
                'rincian',
                'penerima',
            ]);
        }, 3);
    }
}
