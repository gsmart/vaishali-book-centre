<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryType;
use App\Models\DigitalTitle;
use App\Support\PageList;
use App\Support\PrivateFiles;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class DigitalTitleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $title = $this->route('digital_title');

        return $title instanceof DigitalTitle ? $this->user()->can('update', $title) : $this->user()->can('create', DigitalTitle::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'edition' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('type', CategoryType::Title->value)],
            'catalogue_id' => ['nullable', 'integer', Rule::exists('catalogues', 'id')],
            'is_free' => ['boolean'],
            'price' => ['nullable', 'decimal:0,2', 'min:0', 'max:1000000'],
            'months' => ['required', 'integer', 'min:1', 'max:120'],
            'preview_pages' => ['nullable', 'string', 'max:190', 'regex:'.PageList::PATTERN],
            'rights_cleared' => ['boolean'],
            'rights_note' => ['nullable', 'required_if_accepted:rights_cleared', 'string', 'max:500'],
            'is_active' => ['boolean'],
            // A failed upload has no real file, so say what the limit is.
            'pdf' => ['nullable', fn (string $field, mixed $file, Closure $fail) => $file instanceof UploadedFile && ! $file->isValid()
                && $fail('This file is too large for the server. The most is '.round(PrivateFiles::maxKilobytes() / 1024).' MB.'),
                'file', 'mimes:pdf', 'max:'.PrivateFiles::maxKilobytes()],
        ];
    }

    public function messages(): array
    {
        return [
            'preview_pages.regex' => 'Write page numbers like 1-4, 9.',
            'rights_note.required_if_accepted' => 'Write who gave the permission and when.',
        ];
    }

    /** @return array<string, mixed> */
    public function titleData(): array
    {
        return $this->safe()->only(['title', 'edition', 'description', 'category_id', 'catalogue_id', 'months', 'preview_pages', 'rights_note']) + [
            'is_free' => $this->boolean('is_free'),
            'price_paise' => $this->boolean('is_free') ? 0 : (int) round($this->float('price') * 100),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
