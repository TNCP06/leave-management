<?php

declare(strict_types=1);

namespace App\Http\Requests\LeaveRequest;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * VALIDASI BENTUK/FORMAT saja (deklaratif, reusable).
 * Aturan state-bisnis (kuota cukup, overlap, hari kerja) ada di service.
 */
class StoreLeaveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LeaveRequest::class);
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /** Lampiran wajib hanya kalau tipe cuti menuntutnya (mis. cuti sakit). */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $type = LeaveType::find($this->input('leave_type_id'));

            if ($type?->requires_attachment && ! $this->hasFile('attachment')) {
                $validator->errors()->add('attachment', "Cuti {$type->name} wajib melampirkan dokumen pendukung.");
            }
        });
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.',
            'end_date.after_or_equal' => 'Tanggal selesai harus >= tanggal mulai.',
        ];
    }
}
