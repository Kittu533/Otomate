<?php

namespace App\Http\Requests\Mekanik;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'mekanik';
    }

    public function rules(): array
    {
        return [
            'service_id' => ['required', 'exists:services,id'],
            'metode' => ['required', Rule::in(Payment::allMethods())],
            'provider' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(fn (): bool => in_array($this->input('metode'), Payment::digitalMethods(), true)),
            ],
            'jumlah' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(Payment::recordableStatuses())],
        ];
    }
}
