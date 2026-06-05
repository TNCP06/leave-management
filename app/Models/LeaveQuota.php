<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveQuota extends Model
{
    use HasFactory;

    // remaining_days SENGAJA tidak fillable — itu generated column (dihitung DB).
    protected $fillable = [
        'user_id', 'leave_type_id', 'year',
        'allocated_days', 'carried_over_days', 'used_days',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'allocated_days' => 'float',
            'carried_over_days' => 'float',
            'used_days' => 'float',
            'remaining_days' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function scopeForUserYear(Builder $query, int $userId, int $leaveTypeId, int $year): Builder
    {
        return $query->where('user_id', $userId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year);
    }
}
