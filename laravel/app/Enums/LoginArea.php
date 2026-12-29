<?php

namespace App\Enums;

/** The separate login pages. Each lets in only its own kinds of account (App\Http\Requests\Auth\LoginRequest). */
enum LoginArea: string
{
    case Customer = 'customer';
    case Designer = 'designer';
    case Team = 'team';

    public static function for(Role $role): self
    {
        return match ($role) {
            Role::Jeweller => self::Customer,
            Role::Designer => self::Designer,
            Role::Admin, Role::Staff => self::Team,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer login',
            self::Designer => 'Designer login',
            self::Team => 'VBC team login',
        };
    }

    public function intro(): string
    {
        return match ($this) {
            self::Customer => 'See your catalogues, orders and design requests.',
            self::Designer => 'Manage your profile, your designs and your jobs.',
            self::Team => 'For the owner and staff of Vaishali Book Centre.',
        };
    }

    /** Customers keep the plain address, /login. */
    public function path(string $page): string
    {
        return $this === self::Customer ? $page : "{$this->value}/{$page}";
    }

    public function routeName(string $page = 'login'): string
    {
        return $this === self::Customer ? $page : "{$this->value}.{$page}";
    }

    /** The account people create on this area's registration page. Null for the team: the owner adds them. */
    public function registers(): ?Role
    {
        return match ($this) {
            self::Customer => Role::Jeweller,
            self::Designer => Role::Designer,
            self::Team => null,
        };
    }

    public function isOpenForRegistration(): bool
    {
        return in_array($this->registers(), Role::selfRegistrable(), true);
    }

    public function wrongPageMessage(): string
    {
        return match ($this) {
            self::Customer => 'This is a customer account. Please use the customer login page.',
            self::Designer => 'This is a designer account. Please use the designer login page.',
            self::Team => 'This is a VBC team account. Please use the VBC team login page.',
        };
    }
}
