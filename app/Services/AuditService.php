<?php

namespace App\Services;

class AuditService
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, ?object $subject = null, array $before = [], array $after = []): void
    {
        \App\Models\AuditLog::create([
            'actor_user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $this->resolveSubjectId($subject),
            'before_data' => $this->sanitize($before),
            'after_data' => $this->sanitize($after),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    private function resolveSubjectId(?object $subject): mixed
    {
        if (! $subject) {
            return null;
        }

        if (method_exists($subject, 'getKey')) {
            return $subject->getKey();
        }

        return $subject->id ?? null;
    }

    /**
     * @param  array<string|int, mixed>  $payload
     * @return array<string|int, mixed>
     */
    private function sanitize(array $payload): array
    {
        $sanitized = [];

        foreach ($payload as $key => $value) {
            if (is_string($key) && $this->shouldStrip($key)) {
                continue;
            }

            $sanitized[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $sanitized;
    }

    private function shouldStrip(string $key): bool
    {
        $key = strtolower($key);

        foreach (['password', 'token', 'secret', 'key', '_confirmation'] as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
