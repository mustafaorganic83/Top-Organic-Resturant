<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationSetting extends Model
{
    use HasFactory;

    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_SMS = 'sms';
    public const CHANNEL_PAYMENT = 'payment';

    protected $fillable = [
        'restaurant_id', 'channel', 'provider', 'is_active', 'config', 'events',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'array',
            'events' => 'array',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function isEventEnabled(string $event): bool
    {
        if (!$this->is_active) return false;
        $events = $this->events ?? [];
        return empty($events) || in_array($event, $events, true);
    }
}
