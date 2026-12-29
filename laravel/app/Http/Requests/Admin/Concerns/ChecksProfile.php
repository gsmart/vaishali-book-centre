<?php

namespace App\Http\Requests\Admin\Concerns;

use Illuminate\Validation\Validator;

/** An unfinished profile can be saved, but not sent or approved. */
trait ChecksProfile
{
    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($missing = $this->route('designer')->missing()) {
                $validator->errors()->add('profile', 'Still missing: '.implode(', ', $missing).'.');
            }
        }];
    }
}
