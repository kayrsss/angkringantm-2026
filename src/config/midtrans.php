<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Midtrans Environment
    |--------------------------------------------------------------------------
    |
    | false = Sandbox (pengembangan dan pengujian)
    | true  = Production (transaksi sebenarnya)
    |
    */
    'is_production' => (bool) env(
        'MIDTRANS_IS_PRODUCTION',
        false
    ),

    /*
    |--------------------------------------------------------------------------
    | Midtrans Server Key
    |--------------------------------------------------------------------------
    |
    | Digunakan untuk autentikasi permintaan API
    | Midtrans, termasuk membuat QRIS dan
    | memeriksa status pembayaran.
    |
    | Kunci disimpan di file .env.
    |
    */
    'server_key' => env(
        'MIDTRANS_SERVER_KEY'
    ),

    /*
    |--------------------------------------------------------------------------
    | Midtrans Signature Secret Key
    |--------------------------------------------------------------------------
    |
    | Digunakan untuk memverifikasi signature
    | notifikasi pembayaran dari Midtrans.
    |
    | Pada integrasi lama, nilainya dapat sama
    | dengan Server Key.
    |
    | Pada konfigurasi Midtrans yang baru,
    | Signature Secret Key dapat berbeda.
    |
    | Nilainya dibaca dari file .env.
    |
    */
    'signature_secret_key' => env(
        'MIDTRANS_SIGNATURE_SECRET_KEY'
    ),

    /*
    |--------------------------------------------------------------------------
    | QRIS Acquirer
    |--------------------------------------------------------------------------
    |
    | Penyedia QRIS yang digunakan aplikasi.
    |
    | Default: GoPay.
    |
    */
    'qris_acquirer' => env(
        'MIDTRANS_QRIS_ACQUIRER',
        'gopay'
    ),
];
