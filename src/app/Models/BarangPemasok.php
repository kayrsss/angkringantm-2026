<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use LogicException;

class BarangPemasok extends Model
{
    protected $table = 'supplier_items';

    protected $fillable = [
        'supplier_id',
        'product_id',
        'name',
        'unit',
        'pack_quantity',
        'base_unit',
        'supplier_sku',
        'purchase_price',
        'stock_quantity',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'supplier_id' => 'integer',
        'product_id' => 'integer',
        'pack_quantity' => 'integer',
        'purchase_price' => 'integer',
        'stock_quantity' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Supplier pemilik barang katalog.
     */
    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(
            Pemasok::class,
            'supplier_id'
        );
    }

    /**
     * Menu Customer yang terkait dengan barang.
     *
     * Hubungan ini opsional.
     * Tidak semua barang Supplier adalah menu Customer.
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(
            Produk::class,
            'product_id'
        )->withTrashed();
    }

    /**
     * Hanya barang yang aktif.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Barang yang dapat dipilih untuk restock.
     *
     * Syarat:
     * - Barang memiliki nama katalog Supplier.
     * - Barang aktif.
     * - Supplier aktif.
     * - Jika terhubung ke menu Customer,
     *   menu tersebut harus aktif dan tidak dihapus.
     *
     * Barang tanpa product_id tetap dapat direstock.
     */
    public function scopeDapatDirestok(
        Builder $query
    ): Builder {
        return $query
            ->whereNotNull('name')
            ->where('is_active', true)
            ->whereHas(
                'pemasok',
                function (Builder $pemasok): void {
                    $pemasok
                        ->where('singleton_key', 1)
                        ->where('is_active', true);
                }
            )
            ->where(
                function (Builder $barang): void {
                    $barang
                        ->whereNull('product_id')
                        ->orWhereHas(
                            'produk',
                            function (Builder $produk): void {
                                $produk
                                    ->where('is_active', true)
                                    ->whereNull('deleted_at');
                            }
                        );
                }
            );
    }

    /**
     * Memeriksa apakah barang sudah pernah tercatat pada pesanan restock.
     */
    public function sudahDigunakanDalamRestok(): bool
    {
        return DB::table('restock_order_items')
            ->where('supplier_item_id', $this->getKey())
            ->exists();
    }

    /**
     * Memeriksa apakah barang sedang terlibat pada pesanan restock aktif.
     */
    public function terlibatRestokAktif(): bool
    {
        return DB::table('restock_order_items')
            ->join(
                'restock_orders',
                'restock_orders.id',
                '=',
                'restock_order_items.restock_order_id'
            )
            ->where(
                'restock_order_items.supplier_item_id',
                $this->getKey()
            )
            ->whereIn('restock_orders.status', [
                PesananRestok::DIAJUKAN,
                PesananRestok::DIKONFIRMASI,
                PesananRestok::DIPROSES,
                PesananRestok::DIKIRIM,
                PesananRestok::DITERIMA_SEBAGIAN,
            ])
            ->exists();
    }

    /**
     * Memeriksa apakah barang masih memiliki persediaan gudang Supplier.
     */
    public function memilikiStokSupplier(): bool
    {
        return (int) $this->stock_quantity > 0;
    }

    /**
     * Menentukan apakah satuan dan isi kemasan boleh diubah.
     */
    public function bolehUbahSatuanKemasan(): bool
    {
        return ! $this->memilikiStokSupplier()
            && ! $this->terlibatRestokAktif();
    }

    /**
     * Memberikan alasan penguncian satuan dan isi kemasan jika ada.
     */
    public function alasanSatuanKemasanTerkunci(): ?string
    {
        $stokTersedia = $this->memilikiStokSupplier();
        $restokAktif = $this->terlibatRestokAktif();

        if ($stokTersedia && $restokAktif) {
            return 'Satuan dan isi kemasan tidak dapat diubah ' .
                'karena stok gudang Supplier masih tersedia (' .
                number_format((int) $this->stock_quantity, 0, ',', '.') .
                ' ' . $this->unit . ') dan barang masih terlibat ' .
                'dalam pesanan restock aktif.';
        }

        if ($restokAktif) {
            return 'Satuan dan isi kemasan tidak dapat diubah ' .
                'selama barang masih terlibat dalam pesanan ' .
                'restock aktif.';
        }

        if ($stokTersedia) {
            return 'Satuan dan isi kemasan tidak dapat diubah ' .
                'karena stok gudang Supplier masih tersedia (' .
                number_format((int) $this->stock_quantity, 0, ',', '.') .
                ' ' . $this->unit . '). Kosongkan persediaan di ' .
                'portal Supplier terlebih dahulu jika ingin mengubah satuan.';
        }

        return null;
    }

    /**
     * Aturan menjaga integritas data katalog.
     */
    protected static function booted(): void
    {
        static::updating(
            function (BarangPemasok $barang): void {

                // Barang yang sudah terdaftar tidak boleh
                // dipindahkan ke supplier lain.
                if ($barang->isDirty('supplier_id')) {
                    throw new LogicException(
                        'Pemasok barang tidak boleh diubah ' .
                        'setelah barang didaftarkan.'
                    );
                }

                // Pemetaan produk boleh diperbarui jika
                // barang belum pernah digunakan dalam
                // pesanan restock.
                if (
                    $barang->isDirty('product_id')
                    && $barang->sudahDigunakanDalamRestok()
                ) {
                    throw new LogicException(
                        'Hubungan produk tidak dapat ' .
                        'diubah karena barang sudah ' .
                        'digunakan dalam pesanan restock.'
                    );
                }

                // Satuan dan isi kemasan hanya boleh diubah bila
                // stok gudang Supplier kosong dan tidak ada restock aktif.
                if ($barang->isDirty([
                    'unit',
                    'pack_quantity',
                    'base_unit',
                ])) {
                    $stokTersimpan = (int) (
                        DB::table('supplier_items')
                            ->where('id', $barang->getKey())
                            ->value('stock_quantity') ?? 0
                    );

                    if (
                        $stokTersimpan > 0
                        || $barang->terlibatRestokAktif()
                    ) {
                        throw new LogicException(
                            'Satuan dan isi kemasan hanya dapat ' .
                            'diubah jika stok gudang Supplier bernilai 0 ' .
                            'dan tidak terdapat pesanan restock aktif.'
                        );
                    }
                }
            }
        );

        // Barang tidak boleh dihapus agar riwayat
        // transaksi restock tetap terjaga.
        static::deleting(
            function (): void {
                throw new LogicException(
                    'Barang katalog tidak boleh dihapus. ' .
                    'Nonaktifkan barang jika sudah ' .
                    'tidak tersedia.'
                );
            }
        );
    }
}
