<?php

namespace Tests\Feature\Rules;

use App\Rules\NoContactDetails;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NoContactDetailsTest extends TestCase
{
    /** @return array<string, array{0: string, 1: bool}> */
    public static function texts(): array
    {
        return [
            'mobile' => ['Call 9820012345', false],
            'spaced mobile' => ['+91 98200 12345', false],
            'dashed mobile' => ['982-001-2345', false],
            'email' => ['write to me@example.com', false],
            'web address' => ['see www.example.org', false],
            'bare domain' => ['myjewels.in has more', false],
            'handle' => ['Insta @asha.designs', false],
            'weights and purity' => ['22K gold, 40.5 g, 18 diamonds, size 6-7', true],
            'price range' => ['Usually 60000 - 80000 rupees', true],
            'years and counts' => ['Since 1998, over 1200 pieces', true],
            'ordinary punctuation' => ['Rings, pendants. In gold and silver.', true],
        ];
    }

    #[DataProvider('texts')]
    public function test_finds_contact_details_and_leaves_ordinary_text_alone(string $text, bool $passes): void
    {
        $this->assertSame($passes, Validator::make(['text' => $text], ['text' => [new NoContactDetails]])->passes());
    }
}
