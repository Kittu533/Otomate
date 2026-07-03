<?php

namespace App\Http\Requests\Mekanik;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateServiceOperationalStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $service = $this->route('service');

        return $user?->role === 'mekanik'
            && $service instanceof Service
            && in_array($user->id, [$service->mekanik_id, $service->assigned_mekanik_id], true);
    }

    public function rules(): array
    {
        return [
            'operational_status' => ['required', Rule::in(Service::operationalWorkflow())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $service = $this->route('service');

            if (! $service instanceof Service) {
                return;
            }

            if (! $service->canTransitionToOperationalStatus($this->string('operational_status')->toString())) {
                $validator->errors()->add(
                    'operational_status',
                    'Status operasional harus mengikuti alur pengerjaan servis.',
                );
            }
        });
    }
}
