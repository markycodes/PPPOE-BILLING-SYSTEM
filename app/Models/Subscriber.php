<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Subscriber extends Model
{
    protected $fillable = [
        'plan_id', 'user_id', 'name', 'email', 'phone', 'address',
        'pppoe_username', 'pppoe_password', 'status', 'pon_port',
        'latitude', 'longitude', 'telegram_chat_id',
    ];

    protected function casts(): array
    {
        return ['pppoe_password' => 'encrypted'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
