<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $table = 'app_notifications';
    protected $fillable = ['user_id', 'shipment_id', 'message', 'read_at'];
    protected function casts(): array { return ['read_at' => 'datetime']; }
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
}
