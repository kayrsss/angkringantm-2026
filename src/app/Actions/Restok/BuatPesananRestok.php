<?php

namespace App\Actions\Restok;

use App\Models\BarangPemasok;
use App\Models\Pemasok;
use App\Models\PesananRestok;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\DatabaseNotification;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class BuatPesananRestok
{
    public function jalankan(
        array $data,
        User $pengguna
    ): PesananRestok {
        // Samakan hak akses dengan Resource Admin.
        abort_unless(
            $pengguna->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ]),
            403,
            'Anda tidak memiliki akses membuat pesanan restok.'
        );

        $valid = Validator::make($data, [
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
                'max:20',
            ],

            'items.*.supplier_item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('supplier_items', 'id'),
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],
        ], [
            'items.required' =>
                'Pilih minimal satu barang.',

            'items.min' =>
                'Pilih minimal satu barang.',

            'items.max' =>
                'Maksimal 20 jenis barang dalam satu pesanan.',

            'items.*.supplier_item_id.distinct' =>
                'Barang yang sama tidak boleh dipilih dua kali.',

            'items.*.quantity.min' =>
                'Jumlah barang minimal satu.',
        ])->validate();

        $items = collect($valid['items'])->values();

        $ids = $items
            ->pluck('supplier_item_id')
            ->map(
                fn ($id): int => (int) $id
            );

        // Cegah barang duplikat dalam satu pesanan.
        if ($ids->unique()->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'items' =>
                    'Ada barang yang dipilih lebih dari sekali.',
            ]);
        }

        return DB::transaction(function () use (
            $valid,
            $items,
            $ids,
            $pengguna
        ): PesananRestok {

            // Ambil pemasok utama.
            $pemasok = Pemasok::query()
                ->where('singleton_key', 1)
                ->lockForUpdate()
                ->first();

            if (
                $pemasok === null
                || ! $pemasok->is_active
            ) {
                throw ValidationException::withMessages([
                    'items' =>
                        'Pemasok utama belum terdaftar atau sedang nonaktif.',
                ]);
            }

            // Ambil barang dari katalog Supplier,
            // bukan dari daftar menu Customer.
            //
            // Scope dapatDirestok() sudah memastikan:
            // - Barang aktif
            // - Pemasok aktif
            // - Nama barang tersedia
            // - Relasi produk opsional
            $barangKatalog = BarangPemasok::query()
                ->dapatDirestok()
                ->where('supplier_id', $pemasok->id)
                ->whereIn('id', $ids->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $rincian = [];
            $total = 0;

            foreach ($items as $item) {
                $idBarang = (int) $item['supplier_item_id'];
                $jumlah = (int) $item['quantity'];

                $barang = $barangKatalog->get($idBarang);

                if ($barang === null) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Ada barang yang tidak tersedia untuk direstok.',
                    ]);
                }

                // Gunakan nama barang Supplier sendiri.
                $namaBarang = trim(
                    (string) $barang->name
                );

                if (
                    $namaBarang === ''
                    || Str::length($namaBarang) > 120
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Nama barang Supplier tidak valid atau melebihi 120 karakter.',
                    ]);
                }

                // Pastikan satuan pembelian valid.
                if (
                    trim((string) $barang->unit) === ''
                    || trim((string) $barang->base_unit) === ''
                    || (int) $barang->pack_quantity < 1
                ) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Ada barang Supplier dengan satuan atau isi kemasan tidak valid.',
                    ]);
                }

                // Harga adalah harga per kemasan,
                // bukan harga per saset atau per pcs.
                $harga = (int) $barang->purchase_price;

                if ($harga <= 0) {
                    throw ValidationException::withMessages([
                        'items' =>
                            'Ada barang dengan harga beli tidak valid.',
                    ]);
                }

                // Contoh:
                // 2 renceng Good Day x Rp25.000
                // = Rp50.000.
                $subtotal = $jumlah * $harga;

                $total += $subtotal;

                $rincian[] = [
                    'supplier_item_id' => $barang->id,

                    // Boleh null untuk barang operasional
                    // seperti sedotan, gas, dan kertas nasi.
                    'product_id' => $barang->product_id,

                    // Snapshot nama barang saat dipesan.
                    'product_name' => $namaBarang,

                    'supplier_sku' =>
                        $barang->supplier_sku,

                    // Jumlah kemasan yang dipesan.
                    'quantity' => $jumlah,

                    'received_quantity' => 0,

                    // Harga per kemasan.
                    'unit_price' => $harga,

                    'line_total' => $subtotal,
                ];
            }

            // Buat pesanan restok.
            $pesanan = PesananRestok::create([
                'number' =>
                    'RST-' .
                    now()->format('Ymd') .
                    '-' .
                    (string) Str::ulid(),

                'supplier_id' => $pemasok->id,

                'created_by' => $pengguna->id,

                'status' => PesananRestok::DIAJUKAN,

                'total_amount' => $total,

                'notes' => $valid['notes'] ?? null,

                'submitted_at' => now(),
            ]);

            // Simpan seluruh rincian barang.
            foreach ($rincian as $baris) {
                $pesanan->rincian()->create($baris);
            }

            // Catat aktivitas untuk Audit Trail.
            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,

                'action' => 'create',

                'entity_type' => 'restock_order',

                'entity_id' => $pesanan->id,

                'before' => null,

                'after' => [
                    'number' => $pesanan->number,
                    'supplier_id' => $pemasok->id,
                    'status' => $pesanan->status,
                    'total_amount' => $total,
                    'items' => $rincian,
                ],

                'ip_address' => request()->ip(),
            ]);

            /*
             |--------------------------------------------------------------------------
             | NOTIFIKASI PESANAN RESTOK SUPPLIER
             |--------------------------------------------------------------------------
             |
             | Notifikasi dikirim setelah transaksi
             | database berhasil di-commit.
             |
             | Jika transaksi gagal atau rollback,
             | notifikasi tidak akan dikirim.
             |
             */

            $pesananId = (int) $pesanan->getKey();

            DB::afterCommit(function () use (
                $pesananId
            ): void {
                try {
                    $this->kirimNotifikasiSupplier(
                        $pesananId
                    );
                } catch (Throwable $exception) {
                    // Kesalahan notifikasi dicatat.
                    // Pesanan yang berhasil disimpan
                    // tidak dibatalkan.
                    report($exception);
                }
            });

            return $pesanan->load([
                'pemasok',
                'rincian',
            ]);

        }, 3);
    }

    /*
     |--------------------------------------------------------------------------
     | PENGIRIMAN NOTIFIKASI SUPPLIER
     |--------------------------------------------------------------------------
     */

    private function kirimNotifikasiSupplier(
        int $pesananId
    ): void {

        // Ambil pesanan yang telah disimpan.
        $pesanan = PesananRestok::query()
            ->find($pesananId);

        if ($pesanan === null) {
            return;
        }

        // Notifikasi khusus pesanan baru.
        if (
            $pesanan->status !== PesananRestok::DIAJUKAN
        ) {
            return;
        }

        /*
         * Tentukan akun penerima.
         *
         * Hanya akun dengan role supplier
         * yang menerima notifikasi restok.
         */
        $penerima = User::query()
            ->whereHas(
                'roles',
                function (Builder $query): void {
                    $query->where(
                        'name',
                        'supplier'
                    );
                }
            )
            ->get();

        if ($penerima->isEmpty()) {
            return;
        }

        $panelSupplier = Filament::getPanel(
            'supplier'
        );

        $totalPembayaran = 'Rp ' . number_format(
            (int) $pesanan->total_amount,
            0,
            ',',
            '.'
        );

        /*
         * Kirim notifikasi ke setiap akun
         * Supplier yang memiliki akses panel.
         */
        foreach ($penerima as $pengguna) {

            if (
                ! $pengguna->canAccessPanel(
                    $panelSupplier
                )
            ) {
                continue;
            }

            try {
                $notifikasi = Notification::make()
                    ->title('Pesanan Restok Baru')
                    ->body(
                        'Ada pesanan restok baru dari Admin/Kasir.' .
                        "\n\n" .
                        'Nomor: ' . $pesanan->number .
                        "\n\n" .
                        'Total: ' . $totalPembayaran .
                        "\n\n" .
                        'Status: Diajukan'
                    )
                    ->icon('heroicon-o-shopping-cart')
                    ->success();

                /*
                 * Pertahankan format notifikasi
                 * database bawaan Filament.
                 */
                $data = $notifikasi->getDatabaseMessage();

                /*
                 * Metadata pesanan restok.
                 */
                $data['angkringan'] = [
                    'event' => 'pesanan_restok_masuk',

                    'restock_order_id' =>
                        (int) $pesanan->getKey(),

                    'restock_order_number' =>
                        (string) $pesanan->number,

                    'status' =>
                        (string) $pesanan->status,

                    'total_amount' =>
                        (int) $pesanan->total_amount,
                ];

                /*
                 * Simpan notifikasi langsung
                 * ke tabel notifications.
                 */
                $pengguna->notifyNow(
                    new DatabaseNotification($data)
                );

            } catch (Throwable $exception) {
                // Gagal mengirim kepada satu akun
                // tidak menghentikan penerima lain.
                report($exception);
            }
        }
    }
}
