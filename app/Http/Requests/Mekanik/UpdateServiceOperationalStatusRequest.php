<?php

namespace App\Http\Requests\Mekanik;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceOperationalStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = $this->route('service');

        return $this->user()?->role === 'mekanik'
            && $service instanceof Service
            && $service->assigned_mekanik_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'operational_status' => ['required', Rule::in(Service::mekanikOperationalWorkflow())],
        ];
    }
}
