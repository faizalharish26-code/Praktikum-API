<?php

use App\Models\Blog;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

describe('Authentication Guard on Blog Endpoints', function () {
    it('returns 401 when accessing blog endpoints without authentication', function (string $method, string $uri) {
        $blog = Blog::factory()->create();
        $resolvedUri = str_replace('{id}', (string) $blog->id, $uri);

        $response = $this->json($method, $resolvedUri, [
            'title' => 'Judul Baru',
            'content' => 'Konten artikel yang cukup panjang.',
        ]);

        $response->assertUnauthorized();
    })->with([
        'browse blogs' => ['GET', '/api/blogs'],
        'read blog' => ['GET', '/api/blog/{id}'],
        'create blog' => ['POST', '/api/blogs'],
        'update blog' => ['PUT', '/api/blog/{id}'],
        'delete blog' => ['DELETE', '/api/blog/{id}'],
    ]);
});

describe('Blog Browse and Read', function () {
    it('lists all blogs with author and content metrics when token has blogs:read ability', function () {
        $author = User::factory()->create(['name' => 'Penulis Utama']);
        $blog = Blog::factory()->for($author)->create([
            'title' => 'Pengenalan Laravel Sanctum',
            'content' => 'Laravel Sanctum menyediakan sistem autentikasi API berbasis token yang ringan.',
        ]);

        Sanctum::actingAs($author, ['blogs:read']);

        $response = $this->getJson('/api/blogs');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $blog->id)
            ->assertJsonPath('data.0.title', 'Pengenalan Laravel Sanctum')
            ->assertJsonPath('data.0.user.id', $author->id)
            ->assertJsonPath('data.0.user.name', 'Penulis Utama')
            ->assertJsonPath('data.0.word_count', 10)
            ->assertJsonPath('data.0.reading_time_minutes', 1);
    });

    it('allows the owner to read their blog detail', function () {
        $owner = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create(['title' => 'Blog Milik Sendiri']);

        Sanctum::actingAs($owner, ['blogs:read']);

        $response = $this->getJson("/api/blog/{$blog->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Detail blog berhasil ditampilkan')
            ->assertJsonPath('data.id', $blog->id)
            ->assertJsonPath('data.title', 'Blog Milik Sendiri');
    });

    it('forbids another regular user from reading someone elses blog detail', function () {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create();

        Sanctum::actingAs($otherUser, ['blogs:read']);

        $response = $this->getJson("/api/blog/{$blog->id}");

        $response->assertForbidden();
    });

    it('allows an admin user to read another users blog detail', function () {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $blog = Blog::factory()->for($owner)->create(['title' => 'Blog User Biasa']);

        Sanctum::actingAs($admin, ['blogs:read']);

        $response = $this->getJson("/api/blog/{$blog->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $blog->id);
    });

    it('returns 404 when reading a nonexistent blog', function () {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['blogs:read']);

        $response = $this->getJson('/api/blog/999999');

        $response->assertNotFound();
    });
});

describe('Blog Create', function () {
    it('creates a blog post owned by the authenticated user when token has blogs:create ability', function () {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['blogs:create']);

        $response = $this->postJson('/api/blogs', [
            'title' => 'Belajar Integration Testing',
            'content' => 'Integration testing memastikan endpoint API berjalan sesuai kontrak.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Blog berhasil ditambahkan')
            ->assertJsonPath('data.title', 'Belajar Integration Testing')
            ->assertJsonPath('data.user_id', $user->id);

        $this->assertDatabaseHas('blogs', [
            'title' => 'Belajar Integration Testing',
            'user_id' => $user->id,
        ]);
    });

    it('returns 403 when creating a blog without blogs:create ability', function () {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['blogs:read']);

        $response = $this->postJson('/api/blogs', [
            'title' => 'Tidak Boleh Masuk',
            'content' => 'Token ini hanya punya ability membaca saja.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('blogs', 0);
    });

    it('returns 422 when creating a blog with invalid input', function (array $payload, array $expectedErrorFields) {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['blogs:create']);

        $response = $this->postJson('/api/blogs', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors($expectedErrorFields);

        $this->assertDatabaseCount('blogs', 0);
    })->with([
        'empty payload' => [[], ['title', 'content']],
        'title too short' => [['title' => 'Hi', 'content' => 'Konten artikel yang valid dan cukup panjang.'], ['title']],
        'content too short' => [['title' => 'Judul Valid', 'content' => 'Pendek'], ['content']],
    ]);
});

describe('Blog Update', function () {
    it('allows the owner with blogs:update ability to update their blog', function () {
        $owner = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create([
            'title' => 'Judul Lama',
            'content' => 'Konten lama yang akan diperbarui.',
        ]);
        Sanctum::actingAs($owner, ['blogs:read', 'blogs:update']);

        $response = $this->putJson("/api/blog/{$blog->id}", [
            'title' => 'Judul Baru Diperbarui',
            'content' => 'Konten baru yang lebih lengkap dan jelas.',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Blog berhasil diubah')
            ->assertJsonPath('data.title', 'Judul Baru Diperbarui');

        $this->assertDatabaseHas('blogs', [
            'id' => $blog->id,
            'title' => 'Judul Baru Diperbarui',
            'content' => 'Konten baru yang lebih lengkap dan jelas.',
        ]);
    });

    it('returns 403 when updating a blog without blogs:update ability', function () {
        $owner = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create(['title' => 'Judul Tetap']);
        Sanctum::actingAs($owner, ['blogs:read']);

        $response = $this->putJson("/api/blog/{$blog->id}", [
            'title' => 'Judul Diubah',
            'content' => 'Konten yang mencoba mengubah tanpa ability update.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('blogs', [
            'id' => $blog->id,
            'title' => 'Judul Tetap',
        ]);
    });

    it('returns 403 when a non-owner tries to update someone elses blog', function () {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create(['title' => 'Milik Owner']);
        Sanctum::actingAs($otherUser, ['blogs:read', 'blogs:update']);

        $response = $this->putJson("/api/blog/{$blog->id}", [
            'title' => 'Dibajak User Lain',
            'content' => 'Konten yang seharusnya ditolak oleh BlogPolicy.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('blogs', [
            'id' => $blog->id,
            'title' => 'Milik Owner',
        ]);
    });

    it('allows an admin to update another users blog', function () {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $blog = Blog::factory()->for($owner)->create(['title' => 'Sebelum Moderasi']);
        Sanctum::actingAs($admin, ['blogs:read', 'blogs:update']);

        $response = $this->putJson("/api/blog/{$blog->id}", [
            'title' => 'Sesudah Moderasi Admin',
            'content' => 'Konten telah dimoderasi oleh administrator sistem.',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.title', 'Sesudah Moderasi Admin');
    });

    it('returns 422 when updating a blog with invalid input', function () {
        $owner = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create(['title' => 'Judul Asli']);
        Sanctum::actingAs($owner, ['blogs:update']);

        $response = $this->putJson("/api/blog/{$blog->id}", [
            'title' => '',
            'content' => 'x',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content']);

        $this->assertDatabaseHas('blogs', [
            'id' => $blog->id,
            'title' => 'Judul Asli',
        ]);
    });
});

describe('Blog Delete', function () {
    it('allows the owner with blogs:delete ability to delete their blog', function () {
        $owner = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create();
        Sanctum::actingAs($owner, ['blogs:delete']);

        $response = $this->deleteJson("/api/blog/{$blog->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Blog berhasil dihapus');

        $this->assertModelMissing($blog);
    });

    it('returns 403 when deleting a blog without blogs:delete ability', function () {
        $owner = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create();
        Sanctum::actingAs($owner, ['blogs:read', 'blogs:update']);

        $response = $this->deleteJson("/api/blog/{$blog->id}");

        $response->assertForbidden();
        $this->assertModelExists($blog);
    });

    it('returns 403 when a non-owner tries to delete someone elses blog', function () {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $blog = Blog::factory()->for($owner)->create();
        Sanctum::actingAs($otherUser, ['blogs:delete']);

        $response = $this->deleteJson("/api/blog/{$blog->id}");

        $response->assertForbidden();
        $this->assertModelExists($blog);
    });

    it('allows an admin to delete another users blog', function () {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $blog = Blog::factory()->for($owner)->create();
        Sanctum::actingAs($admin, ['blogs:delete']);

        $response = $this->deleteJson("/api/blog/{$blog->id}");

        $response->assertOk();
        $this->assertModelMissing($blog);
    });

    it('returns 404 when deleting a nonexistent blog', function () {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['blogs:delete']);

        $response = $this->deleteJson('/api/blog/999999');

        $response->assertNotFound();
    });
});
