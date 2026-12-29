<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/** Who did what, when and why. Written once and never changed. */
#[Fillable(['user_id', 'user_name', 'subject_type', 'subject_id', 'description', 'note'])]
class Activity extends Model
{
    public const UPDATED_AT = null;

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** The name is copied so the record still reads well after an account is deleted. $visitor: who it was when nobody is logged in. */
    public static function record(string $description, ?Model $subject = null, ?string $note = null, string $visitor = 'System'): self
    {
        $user = auth()->user();

        return self::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? $visitor,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => Str::limit($description, 490),
            'note' => $note,
        ]);
    }
}
