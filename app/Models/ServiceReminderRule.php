<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceReminderRule extends Model
{
    protected $fillable = [
        'name',
        'vehicle_type',
        'days_interval',
        'km_interval',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'days_interval' => 'integer',
            'km_interval' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(ServiceReminder::class);
    }
}
