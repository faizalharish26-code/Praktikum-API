<?php

namespace App\Models;

use Database\Factories\BukuFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Buku extends Model
{
    /** @use HasFactory<BukuFactory> */
    use HasFactory;

    protected $fillable = [
        'judul',
        'penulis',
    ];
}
