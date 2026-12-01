<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable = ['name', 'code', 'country', 'currency', 'type', 'latitude', 'longitude'];
    protected function casts(): array { return ['latitude' => 'float', 'longitude' => 'float']; }

    /** ISO 4217 code: the location's own value, else the country default from config. */
    public function currencyCode(): ?string
    {
        return $this->currency ?: (config('cargotrace.country_currency')[$this->country] ?? null);
    }
}
