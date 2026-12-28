<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public function test_normalizes_a_local_number_with_separators(): void
    {
        $this->assertSame('0712345678', PhoneNumber::normalize('07 12 34 56 78'));
        $this->assertSame('0712345678', PhoneNumber::normalize('07.12.34.56.78'));
        $this->assertSame('0712345678', PhoneNumber::normalize('07-12-34-56-78'));
    }

    public function test_strips_the_plus_225_country_code(): void
    {
        $this->assertSame('0712345678', PhoneNumber::normalize('+225 07 12 34 56 78'));
    }

    public function test_strips_the_00225_country_code(): void
    {
        $this->assertSame('0712345678', PhoneNumber::normalize('00225 07 12 34 56 78'));
    }

    public function test_00225_and_plus_225_and_local_forms_normalize_to_the_same_value(): void
    {
        $local = PhoneNumber::normalize('07 12 34 56 78');

        $this->assertSame($local, PhoneNumber::normalize('+225 07 12 34 56 78'));
        $this->assertSame($local, PhoneNumber::normalize('00225 07 12 34 56 78'));
    }

    public function test_null_and_empty_input_normalize_to_null(): void
    {
        $this->assertNull(PhoneNumber::normalize(null));
        $this->assertNull(PhoneNumber::normalize(''));
        $this->assertNull(PhoneNumber::normalize('   '));
    }

    /**
     * Côte d'Ivoire : numéros à 10 chiffres depuis 2021, le 0 initial se garde à
     * l'international (+225 07…). L'ancien code le retirait → lien WhatsApp vers un
     * mauvais numéro.
     */
    public function test_whatsapp_number_keeps_the_leading_zero_of_a_local_number(): void
    {
        $this->assertSame('2250712345678', PhoneNumber::whatsappNumber('07 12 34 56 78'));
        $this->assertSame('2250712345678', PhoneNumber::whatsappNumber('0712345678'));
    }

    public function test_whatsapp_number_keeps_an_international_number_as_is(): void
    {
        $this->assertSame('2250712345678', PhoneNumber::whatsappNumber('+225 07 12 34 56 78'));
        $this->assertSame('2250712345678', PhoneNumber::whatsappNumber('00225 07 12 34 56 78'));
        $this->assertSame('33612345678', PhoneNumber::whatsappNumber('+33 6 12 34 56 78'));
    }

    public function test_whatsapp_url_is_null_without_a_number_and_encodes_the_message(): void
    {
        $this->assertNull(PhoneNumber::whatsappUrl(null));
        $this->assertNull(PhoneNumber::whatsappUrl(''));
        $this->assertSame('https://wa.me/2250712345678', PhoneNumber::whatsappUrl('0712345678'));
        $this->assertSame('https://wa.me/2250712345678?text=Bonjour%20%C3%A0%20vous', PhoneNumber::whatsappUrl('0712345678', 'Bonjour à vous'));
    }
}
