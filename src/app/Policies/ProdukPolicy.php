<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Produk;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProdukPolicy
{
    use HandlesAuthorization;

    /**
     * Melihat daftar produk.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_produk');
    }

    /**
     * Melihat detail produk.
     */
    public function view(User $user, Produk $produk): bool
    {
        return $user->can('view_produk');
    }

    /**
     * Menambahkan produk.
     */
    public function create(User $user): bool
    {
        return $user->can('create_produk');
    }

    /**
     * Mengubah data produk.
     */
    public function update(User $user, Produk $produk): bool
    {
        return $user->can('update_produk');
    }

    /**
     * Menghapus produk.
     */
    public function delete(User $user, Produk $produk): bool
    {
        return $user->can('delete_produk');
    }

    /**
     * Menghapus beberapa produk.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_produk');
    }

    /**
     * Penghapusan permanen tidak diizinkan.
     */
    public function forceDelete(User $user, Produk $produk): bool
    {
        return false;
    }

    /**
     * Penghapusan permanen secara massal tidak diizinkan.
     */
    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Pemulihan produk belum diaktifkan.
     */
    public function restore(User $user, Produk $produk): bool
    {
        return false;
    }

    /**
     * Pemulihan produk secara massal belum diaktifkan.
     */
    public function restoreAny(User $user): bool
    {
        return false;
    }

    /**
     * Duplikasi produk belum diaktifkan.
     */
    public function replicate(User $user, Produk $produk): bool
    {
        return false;
    }

    /**
     * Pengurutan ulang produk belum diaktifkan.
     */
    public function reorder(User $user): bool
    {
        return false;
    }
}