<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL') . '/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        /*
        |--------------------------------------------------------------------------
        | Supabase Storage via S3
        |--------------------------------------------------------------------------
        |
        | Production menggunakan Supabase Storage melalui S3.
        | Prioritas environment variable SUPABASE_S3_*.
        | Fallback ke AWS_* untuk kompatibilitas konfigurasi lama.
        |
        */

        's3' => [
            'driver' => 's3',

            'key' => trim((string) (
                env('SUPABASE_S3_ACCESS_KEY_ID')
                    ?: env('AWS_ACCESS_KEY_ID', '')
            )) ?: null,

            'secret' => trim((string) (
                env('SUPABASE_S3_SECRET_ACCESS_KEY')
                    ?: env('AWS_SECRET_ACCESS_KEY', '')
            )) ?: null,

            'region' => trim((string) (
                env('SUPABASE_S3_REGION')
                    ?: env('AWS_DEFAULT_REGION')
                    ?: 'ap-southeast-1'
            )) ?: 'ap-southeast-1',

            'bucket' => trim((string) (
                env('SUPABASE_S3_BUCKET')
                    ?: env('AWS_BUCKET', '')
            )) ?: null,

            'url' => trim((string) (
                env('SUPABASE_S3_URL')
                    ?: env('AWS_URL', '')
            )) ?: null,

            'endpoint' => trim((string) (
                env('SUPABASE_S3_ENDPOINT')
                    ?: env('AWS_ENDPOINT', '')
            )) ?: null,

            'use_path_style_endpoint' => filter_var(
                env('SUPABASE_S3_USE_PATH_STYLE_ENDPOINT')
                    ?? env('AWS_USE_PATH_STYLE_ENDPOINT')
                    ?? true,
                FILTER_VALIDATE_BOOLEAN
            ),

            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when
    | the `storage:link` Artisan command is executed.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
