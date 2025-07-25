<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultDiveToken extends Model
{
    use Sushi;

    protected $fillable = [
        'id',
        'name',
        'zone',
        'count',
        'description',
        'image_path',
    ];

    protected $casts = [
        'id' => 'integer',
        'zone' => 'integer',
        'count' => 'integer',
    ];

    protected $rows = [
        // Data will be provided later
    ];
}