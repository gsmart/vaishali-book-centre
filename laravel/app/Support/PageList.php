<?php

namespace App\Support;

/** Page numbers written by people, such as "1-4, 9". */
class PageList
{
    public const PATTERN = '/^\s*\d{1,4}(\s*-\s*\d{1,4})?(\s*,\s*\d{1,4}(\s*-\s*\d{1,4})?)*\s*$/';

    /** @return array<int, int> sorted, without doubles, none above $last */
    public static function parse(?string $text, int $last): array
    {
        $pages = [];

        foreach (array_filter(explode(',', (string) $text), 'filled') as $part) {
            [$from, $to] = array_map('intval', explode('-', $part, 2)) + [1 => (int) $part];

            for ($page = max(1, $from); $page <= min($to, $last); $page++) {
                $pages[$page] = $page;
            }
        }

        sort($pages);

        return $pages;
    }
}
