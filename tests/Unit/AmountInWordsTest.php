<?php

namespace Tests\Unit;

use App\Support\AmountInWords;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    public static function amounts(): array
    {
        return [
            [0, 'Rupees Zero Only'],
            [813, 'Rupees Eight Hundred Thirteen Only'],
            [1250.5, 'Rupees One Thousand Two Hundred Fifty and Fifty Paise Only'],
            [100000, 'Rupees One Lakh Only'],
            [12345678, 'Rupees One Crore Twenty Three Lakh Forty Five Thousand Six Hundred Seventy Eight Only'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_indian_number_system(float $amount, string $words): void
    {
        $this->assertSame($words, AmountInWords::inr($amount));
    }
}
