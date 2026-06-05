<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ApprovalAction;
use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly LeaveRequest $leaveRequest,
        public readonly ApprovalAction $action,
        public readonly string $message,
    ) {}

    /**
     * Layer 2 = in-app (database). Mail diaktifkan otomatis kalau channel
     * 'mail' ditambahkan — domain & notification-nya tidak perlu berubah.
     *
     * @return array<int,string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string,mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'leave_request_id' => $this->leaveRequest->id,
            'request_number' => $this->leaveRequest->request_number,
            'action' => $this->action->value,
            'status' => $this->leaveRequest->status::$name,
            'message' => $this->message,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Update Cuti {$this->leaveRequest->request_number}")
            ->line($this->message)
            ->line("Tipe: {$this->leaveRequest->leaveType->name}")
            ->line("Tanggal: {$this->leaveRequest->start_date->toDateString()} s/d {$this->leaveRequest->end_date->toDateString()}");
    }
}
