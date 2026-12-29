<?php

namespace App\Support;

/** First values of a new quote. The owner changes them in Admin > Quote defaults. */
class QuoteDefaults
{
    public function __construct(private readonly Settings $settings) {}

    /** @return array{advance_percent: int, commission_percent: int, days: int, revisions: int, valid_days: int, terms: ?string} */
    public function all(): array
    {
        $values = [];

        foreach (config('vbc.quote') as $key => $default) {
            $value = $this->settings->get("quote.{$key}", $default);
            $values[$key] = $key === 'terms' ? ($value ?: null) : (int) $value;
        }

        return $values;
    }

    /** @param  array<string, mixed>  $values */
    public function save(array $values): void
    {
        foreach (array_intersect_key($values, config('vbc.quote')) as $key => $value) {
            $this->settings->set("quote.{$key}", (string) $value);
        }
    }
}
