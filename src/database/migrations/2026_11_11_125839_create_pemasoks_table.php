<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();

            $table->unsignedTinyInteger('singleton_key')
                ->default(1)
                ->unique();

            $table->string('name', 150);

            $table->string('contact_name', 150)->nullable();

            $table->string('phone', 30)->nullable();

            $table->string('email', 150)->nullable();

            $table->text('address')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        if (in_array(
            DB::getDriverName(),
            ['mysql', 'mariadb'],
            true
        )) {
            DB::statement(
                'ALTER TABLE suppliers
                 ADD CONSTRAINT chk_suppliers_singleton
                 CHECK (singleton_key = 1)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
