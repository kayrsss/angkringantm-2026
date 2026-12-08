<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->foreignId('product_id')
                ->primary()
                ->constrained('products')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(0);

            $table->timestamps();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement(
                'ALTER TABLE stocks
                 ADD CONSTRAINT chk_stocks_quantity
                 CHECK (quantity >= 0)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};