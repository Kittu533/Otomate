<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceReminder extends Model
{
    protected $fillable = [
        'service_reminder_rule_id',
        'customer_id',
        'kendaraan_id',
        'service_id',
        'recommended_date',
        'status',
        'message',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'recommended_date' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(ServiceReminderRule::class, 'service_reminder_rule_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
