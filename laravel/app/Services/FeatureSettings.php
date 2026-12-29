<?php

namespace App\Services;

use App\Enums\Feature;
use App\Enums\FeatureMode;
use App\Models\Activity;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

/** Saves Admin > Features and logs what changed. */
class FeatureSettings
{
    public function __construct(private readonly Settings $settings) {}

    /** @param  array<string, string>  $modes  feature => mode */
    public function save(array $modes, ?string $enquiryEmail): void
    {
        DB::transaction(function () use ($modes, $enquiryEmail) {
            foreach ($modes as $name => $value) {
                $feature = Feature::from($name);
                $mode = FeatureMode::from($value);

                // A feature forced off on the server keeps the choice made before.
                if (! $feature->isForcedOff() && $feature->mode() !== $mode) {
                    $this->settings->set($feature->settingKey(), $mode->value);
                    Activity::record("Switched {$feature->label()} to {$mode->label()}");
                }
            }

            if ($this->settings->enquiryEmail() !== $enquiryEmail) {
                $this->settings->set('enquiry_email', (string) $enquiryEmail);
                Activity::record('Changed the enquiry email address to '.($enquiryEmail ?: 'none'));
            }
        });
    }
}
