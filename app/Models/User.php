<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // role is intentionally NOT fillable (mass-assignment protection).
    protected $fillable = ['name', 'email', 'password', 'company'];
    protected $hidden = ['password', 'remember_token'];
    protected $attributes = ['active' => true];   // new users are active (matches the DB default)

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'active' => 'boolean'];
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isOperator(): bool { return $this->role === 'operator'; }
    public function isCustomer(): bool { return $this->role === 'customer'; }
    public function isStaff(): bool { return $this->isAdmin() || $this->isOperator(); }

    public function shipments(): HasMany { return $this->hasMany(Shipment::class, 'customer_id'); }
    public function appNotifications(): HasMany { return $this->hasMany(AppNotification::class); }
}
