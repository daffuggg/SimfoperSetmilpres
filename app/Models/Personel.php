<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Personel extends Model
{
    use HasFactory;
    
    // Pastikan nama tabel sudah benar
    protected $table = 'personels'; // Sesuaikan dengan nama tabel di database Anda
    
    protected $fillable = [
        'nama',
        'nrp',
        'kesatuan', // TNI AD, TNI AU, TNI AL, POLRI
        'pangkat',
        // ...field lainnya...
    ];
}