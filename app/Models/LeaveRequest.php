<?php

declare(strict_types=1);

namespace App\Models;

use App\States\LeaveRequest\Approved;
use App\States\LeaveRequest\LeaveRequestState;
use App\States\LeaveRequest\PendingHr;
use App\States\LeaveRequest\PendingSupervisor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\ModelStates\HasStates;

/**
 * Entitas transaksional inti. Kolom `status` di-cast ke state machine spatie,
 * jadi $request->status adalah objek state (punya ->label(), ->color(),
 * ->transitionTo()), bukan sekadar string.
 *
 * @property LeaveRequestState $status
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property Carbon|null $submitted_at
 * @property Carbon|null $decided_at
 * @property User $user
 * @property LeaveType $leaveType
 * @property User|null $currentApprover
 */
class LeaveRequest extends Model
{
    use HasFactory, HasStates;

    /** Status aktif = belum terminal; dipakai untuk deteksi overlap. */
    public const ACTIVE_STATUSES = [
        PendingSupervisor::class,
        PendingHr::class,
        Approved::class,
    ];

    protected $fillable = [
        'request_number', 'user_id', 'leave_type_id', 'current_approver_id',
        'start_date', 'end_date', 'total_days', 'reason', 'status',
        'attachment_path', 'submitted_at', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => LeaveRequestState::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'total_days' => 'float',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    // ---- Relationships -------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function currentApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_approver_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(LeaveApproval::class)->orderBy('created_at');
    }

    // ---- Query scopes (sentralisasi query, dipakai service & dashboard) -

    /** Antrian milik seorang supervisor: request yang menunjuk dia sbg approver. */
    public function scopeForApproverQueue(Builder $query, int $approverId): Builder
    {
        return $query->where('current_approver_id', $approverId)
            ->whereState('status', PendingSupervisor::class);
    }

    /** Antrian HR: role-based, bukan person-specific. */
    public function scopeHrQueue(Builder $query): Builder
    {
        return $query->whereState('status', PendingHr::class);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Deteksi tumpang-tindih tanggal dengan pengajuan aktif/disetujui milik user yang sama.
     * Logika overlap standar: start <= existing.end DAN end >= existing.start.
     */
    public function scopeOverlapping(
        Builder $query,
        int $userId,
        string $startDate,
        string $endDate,
        ?int $exceptId = null
    ): Builder {
        return $query->where('user_id', $userId)
            ->whereState('status', self::ACTIVE_STATUSES)
            ->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate)
            ->when($exceptId, fn (Builder $q) => $q->where('id', '!=', $exceptId));
    }
}
