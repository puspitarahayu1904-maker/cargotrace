<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    protected $table = 'shipment_exceptions';
    protected $fillable = ['shipment_id', 'type', 'severity', 'status', 'description', 'delay_hours',
        'detected_at', 'resolved_at', 'created_by'];

    protected function casts(): array
    {
        return ['detected_at' => 'datetime', 'resolved_at' => 'datetime', 'delay_hours' => 'integer'];
    }

    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
}
