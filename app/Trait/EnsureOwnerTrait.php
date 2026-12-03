<?php

namespace App\Trait;

use App\Models\Blog;
use Illuminate\Http\Request;

trait EnsureOwnerTrait
{
    /**
     * Ensure the authenticated user owns the blog post or is an administrator.
     */
    private function ensureOwner(Request $request, Blog $blog): void
    {
        $user = $request->user();

        abort_unless(
            $user !== null && ($user->isAdmin() || $blog->user_id === $user->id),
            403,
            'Blog ini hanya dapat diakses oleh pemiliknya.'
        );
    }
}
