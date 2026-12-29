<?php

namespace App\Models;

use App\Enums\RequestFileKind;
use App\Support\PrivateFiles;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A private file of a design request. There is no public address: controllers check who is asking. */
#[Fillable(['kind', 'path', 'url', 'name', 'size', 'uploaded_by', 'customer_at', 'designer_at'])]
class DesignRequestFile extends Model
{
    protected function casts(): array
    {
        return [
            'kind' => RequestFileKind::class,
            'size' => 'integer',
            'customer_at' => 'datetime',
            'designer_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (DesignRequestFile $file) => PrivateFiles::delete($file->path));
    }

    public function designRequest(): BelongsTo
    {
        return $this->belongsTo(DesignRequest::class);
    }

    public function isImage(): bool
    {
        return in_array($this->extension(), ['webp', 'jpg', 'jpeg', 'png'], true);
    }

    public function extension(): string
    {
        return strtolower(pathinfo((string) $this->path, PATHINFO_EXTENSION));
    }

    /** Used instead of the original name, which may tell the customer and designer who the other is. */
    public function publicName(): string
    {
        return "{$this->kind->label()} {$this->id}".($this->path ? ".{$this->extension()}" : '');
    }
}
