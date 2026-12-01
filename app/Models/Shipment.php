<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use SoftDeletes;

    public const STATUSES = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'];
    public const TERMINAL = ['DELIVERED', 'CANCELLED'];
    public const EVENT_TYPES = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED', 'CHECKPOINT'];

    // status / timing fields are NOT fillable: they are controlled by services (business rules).
    protected $fillable = ['customer_id', 'carrier_id', 'origin_id', 'destination_id', 'cargo_type',
        'weight_kg', 'volume_cbm', 'expected_departure_at', 'expected_arrival_at'];

    protected function casts(): array
    {
        return [
            'expected_departure_at' => 'datetime', 'expected_arrival_at' => 'datetime',
            'departed_at' => 'datetime', 'estimated_arrival_at' => 'datetime', 'delivered_at' => 'datetime',
            'route_waypoints' => 'array', 'weight_kg' => 'float', 'volume_cbm' => 'float',
        ];
    }

    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function operator(): BelongsTo { return $this->belongsTo(User::class, 'operator_id'); }
    public function carrier(): BelongsTo { return $this->belongsTo(Carrier::class); }
    public function origin(): BelongsTo { return $this->belongsTo(Location::class, 'origin_id'); }
    public function destination(): BelongsTo { return $this->belongsTo(Location::class, 'destination_id'); }
    public function items(): HasMany { return $this->hasMany(ShipmentItem::class); }
    public function events(): HasMany { return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id'); }
    public function exceptions(): HasMany { return $this->hasMany(ShipmentException::class); }
    public function latestEvent(): HasOne { return $this->hasOne(TrackingEvent::class)->latestOfMany('occurred_at'); }

    public function isTerminal(): bool { return in_array($this->status, self::TERMINAL, true); }

    /** Latest valid event that carries coordinates. */
    public function currentLocationEvent(): ?TrackingEvent
    {
        return $this->events()->whereNotNull('latitude')->whereNotNull('longitude')->reorder('occurred_at', 'desc')->first();
    }

    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return $u->isCustomer() ? $q->where('customer_id', $u->id) : $q;
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        if (! empty($f['q'])) {
            $t = '%' . $f['q'] . '%';
            $q->where(fn ($w) => $w->where('shipment_number', 'like', $t)->orWhere('cargo_type', 'like', $t));
        }
        foreach (['status', 'carrier_id', 'origin_id', 'destination_id'] as $k) {
            if (! empty($f[$k])) $q->where($k, $f[$k]);
        }
        if (! empty($f['from'])) $q->whereDate('expected_arrival_at', '>=', $f['from']);
        if (! empty($f['to'])) $q->whereDate('expected_arrival_at', '<=', $f['to']);
        if (($f['delayed'] ?? '') === '1') {
            $q->whereColumn('estimated_arrival_at', '>', 'expected_arrival_at');
        } elseif (($f['delayed'] ?? '') === '0') {
            $q->where(fn ($w) => $w->whereNull('estimated_arrival_at')->orWhereColumn('estimated_arrival_at', '<=', 'expected_arrival_at'));
        }
        $sort = in_array($f['sort'] ?? '', ['shipment_number', 'status', 'expected_arrival_at', 'estimated_arrival_at', 'created_at'], true)
            ? $f['sort'] : 'created_at';
        return $q->orderBy($sort, ($f['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc');
    }
}
