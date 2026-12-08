<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipment_statuses', function (Blueprint $table) {
            $table->string('nama_pengantar', 100)
                ->nullable();

            $table->string('no_hp_pengantar', 20)
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shipment_statuses', function (Blueprint $table) {
            $table->dropColumn([
                'nama_pengantar',
                'no_hp_pengantar',
            ]);
        });
    }
};
