<?php

declare(strict_types=1);

namespace App\Http\Requests\Approval;

use Illuminate\Foundation\Http\FormRequest;

class ApproveLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Coarse policy; current-approver presisi diperiksa di service.
        return $this->user()->can('approve', $this->route('leaveRequest'));
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
