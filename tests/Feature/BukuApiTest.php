<?php

use App\Models\Buku;

describe('Buku REST CRUD API', function () {
    it('lists all books', function () {
        Buku::factory()->create([
            'judul' => 'Pemrograman Web dengan Laravel 13',
            'penulis' => 'Budi Santoso',
        ]);
        Buku::factory()->create([
            'judul' => 'Panduan Praktis REST API',
            'penulis' => 'Ahmad Ripaldi',
        ]);

        $response = $this->getJson('/api/buku');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Data seluruh buku berhasil diambil')
            ->assertJsonCount(2, 'data');
    });

    it('shows a book detail by id and returns 404 when missing', function () {
        $buku = Buku::factory()->create([
            'judul' => 'Struktur Data dan Algoritma',
            'penulis' => 'I Wayan Suardinata',
        ]);

        $this->getJson("/api/buku/{$buku->id}")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.judul', 'Struktur Data dan Algoritma');

        $this->getJson('/api/buku/999999')
            ->assertNotFound()
            ->assertJsonPath('status', false);
    });

    it('creates a new book and validates required fields', function () {
        $this->postJson('/api/buku', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['judul', 'penulis']);

        $response = $this->postJson('/api/buku', [
            'judul' => 'Desain Basis Data',
            'penulis' => 'Furiansyah Dipraja',
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.judul', 'Desain Basis Data');

        $this->assertDatabaseHas('bukus', [
            'judul' => 'Desain Basis Data',
            'penulis' => 'Furiansyah Dipraja',
        ]);
    });

    it('updates an existing book and validates non-empty fields', function () {
        $buku = Buku::factory()->create([
            'judul' => 'Judul Awal',
            'penulis' => 'Penulis Awal',
        ]);

        $this->putJson("/api/buku/{$buku->id}", ['judul' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['judul']);

        $response = $this->putJson("/api/buku/{$buku->id}", [
            'judul' => 'Judul Revisi',
            'penulis' => 'Penulis Revisi',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.judul', 'Judul Revisi');

        $this->assertDatabaseHas('bukus', [
            'id' => $buku->id,
            'judul' => 'Judul Revisi',
            'penulis' => 'Penulis Revisi',
        ]);

        $this->putJson('/api/buku/999999', ['judul' => 'X'])
            ->assertNotFound();
    });

    it('deletes an existing book and returns 404 when missing', function () {
        $buku = Buku::factory()->create();

        $this->deleteJson("/api/buku/{$buku->id}")
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertModelMissing($buku);

        $this->deleteJson('/api/buku/999999')
            ->assertNotFound();
    });
});
