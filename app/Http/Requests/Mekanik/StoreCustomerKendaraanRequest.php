<?php

namespace App\Http\Requests\Mekanik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerKendaraanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'mekanik';
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'jenis' => ['required', Rule::in(['motor', 'mobil'])],
            'merk' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'plat_nomor' => ['required', 'string', 'max:30'],
            'tahun' => ['nullable', 'integer', 'between:1900,' . (now()->year + 1)],
            'odometer_terakhir' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
