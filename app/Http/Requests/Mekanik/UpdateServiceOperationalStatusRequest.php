<?php

namespace App\Http\Requests\Mekanik;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceOperationalStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'mekanik';
    }

    public function rules(): array
    {
        return [
            'operational_status' => ['required', Rule::in(Service::operationalWorkflow())],
        ];
    }
}
