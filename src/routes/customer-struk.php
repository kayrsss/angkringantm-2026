<?php

use App\Http\Controllers\Customer\CetakStrukCustomerController;
use App\Http\Controllers\Customer\DownloadStrukCustomerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REV-STRUK-02 — Struk Customer
|--------------------------------------------------------------------------
|
| Customer tidak perlu login Admin.
|
| Semua akses tetap diperiksa oleh controller:
| - Token khusus dari session Customer
| - Hash token yang tersimpan di database
| - Pembayaran QRIS berstatus berhasil
| - Nominal pembayaran sesuai total pesanan
|
| Route tidak mengubah transaksi, pembayaran,
| stok, maupun status pesanan.
|
*/

/*
|--------------------------------------------------------------------------
| 1. Lihat dan cetak struk Customer
|--------------------------------------------------------------------------
*/

Route::get(
    '/customer/struk/{nomor}',
    CetakStrukCustomerController::class
)
    ->where(
        'nomor',
        'ORD-[0-9A-HJKMNP-TV-Z]{26}'
    )
    ->middleware([
        'web',
        'throttle:30,1',
    ])
    ->name('customer.struk.pesanan');

/*
|--------------------------------------------------------------------------
| 2. Download PDF struk Customer
|--------------------------------------------------------------------------
*/

Route::get(
    '/customer/struk/{nomor}/pdf',
    DownloadStrukCustomerController::class
)
    ->where(
        'nomor',
        'ORD-[0-9A-HJKMNP-TV-Z]{26}'
    )
    ->middleware([
        'web',
        'throttle:15,1',
    ])
    ->name('customer.struk.pdf');
