<?php

namespace App\Http\Requests\Mekanik;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'mekanik';
    }

    public function rules(): array
    {
        return [
            'kendaraan_id' => ['required', 'exists:kendaraans,id'],
            'keluhan' => ['required', 'string', 'max:1000'],
            'odometer_saat_service' => ['nullable', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ];
    }
}
