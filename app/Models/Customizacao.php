<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customizacao extends Model
{
    use HasFactory;

    protected $fillable = [
        'categoriadestaque1',
        'linkcategoriadestaque1',
    ];
}