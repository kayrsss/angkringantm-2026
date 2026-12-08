<?php

namespace App\Services\Inventory;

use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Support\Facades\DB;

class KetersediaanStok
{
    /**
     * Reservasi dihitung untuk semua status pesanan aktif.
     *
     * PRD opsi B:
     * - Menunggu Pembayaran: stok sudah dipesan sementara.
     * - Dibuat / Diterima / Diproses: stok tetap ditahan.
     * - Selesai: stok fisik sudah dikurangi, bukan reservasi lagi.
     * - Dibatalkan / Kedaluwarsa: stok kembali tersedia.
     *
     * Status lama tetap dihitung agar pesanan lama
     * tidak menyebabkan penjualan melebihi stok.
     */
    public function jumlahReservasi(int $productId): int
    {
        $statusReservasi = [
            Pesanan::MENUNGGU_PEMBAYARAN,
            Pesanan::DIBUAT,
            Pesanan::DITERIMA,
            Pesanan::DIPROSES,
            Pesanan::DIBAYAR,
            Pesanan::SIAP_DIANTAR,
        ];

        return (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $productId)
            ->whereIn('orders.status', $statusReservasi)
            ->sum('order_items.quantity');
    }

    /**
     * Stok tersedia untuk Customer = stok fisik - reservasi.
     */
    public function stokTersedia(Produk $produk): int
    {
        $stokFisik = $this->stokFisik($produk);
        $jumlahReservasi = $this->jumlahReservasi((int) $produk->id);

        return max(0, $stokFisik - $jumlahReservasi);
    }

    /**
     * Stok produk yang benar-benar tercatat di tabel stocks.
     */
    public function stokFisik(Produk $produk): int
    {
        return (int) ($produk->stok?->quantity ?? 0);
    }
}
