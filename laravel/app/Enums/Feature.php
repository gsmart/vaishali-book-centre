<?php

namespace App\Enums;

use App\Support\Settings;

/**
 * Parts of the site the owner can switch in Admin > Features. To add one: add a case here,
 * then use the "feature:<value>" middleware on its routes and isOpen() / isListed() in views.
 */
enum Feature: string
{
    case Registration = 'registration';
    case DesignerRegistration = 'designer_registration';
    case Reviews = 'reviews';
    case AiVideos = 'ai_videos';
    case DesignersGallery = 'designers_gallery';
    case DesignStudio = 'design_studio';
    case DigitalLibrary = 'digital_library';
    case OnlineOrders = 'online_orders';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Customer registration',
            self::DesignerRegistration => 'Designer registration',
            self::Reviews => 'Reviews',
            self::AiVideos => 'AI Brand Videos',
            self::DesignersGallery => "Designers' Gallery",
            self::DesignStudio => 'Custom Design Studio',
            self::DigitalLibrary => 'Digital catalogues and Archives',
            self::OnlineOrders => 'Ordering on the website',
            self::Email => 'Email sending',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Registration => 'Visitors can create a customer account themselves.',
            self::DesignerRegistration => 'Visitors can register as a designer. The team can always create designers.',
            self::Reviews => 'Reviews are shown on product pages and customers can write them.',
            self::AiVideos => 'The AI page under Services.',
            self::DesignersGallery => 'Designer profiles. When off, the menu shows Jewel Designs as before.',
            self::DesignStudio => 'The form to ask for a custom design. When off, requests already made can still be followed.',
            self::DigitalLibrary => 'Reading catalogues on the website, free Archives and the plans page. When off, nobody can read, also customers who paid.',
            self::OnlineOrders => 'Customers can order digital catalogues and plans. When off, they are asked to contact you; the team can still add orders.',
            self::Email => 'When off, emails wait in the Outbox instead of being sent.',
        };
    }

    /**
     * Only pages can be "coming soon" or in test.
     *
     * @return array<int, FeatureMode>
     */
    public function modes(): array
    {
        return match ($this) {
            self::AiVideos, self::DesignersGallery, self::DesignStudio, self::DigitalLibrary => FeatureMode::cases(),
            self::OnlineOrders => [FeatureMode::Off, FeatureMode::Test, FeatureMode::Live],
            default => [FeatureMode::Off, FeatureMode::Live],
        };
    }

    /** New features start off, so releasing the code changes nothing on the site. */
    public function defaultMode(): FeatureMode
    {
        return match ($this) {
            self::DesignersGallery, self::DesignStudio, self::DigitalLibrary, self::OnlineOrders => FeatureMode::Off,
            default => FeatureMode::Live,
        };
    }

    public function settingKey(): string
    {
        return "feature.{$this->value}";
    }

    public function isForcedOff(): bool
    {
        return in_array($this->value, config('features.off'), true);
    }

    public function mode(): FeatureMode
    {
        if ($this->isForcedOff()) {
            return FeatureMode::Off;
        }

        $mode = FeatureMode::tryFrom((string) app(Settings::class)->get($this->settingKey()));

        return in_array($mode, $this->modes(), true) ? $mode : $this->defaultMode();
    }

    /** Usable by whoever is looking: live, or in test and they are on the team. */
    public function isOpen(): bool
    {
        return match ($this->mode()) {
            FeatureMode::Live => true,
            FeatureMode::Test => (bool) auth()->user()?->isTeam(),
            default => false,
        };
    }

    /** Linked in menus: everything except off. */
    public function isListed(): bool
    {
        return $this->mode() !== FeatureMode::Off;
    }
}
