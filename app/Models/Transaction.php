<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    public const EXPENSE_APPROVAL_THRESHOLD = 500000;

    public const UPDATED_AT = null;

    protected $fillable = [
        'tipe',
        'nominal',
        'keterangan',
        'tanggal',
        'service_id',
        'payment_id',
        'created_by',
        'is_void',
        'approval_status',
        'approved_by',
        'approval_reason',
        'approved_at',
        'voided_by',
        'void_reason',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'tanggal' => 'date',
            'is_void' => 'boolean',
            'approved_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function requiresOwnerApproval(string $type, int|float|string $amount): bool
    {
        return $type === 'pengeluaran' && (float) $amount >= static::EXPENSE_APPROVAL_THRESHOLD;
    }
}
