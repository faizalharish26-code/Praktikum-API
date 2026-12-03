<?php

namespace App\Policies;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BlogPolicy
{
    /**
     * Determine whether the user can view any blogs.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view a specific blog detail.
     */
    public function view(User $user, Blog $blog): Response
    {
        if ($user->isAdmin() || $blog->user_id === $user->id) {
            return Response::allow();
        }

        return Response::deny('Blog ini hanya dapat diakses oleh pemiliknya.');
    }

    /**
     * Determine whether the user can create blogs.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the blog.
     */
    public function update(User $user, Blog $blog): Response
    {
        if ($user->isAdmin() || $blog->user_id === $user->id) {
            return Response::allow();
        }

        return Response::deny('Anda tidak memiliki izin untuk mengubah blog ini.');
    }

    /**
     * Determine whether the user can delete the blog.
     */
    public function delete(User $user, Blog $blog): Response
    {
        if ($user->isAdmin() || $blog->user_id === $user->id) {
            return Response::allow();
        }

        return Response::deny('Anda tidak memiliki izin untuk menghapus blog ini.');
    }
}
