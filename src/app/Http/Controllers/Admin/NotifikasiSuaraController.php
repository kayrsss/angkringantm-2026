<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiSuaraController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $pengguna = $request->user();

        /*
         * Hanya Admin/Kasir dan Super Admin
         * yang memiliki akses notifikasi suara.
         */
        abort_unless(
            $pengguna instanceof User,
            401
        );

        abort_unless(
            $pengguna->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ])
            && $pengguna->canAccessPanel(
                Filament::getPanel('admin')
            ),
            403
        );

        /*
         * Ambil notifikasi terbaru milik pengguna.
         * Batasi pengambilan data agar tetap ringan.
         */
        $notifikasi = $pengguna->notifications()
            ->where('type', DatabaseNotification::class)
            ->where(
                'data->angkringan->event',
                'pesanan_customer_masuk'
            )
            ->where(
                'created_at',
                '>=',
                now()->subMinutes(10)
            )
            ->reorder('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(200)
            ->get([
                'id',
                'data',
                'created_at',
            ]);

        /*
         * Siapkan metadata untuk antrean audio FIFO.
         */
        $antrean = $notifikasi
            ->map(function ($item): ?array {
                $data = $item->data['angkringan'] ?? null;

                if (
                    ! is_array($data)
                    || empty($data['order_id'])
                    || empty($data['paid_timestamp'])
                ) {
                    return null;
                }

                /*
                 * Utamakan waktu asli pesanan dibuat.
                 *
                 * Notifikasi lama yang belum memiliki
                 * order_created_timestamp tetap didukung
                 * menggunakan paid_timestamp.
                 */
                $waktuPesanan = ! empty(
                    $data['order_created_timestamp']
                )
                    ? (int) $data['order_created_timestamp']
                    : (int) $data['paid_timestamp'];

                return [
                    'notification_id' =>
                        (string) $item->id,

                    'order_id' =>
                        (int) $data['order_id'],

                    'table_number' =>
                        $data['table_number'] ?? null,

                    'paid_at' =>
                        $data['paid_at'] ?? null,

                    'paid_timestamp' =>
                        (int) $data['paid_timestamp'],

                    'order_created_timestamp' =>
                        $waktuPesanan,

                    /*
                     * Waktu notifikasi dibuat.
                     * Tetap digunakan untuk penyaringan
                     * pada JavaScript.
                     */
                    'created_timestamp' =>
                        $item->created_at->getTimestamp(),
                ];
            })
            ->filter()
            ->unique('order_id')
            ->sortBy([
                ['order_created_timestamp', 'asc'],
                ['paid_timestamp', 'asc'],
                ['order_id', 'asc'],
            ])
            ->values();

        return response()
            ->json([
                'server_timestamp' =>
                    now()->getTimestamp(),

                'jumlah' =>
                    $antrean->count(),

                'antrean' =>
                    $antrean,
            ])
            ->header(
                'Cache-Control',
                'private, no-store'
            );
    }
}
