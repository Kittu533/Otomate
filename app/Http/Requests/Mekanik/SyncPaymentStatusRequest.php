<?php

namespace App\Http\Requests\Mekanik;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncPaymentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'mekanik';
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(Payment::syncableStatuses())],
        ];
    }
}
