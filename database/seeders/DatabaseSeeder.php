<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\Buku;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Praktikum',
            'email' => 'admin@example.com',
        ]);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Blog::factory()->count(2)->create(['user_id' => $admin->id]);
        Blog::factory()->count(2)->create(['user_id' => $user->id]);

        Buku::factory()->create([
            'judul' => 'Pemrograman Web dengan Laravel 13',
            'penulis' => 'Budi Santoso',
        ]);
        Buku::factory()->create([
            'judul' => 'Panduan Praktis REST API & Microservices',
            'penulis' => 'Ahmad Ripaldi',
        ]);
    }
}
