<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryType;
use App\Models\DesignerProfile;
use App\Rules\NoContactDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DesignerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->profile());
    }

    public function rules(): array
    {
        $text = fn (int $max): array => ['nullable', 'string', "max:{$max}", ...($this->user()->isTeam() ? [] : [new NoContactDetails])];

        return [
            'display_name' => [...$text(80), 'required_if_accepted:show_name'],
            'show_name' => ['boolean'],
            'specialisation' => $text(120),
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:70'],
            'about' => $text(1500),
            'project_types' => $text(300),
            'skills' => ['nullable', 'array'],
            'skills.*' => [Rule::in(array_keys(config('vbc.designer_skills')))],
            'styles' => ['nullable', 'array'],
            'styles.*' => [Rule::in(array_keys(config('vbc.design_styles')))],
            'jewellery_types' => ['nullable', 'array'],
            'jewellery_types.*' => ['integer', Rule::exists('categories', 'id')->where('type', CategoryType::Design->value)],
            'price_from' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'price_to' => ['nullable', 'integer', 'min:0', 'max:10000000', Rule::when($this->filled('price_from'), 'gte:price_from')],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'max:4096'],
            'remove_photos' => ['nullable', 'array'],
            // Only photos of this profile can be removed.
            'remove_photos.*' => ['string', Rule::in($this->profile()->portfolio ?? [])],
        ];
    }

    public function messages(): array
    {
        return [
            'display_name.required_if_accepted' => 'Write the name to show, or untick the box.',
            'price_to.gte' => 'The highest price must be the same as or above the lowest.',
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $total = count($this->profile()->portfolio ?? []) - count((array) $this->input('remove_photos', [])) + count($this->photos());

            if ($total > DesignerProfile::MAX_PHOTOS) {
                $validator->errors()->add('photos', 'A profile can have up to '.DesignerProfile::MAX_PHOTOS.' photos.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function profileData(): array
    {
        $paise = fn (string $field): ?int => $this->filled($field) ? $this->integer($field) * 100 : null;

        return $this->safe()->only(['display_name', 'specialisation', 'about', 'project_types']) + [
            'show_name' => $this->boolean('show_name'),
            'experience_years' => $this->filled('experience_years') ? $this->integer('experience_years') : null,
            'skills' => array_values($this->validated('skills') ?? []),
            'styles' => array_values($this->validated('styles') ?? []),
            'jewellery_types' => array_map('intval', array_values($this->validated('jewellery_types') ?? [])),
            'price_from_paise' => $paise('price_from'),
            'price_to_paise' => $paise('price_to'),
        ];
    }

    /** @return array<int, UploadedFile> */
    public function photos(): array
    {
        return array_values((array) $this->file('photos', []));
    }

    private function profile(): DesignerProfile
    {
        return $this->route('designer');
    }
}
