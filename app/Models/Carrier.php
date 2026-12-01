<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carrier extends Model
{
    protected $fillable = ['name', 'code', 'mode', 'active'];
    protected function casts(): array { return ['active' => 'boolean']; }
}
