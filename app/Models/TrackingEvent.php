<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    protected $fillable = ['shipment_id', 'event_type', 'occurred_at', 'location_id', 'location_name',
        'latitude', 'longitude', 'description', 'is_exception', 'created_by'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'is_exception' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];
    }

    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
