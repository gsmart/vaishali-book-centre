<?php

namespace App\Http\Requests;

use App\Enums\CategoryType;
use App\Models\DesignerProfile;
use App\Models\DesignRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The Custom Design Studio form. The team uses the same rules for a customer at the counter. */
class StoreDesignRequestRequest extends StoreEnquiryRequest
{
    public function rules(): array
    {
        return Arr::except(parent::rules(), ['message']) + [
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('type', CategoryType::Design->value)],
            'style' => ['nullable', Rule::in(array_keys(config('vbc.design_styles')))],
            'budget' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'needed_by' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.now(config('vbc.timezone'))->toDateString()],
            'brief' => ['required', 'string', 'max:3000'],
            'designer' => ['nullable', 'string', 'max:60'],
            'references' => ['nullable', 'array', 'max:'.DesignRequest::MAX_REFERENCES],
            'references.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'brief.required' => 'Please tell us what you would like us to design.',
            'needed_by.after_or_equal' => 'Please choose a date from today on.',
            'references.max' => 'Please add up to '.DesignRequest::MAX_REFERENCES.' files.',
            'references.*.mimes' => 'Please add photos (JPG, PNG or WebP) or PDF files.',
            'references.*.max' => 'Each file can be up to 5 MB.',
            'references.*.uploaded' => 'A file is too large for the server. Please add a smaller one.',
        ];
    }

    /** @return array<string, mixed> */
    public function requestData(): array
    {
        return $this->safe()->only(['name', 'phone', 'email', 'category_id', 'style', 'quantity', 'needed_by', 'brief']) + [
            'budget_paise' => $this->filled('budget') ? $this->integer('budget') * 100 : null,
            'preferred_designer_id' => self::findDesigner($this->validated('designer'))?->id,
        ];
    }

    /** @return array<int, UploadedFile> */
    public function references(): array
    {
        return array_values((array) $this->file('references', []));
    }

    /** Only designers this visitor can see. Someone else is simply "no preference". */
    public static function findDesigner(mixed $slug): ?DesignerProfile
    {
        $profile = is_string($slug) && $slug !== '' ? DesignerProfile::visible()->find((int) Str::afterLast($slug, '-')) : null;

        return $profile?->slug() === $slug ? $profile : null;
    }
}
