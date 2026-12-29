<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->account() ? $this->user()->can('update', $this->account()) : $this->user()->can('create', User::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->account())],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +()-]{8,}$/'],
            // Nobody can change their own kind of account or areas.
            'role' => $this->isOwnAccount() ? ['prohibited'] : ['required', Rule::enum(Role::class)->only(UserPolicy::assignableRoles($this->user()))],
            'permissions' => $this->isOwnAccount() ? ['prohibited'] : ['nullable', 'array'],
            'permissions.*' => [Rule::enum(Permission::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    /** @return array<string, mixed> */
    public function accountData(): array
    {
        $data = $this->safe()->only(['name', 'email', 'phone', 'role']);

        if (isset($data['role'])) {
            $data['permissions'] = $data['role'] === Role::Staff->value ? array_values($this->validated('permissions') ?? []) : null;
        }

        return $data;
    }

    private function account(): ?User
    {
        return $this->route('user');
    }

    private function isOwnAccount(): bool
    {
        return (bool) $this->account()?->is($this->user());
    }
}
