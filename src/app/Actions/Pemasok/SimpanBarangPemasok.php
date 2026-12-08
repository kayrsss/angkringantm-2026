<?php

namespace App\Actions\Pemasok;

use App\Models\BarangPemasok;
use App\Models\Pemasok;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SimpanBarangPemasok
{
    private const KOLOM_AUDIT = [
        'supplier_id',
        'product_id',
        'name',
        'unit',
        'pack_quantity',
        'base_unit',
        'supplier_sku',
        'purchase_price',
        'notes',
        'is_active',
    ];

    private function periksaAkses(User $pengguna): void
    {
        abort_unless(
            $pengguna->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ]),
            403,
            'Anda tidak memiliki akses mengelola katalog pemasok.'
        );
    }

    /**
     * Menormalkan nilai input teks sebelum validasi.
     */
    private function normalisasiInput(array $data): array
    {
        foreach (['name', 'unit', 'base_unit'] as $field) {
            if (
                array_key_exists($field, $data)
                && is_string($data[$field])
            ) {
                $data[$field] = trim($data[$field]);
            }
        }

        $data['supplier_sku'] =
            trim((string) ($data['supplier_sku'] ?? '')) ?: null;

        if (array_key_exists('notes', $data)) {
            $catatan = trim((string) ($data['notes'] ?? ''));
            $data['notes'] = $catatan === '' ? null : $catatan;
        }

        if (
            array_key_exists('product_id', $data)
            && $data['product_id'] === ''
        ) {
            $data['product_id'] = null;
        }

        return $data;
    }

    /**
     * Aturan validasi bersama untuk buat dan ubah katalog.
     */
    private function aturanValidasi(
        Pemasok $pemasok,
        ?BarangPemasok $barang = null
    ): array {
        $wajibSaatBuat = $barang === null
            ? ['required']
            : ['sometimes', 'required'];

        $productUnique = Rule::unique(
            'supplier_items',
            'product_id'
        )->where('supplier_id', $pemasok->id);

        $skuUnique = Rule::unique(
            'supplier_items',
            'supplier_sku'
        )->where('supplier_id', $pemasok->id);

        if ($barang !== null) {
            $productUnique->ignore($barang->id);
            $skuUnique->ignore($barang->id);
        }

        return [
            'name' => [
                ...$wajibSaatBuat,
                'string',
                'max:120',
            ],
            'unit' => [
                ...$wajibSaatBuat,
                'string',
                'max:80',
            ],
            'pack_quantity' => [
                ...$wajibSaatBuat,
                'integer',
                'min:1',
                'max:4294967295',
            ],
            'base_unit' => [
                ...$wajibSaatBuat,
                'string',
                'max:40',
            ],
            'product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
                $productUnique,
            ],
            'supplier_sku' => [
                'nullable',
                'string',
                'max:60',
                $skuUnique,
            ],
            'purchase_price' => [
                'required',
                'integer',
                'min:1',
                'max:4294967295',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }

    private function pesanValidasi(bool $sedangUbah): array
    {
        return [
            'name.required' =>
                'Nama barang supplier wajib diisi.',
            'name.max' =>
                'Nama barang supplier maksimal 120 karakter.',
            'unit.required' =>
                'Satuan pembelian wajib diisi.',
            'pack_quantity.required' =>
                'Isi per kemasan wajib diisi.',
            'pack_quantity.min' =>
                'Isi per kemasan minimal 1.',
            'base_unit.required' =>
                'Satuan isi kemasan wajib diisi.',
            'product_id.unique' => $sedangUbah
                ? 'Produk ini sudah terhubung dengan barang lain ' .
                    'pada katalog pemasok.'
                : 'Produk ini sudah terdaftar dalam katalog pemasok.',
            'product_id.exists' =>
                'Pilih produk aktif yang masih terdaftar.',
            'supplier_sku.unique' =>
                'Kode barang sudah digunakan dalam katalog.',
        ];
    }

    private function validasiBuat(
        array $data,
        Pemasok $pemasok
    ): array {
        return Validator::make(
            $this->normalisasiInput($data),
            $this->aturanValidasi($pemasok),
            $this->pesanValidasi(false)
        )->validate();
    }

    private function validasiUbah(
        array $data,
        Pemasok $pemasok,
        BarangPemasok $barang
    ): array {
        return Validator::make(
            $this->normalisasiInput($data),
            $this->aturanValidasi($pemasok, $barang),
            $this->pesanValidasi(true)
        )->validate();
    }

    public function buat(
        array $data,
        User $pengguna
    ): BarangPemasok {
        $this->periksaAkses($pengguna);

        return DB::transaction(function () use (
            $data,
            $pengguna
        ): BarangPemasok {
            $pemasok = Pemasok::query()
                ->where('singleton_key', 1)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $pemasok->is_active) {
                throw ValidationException::withMessages([
                    'name' => 'Pemasok sedang nonaktif.',
                ]);
            }

            $dataValid = $this->validasiBuat(
                $data,
                $pemasok
            );

            $barang = BarangPemasok::create([
                'supplier_id' => $pemasok->id,
                'product_id' =>
                    isset($dataValid['product_id'])
                        ? (int) $dataValid['product_id']
                        : null,
                'name' => $dataValid['name'],
                'unit' => $dataValid['unit'],
                'pack_quantity' =>
                    (int) $dataValid['pack_quantity'],
                'base_unit' => $dataValid['base_unit'],
                'supplier_sku' =>
                    $dataValid['supplier_sku'] ?? null,
                'purchase_price' =>
                    (int) $dataValid['purchase_price'],
                'notes' => $dataValid['notes'] ?? null,
                'is_active' => (bool) $dataValid['is_active'],
            ]);

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,
                'action' => 'create',
                'entity_type' => 'supplier_item',
                'entity_id' => $barang->id,
                'before' => null,
                'after' => $barang->only(
                    self::KOLOM_AUDIT
                ),
                'ip_address' => request()->ip(),
            ]);

            return $barang;
        }, 3);
    }

    public function ubah(
        BarangPemasok $barang,
        array $data,
        User $pengguna
    ): BarangPemasok {
        $this->periksaAkses($pengguna);

        return DB::transaction(function () use (
            $barang,
            $data,
            $pengguna
        ): BarangPemasok {
            $pemasok = Pemasok::query()
                ->where('singleton_key', 1)
                ->lockForUpdate()
                ->firstOrFail();

            $barangTerkunci = BarangPemasok::query()
                ->whereKey($barang->getKey())
                ->where('supplier_id', $pemasok->id)
                ->lockForUpdate()
                ->firstOrFail();

            $dataValid = $this->validasiUbah(
                $data,
                $pemasok,
                $barangTerkunci
            );

            $this->periksaProteksiRestok(
                $barangTerkunci,
                $dataValid
            );

            $sebelum = $barangTerkunci->only(
                self::KOLOM_AUDIT
            );

            $barangTerkunci->fill([
                'supplier_sku' =>
                    $dataValid['supplier_sku'] ?? null,
                'purchase_price' =>
                    (int) $dataValid['purchase_price'],
                'notes' => $dataValid['notes'] ?? null,
                'is_active' => (bool) $dataValid['is_active'],
            ]);

            if (array_key_exists('name', $dataValid)) {
                $barangTerkunci->name = $dataValid['name'];
            }

            if (array_key_exists('unit', $dataValid)) {
                $barangTerkunci->unit = $dataValid['unit'];
            }

            if (array_key_exists('pack_quantity', $dataValid)) {
                $barangTerkunci->pack_quantity =
                    (int) $dataValid['pack_quantity'];
            }

            if (array_key_exists('base_unit', $dataValid)) {
                $barangTerkunci->base_unit =
                    $dataValid['base_unit'];
            }

            // Simpan hubungan ke produk menu Customer
            // hanya jika field dikirim oleh formulir.
            if (array_key_exists('product_id', $dataValid)) {
                $barangTerkunci->product_id =
                    $dataValid['product_id'] === null
                        ? null
                        : (int) $dataValid['product_id'];
            }

            if (! $barangTerkunci->isDirty()) {
                return $barangTerkunci;
            }

            $barangTerkunci->save();

            RiwayatAktivitas::create([
                'user_id' => $pengguna->id,
                'action' => 'update',
                'entity_type' => 'supplier_item',
                'entity_id' => $barangTerkunci->id,
                'before' => $sebelum,
                'after' => $barangTerkunci->only(
                    self::KOLOM_AUDIT
                ),
                'ip_address' => request()->ip(),
            ]);

            return $barangTerkunci->refresh();
        }, 3);
    }

    /**
     * Mencegah perubahan pemetaan produk dan satuan kemasan
     * ketika barang masih terkait dengan pesanan restock.
     */
    private function periksaProteksiRestok(
        BarangPemasok $barang,
        array $dataValid
    ): void {
        if (array_key_exists('product_id', $dataValid)) {
            $productIdBaru = $dataValid['product_id'] === null
                ? null
                : (int) $dataValid['product_id'];

            if (
                $productIdBaru !== $barang->product_id
                && $barang->sudahDigunakanDalamRestok()
            ) {
                throw ValidationException::withMessages([
                    'product_id' =>
                        'Menu Customer terkait tidak dapat diubah ' .
                        'karena barang sudah pernah digunakan dalam ' .
                        'pesanan restock.',
                ]);
            }
        }

        $unitBerubah = array_key_exists('unit', $dataValid)
            && (string) $dataValid['unit'] !== (string) $barang->unit;

        $packBerubah = array_key_exists('pack_quantity', $dataValid)
            && (int) $dataValid['pack_quantity']
                !== (int) $barang->pack_quantity;

        $baseUnitBerubah = array_key_exists('base_unit', $dataValid)
            && (string) $dataValid['base_unit']
                !== (string) $barang->base_unit;

        if ($unitBerubah || $packBerubah || $baseUnitBerubah) {
            $alasanTerkunci = $barang->alasanSatuanKemasanTerkunci();

            if ($alasanTerkunci !== null) {
                $errors = [];

                if ($unitBerubah) {
                    $errors['unit'] = $alasanTerkunci;
                }

                if ($packBerubah) {
                    $errors['pack_quantity'] = $alasanTerkunci;
                }

                if ($baseUnitBerubah) {
                    $errors['base_unit'] = $alasanTerkunci;
                }

                throw ValidationException::withMessages($errors);
            }
        }
    }
}
