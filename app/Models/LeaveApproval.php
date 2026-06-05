<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApprovalAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris audit trail. APPEND-ONLY: tidak ada updated_at, dan aplikasi
 * tidak pernah memanggil ->update()/->delete() pada model ini.
 */
class LeaveApproval extends Model
{
    use HasFactory;

    public const UPDATED_AT = null; // matikan kolom updated_at

    protected $fillable = [
        'leave_request_id', 'actor_id', 'step', 'action',
        'from_status', 'to_status', 'note', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'action' => ApprovalAction::class,
            'metadata' => 'array',
        ];
    }

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
