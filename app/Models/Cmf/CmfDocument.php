<?php

namespace App\Models\Cmf;

use Illuminate\Database\Eloquent\Model;

abstract class CmfDocument extends Model
{
    protected $guarded = [];

    protected $casts = [
        'data' => 'array',
    ];
}
