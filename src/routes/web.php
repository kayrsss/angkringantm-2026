<?php


use App\Http\Controllers\Customer\BatalkanPesananCustomerController;
use App\Http\Controllers\Admin\CetakStrukController;
use App\Http\Controllers\Admin\NotifikasiSuaraController;
use App\Http\Controllers\Customer\BuatUlangQrisController;
use App\Http\Controllers\Customer\CekUlangPembayaranController;
use App\Http\Controllers\Customer\CheckoutCustomerController;
use App\Http\Controllers\NotifikasiMidtransController;
use App\Models\Meja;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\Inventory\KetersediaanStok;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Livewire untuk subfolder domain
|--------------------------------------------------------------------------
*/

Livewire::setUpdateRoute(function ($handle) {
    return Route::post(
        config('app.asset_prefix') . '/livewire/update',
        $handle
    );
});

Livewire::setScriptRoute(function ($handle) {
    return Route::get(
        config('app.asset_prefix') . '/livewire/livewire.js',
        $handle
    );
});

/*
|--------------------------------------------------------------------------
| Halaman Utama Angkringan Teras Malam
|--------------------------------------------------------------------------
|
| Pengunjung langsung diarahkan ke panel Admin.
| Jika belum login, Filament akan menampilkan halaman login.
| Halaman Welcome Laravel tidak lagi digunakan.
|
*/

Route::redirect('/', '/admin/login');

/*
|--------------------------------------------------------------------------
| Notifikasi Suara Admin/Kasir
|--------------------------------------------------------------------------
*/

Route::get(
    '/admin/notifikasi-suara',
    NotifikasiSuaraController::class
)
    ->middleware([
        'auth:web',
        'throttle:30,1,notifikasi-suara-admin',
    ])
    ->name('admin.notifikasi-suara');

/*
|--------------------------------------------------------------------------
| Cetak Struk Pembayaran Admin/Kasir
|--------------------------------------------------------------------------
|
| Controller memeriksa role Admin/Kasir serta pembayaran QRIS
| berhasil dengan nominal yang sesuai sebelum menampilkan struk.
|
*/

Route::get(
    '/admin/struk/{nomor}',
    CetakStrukController::class
)
    ->where('nomor', 'ORD-[0-9A-HJKMNP-TV-Z]{26}')
    ->middleware([
        'auth:web',
        'throttle:30,1',
    ])
    ->name('admin.struk.pesanan');

/*
|--------------------------------------------------------------------------
| Cetak Struk Pembelian Supplier
|--------------------------------------------------------------------------
|
| Hanya Admin/Kasir yang dapat mencetak struk.
| Data diambil dari transaksi restock yang sudah tersimpan.
|
*/

Route::get(
    '/admin/restock/{pesanan}/struk',
    function (\App\Models\PesananRestok $pesanan) {

        abort_unless(
            auth()->user()?->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ]),
            403
        );

        $pesanan->loadMissing([
            'pemasok',
            'rincian',
        ]);

        return response()
            ->view(
                'filament.admin.restock.struk-invoice',
                [
                    'pesanan' => $pesanan,
                ]
            )
            ->header(
                'Cache-Control',
                'private, no-store, max-age=0'
            );
    }
)
    ->whereNumber('pesanan')
    ->middleware([
        'auth:web',
        'throttle:30,1',
    ])
    ->name('admin.struk.restock');


/*
|--------------------------------------------------------------------------
| Menu Customer berdasarkan QR meja
|--------------------------------------------------------------------------
*/

Route::get('/menu/meja/{token}', function (string $token) {

    $meja = Meja::query()
        ->aktif()
        ->where('qr_token', $token)
        ->firstOrFail();

    /*
     * Periksa apakah tabel varian sudah tersedia.
     * Jika belum, menu produk lama tetap dapat dimuat.
     */
    $tabelVarianTersedia = Schema::hasTable(
        'product_variants'
    );

    /*
     * Ambil produk beserta stok.
     * Relasi varian dimuat hanya jika tabel tersedia.
     */
    $kueriProduk = Produk::query()
        ->availableForMenu()
        ->with('stok');

    if ($tabelVarianTersedia) {
        $kueriProduk->with('varian');
    }

    $produk = $kueriProduk
        ->orderBy('category_id')
        ->orderBy('name')
        ->get();

    /*
     * Ambil kategori aktif yang digunakan produk.
     */
    $kategori = collect();

    if (Schema::hasTable('categories')) {
        $kategori = DB::table('categories')
            ->whereIn(
                'id',
                $produk->pluck('category_id')->unique()->all()
            )
            ->pluck('name', 'id');
    }

    /*
     * Gunakan layanan stok yang sudah berjalan.
     */
    $layananStok = app(KetersediaanStok::class);

    /*
     * Siapkan data produk dan varian untuk Customer.
     */
    $daftarMenu = $produk->map(
        static function (Produk $item) use (
            $layananStok,
            $tabelVarianTersedia
        ): array {

            /*
             * Prioritas gambar:
             * 1. Foto lokal public/images/produk/
             * 2. Foto upload Admin
             * 3. Placeholder di Blade
             */
            $slugProduk = Str::slug(
                (string) $item->name
            );

            $imageUrl = null;
            $folderGambar = 'images/produk/';

            $formatGambar = [
                'jpg',
                'jpeg',
                'png',
                'webp',
            ];

            foreach ($formatGambar as $format) {
                $namaFile = $slugProduk . '.' . $format;

                $pathRelatif = $folderGambar . $namaFile;

                $pathFisik = public_path(
                    $pathRelatif
                );

                if (
                    is_file($pathFisik)
                    && filesize($pathFisik) > 0
                ) {
                    $imageUrl = asset(
                        $pathRelatif
                    );

                    break;
                }
            }

            if (
                $imageUrl === null
                && filled($item->image_path)
            ) {
                $imageUrl = Storage::disk('public')->url(
                    $item->image_path
                );
            }

            /*
             * Ambil seluruh varian dari relasi produk.
             * Termasuk varian nonaktif untuk mengetahui
             * apakah produk memang memiliki varian.
             */
            $seluruhVarian = $tabelVarianTersedia
                ? $item->varian
                : collect();

            /*
             * Hanya kirim varian aktif ke Customer.
             * Harga khusus digunakan jika tersedia.
             * Jika kosong, ikut harga produk utama.
             */
            $varianAktif = $seluruhVarian
                ->filter(
                    fn ($pilihan): bool =>
                        (bool) $pilihan->is_active
                )
                ->map(
                    static function ($pilihan) use ($item): array {
                        return [
                            'id' => (int) $pilihan->id,

                            'name' => (string) $pilihan->name,

                            'price' =>
                                $pilihan->price_override !== null
                                    ? (int) $pilihan->price_override
                                    : (int) $item->price,
                        ];
                    }
                )
                ->values()
                ->all();

            /*
             * Field lama dipertahankan.
             * Field baru:
             * - has_variants
             * - variants
             */
            return [
                'id' => (int) $item->id,

                'category_id' =>
                    (int) $item->category_id,

                'name' => (string) $item->name,

                'description' => (string) (
                    $item->description ?? ''
                ),

                'price' => (int) $item->price,

                'available' =>
                    $layananStok->stokTersedia($item),

                'image_url' => $imageUrl,

                'has_variants' =>
                    $seluruhVarian->isNotEmpty(),

                'variants' => $varianAktif,
            ];
        }
    );

    return response()
        ->view('customer.menu', compact(
            'meja',
            'kategori',
            'daftarMenu'
        ))
        ->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
})
    ->where(
        'token',
        '(?:[A-Za-z0-9]{48}|[A-Za-z0-9]{64})'
    )
    ->middleware('throttle:60,1')
    ->name('customer.menu');

/*
|--------------------------------------------------------------------------
| Checkout Customer
|--------------------------------------------------------------------------
*/

Route::post(
    '/customer/checkout',
    CheckoutCustomerController::class
)
    ->middleware('throttle:10,1')
    ->name('customer.checkout');

/*
|--------------------------------------------------------------------------
| Notifikasi Midtrans
|--------------------------------------------------------------------------
*/

Route::post(
    '/midtrans/notification',
    NotifikasiMidtransController::class
)->name('midtrans.notification');

/*
|--------------------------------------------------------------------------
| Halaman Pembayaran QRIS
|--------------------------------------------------------------------------
*/

Route::get('/pembayaran/{nomor}', function (string $nomor) {

    $pesanan = Pesanan::query()
        ->where('number', $nomor)
        ->with([
            'meja',
            'rincian',
            'riwayatPembayaran',
        ])
        ->firstOrFail();

    $pembayaran = $pesanan->riwayatPembayaran()
        ->orderByDesc('id')
        ->firstOrFail();

    abort_unless(
        $pembayaran->method === Pembayaran::METODE_QRIS,
        404
    );

    return response()
        ->view('customer.pembayaran', [
            'pesanan' => $pesanan,
            'pembayaran' => $pembayaran,
            'tampilan' => 'pembayaran',
        ])
        ->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
})
    ->where(
        'nomor',
        'ORD-[0-9A-HJKMNP-TV-Z]{26}'
    )
    ->middleware('throttle:60,1')
    ->name('customer.pembayaran');

/*
|--------------------------------------------------------------------------
| Halaman Status Pesanan
|--------------------------------------------------------------------------
*/

Route::get('/pesanan/{nomor}', function (string $nomor) {

    $pesanan = Pesanan::query()
        ->where('number', $nomor)
        ->with([
            'meja',
            'rincian',
            'riwayatPembayaran',
        ])
        ->firstOrFail();

    $pembayaran = $pesanan->riwayatPembayaran()
        ->orderByDesc('id')
        ->firstOrFail();

    return response()
        ->view('customer.pembayaran', [
            'pesanan' => $pesanan,
            'pembayaran' => $pembayaran,
            'tampilan' => 'status',
        ])
        ->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
})
    ->where(
        'nomor',
        'ORD-[0-9A-HJKMNP-TV-Z]{26}'
    )
    ->middleware('throttle:60,1')
    ->name('customer.pesanan.status');

/*
|--------------------------------------------------------------------------
| Polling Status Pembayaran
|--------------------------------------------------------------------------
*/

Route::get(
    '/pembayaran/{nomor}/status',

    function (string $nomor) {

        $pesanan = Pesanan::query()
            ->where('number', $nomor)
            ->firstOrFail();

        $pembayaran = $pesanan->riwayatPembayaran()
            ->orderByDesc('id')
            ->firstOrFail();

        return response()
            ->json([
                'status_pembayaran' =>
                    $pembayaran->status,

                'label_pembayaran' =>
                    Pembayaran::labelStatus(
                        (string) $pembayaran->status
                    ),

                'status_pesanan' =>
                    $pesanan->status,

                'label_pesanan' =>
                    Pesanan::labelStatus(
                        (string) $pesanan->status
                    ),

                'berhasil' =>
                    $pembayaran->status === Pembayaran::BERHASIL
                    && $pesanan->sudahDibayar(),

                'kedaluwarsa' =>
                    $pembayaran->status === Pembayaran::KEDALUWARSA
                    || $pesanan->status === Pesanan::KEDALUWARSA,

                'gagal' =>
                    $pembayaran->status === Pembayaran::GAGAL
                    || $pesanan->status === Pesanan::DIBATALKAN,

                'expires_at' =>
                    $pembayaran->expires_at?->toIso8601String(),
            ])
            ->header(
                'Cache-Control',
                'private, no-store'
            );
    }
)
    ->where(
        'nomor',
        'ORD-[0-9A-HJKMNP-TV-Z]{26}'
    )
    ->middleware('throttle:60,1,polling-pembayaran')
    ->name('customer.pembayaran.status');

/*
|--------------------------------------------------------------------------
| Cek Ulang Pembayaran Midtrans
|--------------------------------------------------------------------------
*/

/*
 |--------------------------------------------------------------------------
 | Batalkan Pesanan Customer Sebelum Pembayaran
 |--------------------------------------------------------------------------
 |
 | Hanya session Customer yang membuat pesanan
 | yang dapat meminta pembatalan.
 |
 | Controller memverifikasi status Midtrans
 | sebelum reservasi stok dilepaskan.
 |
 */

Route::post(
    '/pembayaran/{nomor}/batalkan',
    BatalkanPesananCustomerController::class
)
    ->where(
        'nomor',
        'ORD-[0-9A-HJKMNP-TV-Z]{26}'
    )

    ->middleware('throttle:5,1,batalkan-pesanan')
    ->name('customer.pembayaran.batalkan');



Route::post(
    '/pembayaran/{nomor}/cek-ulang',
    CekUlangPembayaranController::class
)
    ->where(
        'nomor',
        'ORD-[0-9A-HJKMNP-TV-Z]{26}'
    )
    ->middleware('throttle:5,1,cek-midtrans')
    ->name('customer.pembayaran.cek-ulang');

/*
|--------------------------------------------------------------------------
| Buat Ulang QRIS Kedaluwarsa
|--------------------------------------------------------------------------
*/

Route::post(
    '/pembayaran/{nomor}/buat-ulang',
    BuatUlangQrisController::class
)
    ->where(
        'nomor',
        'ORD-[0-9A-HJKMNP-TV-Z]{26}'
    )
    ->middleware('throttle:3,1')
    ->name('customer.pembayaran.buat-ulang');
require __DIR__ . '/customer-struk.php';