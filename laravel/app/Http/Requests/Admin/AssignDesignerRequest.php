<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\DesignerProfile;
use Illuminate\Validation\Validator;

class AssignDesignerRequest extends ManageRequest
{
    public function rules(): array
    {
        return [
            'designer_id' => ['nullable', 'integer'],
            'designer_brief' => ['nullable', 'required_with:designer_id', 'string', 'max:3000'],
            'references' => ['nullable', 'array'],
            'references.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return ['designer_brief.required_with' => 'Write what the designer should make.'];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->filled('designer_id') || $this->integer('designer_id') === $this->designRequest()->designer_id) {
                return;
            }

            $designer = $this->designer();

            if (! $designer) {
                $validator->errors()->add('designer_id', 'This designer is not available. Choose someone else.');
            } elseif ($designer->is_demo && ! $this->designRequest()->is_test) {
                $validator->errors()->add('designer_id', 'Demo designers can only get test requests.');
            }
        }];
    }

    public function designer(): ?DesignerProfile
    {
        return DesignerProfile::whereHas('user', fn ($q) => $q->where('role', Role::Designer)
            ->when($this->integer('designer_id') !== $this->designRequest()->designer_id, fn ($q) => $q->active()))
            ->find($this->input('designer_id'));
    }
}
