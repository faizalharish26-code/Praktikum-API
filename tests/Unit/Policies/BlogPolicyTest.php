<?php

use App\Models\Blog;
use App\Models\User;
use App\Policies\BlogPolicy;
use Tests\TestCase;

uses(TestCase::class);

test('any authenticated user can view blog list and create blogs', function () {
    $policy = new BlogPolicy;
    $user = User::factory()->make(['id' => 1, 'role' => User::ROLE_USER]);

    expect($policy->viewAny($user))->toBeTrue()
        ->and($policy->create($user))->toBeTrue();
});

test('owner can view, update, and delete their own blog', function () {
    $policy = new BlogPolicy;
    $owner = User::factory()->make(['id' => 10, 'role' => User::ROLE_USER]);
    $blog = new Blog(['user_id' => 10, 'title' => 'Judul', 'content' => 'Isi artikel panjang']);

    expect($policy->view($owner, $blog)->allowed())->toBeTrue()
        ->and($policy->update($owner, $blog)->allowed())->toBeTrue()
        ->and($policy->delete($owner, $blog)->allowed())->toBeTrue();
});

test('regular user is denied from viewing, updating, or deleting another users blog', function () {
    $policy = new BlogPolicy;
    $otherUser = User::factory()->make(['id' => 20, 'role' => User::ROLE_USER]);
    $blog = new Blog(['user_id' => 10, 'title' => 'Judul', 'content' => 'Isi artikel panjang']);

    $viewResponse = $policy->view($otherUser, $blog);
    $updateResponse = $policy->update($otherUser, $blog);
    $deleteResponse = $policy->delete($otherUser, $blog);

    expect($viewResponse->denied())->toBeTrue()
        ->and($viewResponse->message())->toBe('Blog ini hanya dapat diakses oleh pemiliknya.')
        ->and($updateResponse->denied())->toBeTrue()
        ->and($updateResponse->message())->toBe('Anda tidak memiliki izin untuk mengubah blog ini.')
        ->and($deleteResponse->denied())->toBeTrue()
        ->and($deleteResponse->message())->toBe('Anda tidak memiliki izin untuk menghapus blog ini.');
});

test('admin user can view, update, and delete any blog', function () {
    $policy = new BlogPolicy;
    $admin = User::factory()->make(['id' => 99, 'role' => User::ROLE_ADMIN]);
    $blog = new Blog(['user_id' => 10, 'title' => 'Judul', 'content' => 'Isi artikel panjang']);

    expect($policy->view($admin, $blog)->allowed())->toBeTrue()
        ->and($policy->update($admin, $blog)->allowed())->toBeTrue()
        ->and($policy->delete($admin, $blog)->allowed())->toBeTrue();
});
