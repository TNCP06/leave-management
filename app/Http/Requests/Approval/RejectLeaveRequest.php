<?php

declare(strict_types=1);

namespace App\Http\Requests\Approval;

use Illuminate\Foundation\Http\FormRequest;

class RejectLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('approve', $this->route('leaveRequest'));
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        // Penolakan WAJIB beralasan (kebutuhan audit BPM).
        return [
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
