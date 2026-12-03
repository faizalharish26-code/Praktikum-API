<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBlogRequest;
use App\Http\Requests\Api\UpdateBlogRequest;
use App\Http\Resources\BlogResource;
use App\Models\Blog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class BlogController extends Controller
{
    /**
     * Browse all blog posts with their authors.
     */
    public function browse(): JsonResponse
    {
        $blogs = Blog::with('user:id,name')
            ->latest('id')
            ->get();

        return response()->json([
            'data' => BlogResource::collection($blogs),
        ]);
    }

    /**
     * Show a single blog post detail if authorized.
     */
    public function read(Blog $blog): JsonResponse
    {
        Gate::authorize('view', $blog);

        $blog->load('user:id,name');

        return response()->json([
            'message' => 'Detail blog berhasil ditampilkan',
            'data' => new BlogResource($blog),
        ]);
    }

    /**
     * Create a new blog post owned by the authenticated user.
     */
    public function add(StoreBlogRequest $request): JsonResponse
    {
        Gate::authorize('create', Blog::class);

        $blog = $request->user()->blogs()->create($request->validated());
        $blog->load('user:id,name');

        return response()->json([
            'message' => 'Blog berhasil ditambahkan',
            'data' => new BlogResource($blog),
        ], 201);
    }

    /**
     * Update an existing blog post if authorized.
     */
    public function edit(UpdateBlogRequest $request, Blog $blog): JsonResponse
    {
        Gate::authorize('update', $blog);

        $blog->update($request->validated());
        $blog->load('user:id,name');

        return response()->json([
            'message' => 'Blog berhasil diubah',
            'data' => new BlogResource($blog),
        ]);
    }

    /**
     * Delete an existing blog post if authorized.
     */
    public function delete(Blog $blog): JsonResponse
    {
        Gate::authorize('delete', $blog);

        $blog->delete();

        return response()->json([
            'message' => 'Blog berhasil dihapus',
        ]);
    }
}
