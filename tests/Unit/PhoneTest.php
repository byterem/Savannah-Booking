<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public function test_local_numbers_starting_with_zero_get_the_254_prefix(): void
    {
        $this->assertSame('254712345678', Phone::whatsapp('0712345678'));
        $this->assertSame('254112345678', Phone::whatsapp('0112345678'));
    }

    public function test_international_numbers_stay_in_the_whatsapp_format(): void
    {
        $this->assertSame('254712345678', Phone::whatsapp('+254712345678'));
        $this->assertSame('254712345678', Phone::whatsapp('254712345678'));
    }

    public function test_spaces_are_removed(): void
    {
        $this->assertSame('254712345678', Phone::whatsapp('0712 345 678'));
        $this->assertSame('254712345678', Phone::whatsapp('+254 712 345 678'));
    }

    public function test_other_numbers_are_only_cleaned(): void
    {
        $this->assertSame('447911123456', Phone::whatsapp('+44 7911 123456'));
    }

    public function test_sms_helper_formats_kenyan_mobiles_to_plus_254(): void
    {
        $this->assertSame('+254712345678', Phone::sms('0712345678'));
        $this->assertSame('+254112345678', Phone::sms('0112345678'));
        $this->assertSame('+254712345678', Phone::sms('+254712345678'));
        $this->assertSame('+254712345678', Phone::sms('0712 345 678'));
        $this->assertSame('+254712345678', Phone::sms('254712345678'));
    }

    public function test_sms_helper_rejects_non_kenyan_or_non_mobile_numbers(): void
    {
        foreach (['+447911123456', '+255712345678', '0201234567', '07123456789', '071234567', '', 'abc', '+254812345678'] as $number) {
            $this->assertNull(Phone::sms($number), 'Number should be rejected: '.$number);
        }
    }
}
