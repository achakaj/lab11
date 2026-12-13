<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'price'];

    // le contrat ne renvoie que id, name, price
    protected $hidden = ['created_at', 'updated_at'];

    // float pour avoir un nombre JSON (decimal:2 renverrait une chaine)
    protected $casts = [
        'price' => 'float',
    ];
}
