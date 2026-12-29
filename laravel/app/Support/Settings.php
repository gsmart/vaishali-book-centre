<?php

namespace App\Support;

use App\Models\Setting;

/** Settings changed in the admin panel. Read once per request. */
class Settings
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $this->values ??= Setting::pluck('value', 'key')->all();

        return $this->values[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        $this->values = null;
    }

    /** Where new enquiries are emailed. An empty choice in the panel wins over the server setting. */
    public function enquiryEmail(): ?string
    {
        return $this->get('enquiry_email', config('vbc.enquiry_notify_email')) ?: null;
    }
}
