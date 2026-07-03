<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    public function view(User $user, Service $service): bool
    {
        return $user->role === 'customer'
            && $service->kendaraan?->customer?->user_id === $user->id;
    }
}
