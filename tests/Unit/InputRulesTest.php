<?php

namespace Tests\Unit;

use App\Support\Format;
use App\Support\InputRules;
use PHPUnit\Framework\TestCase;

class InputRulesTest extends TestCase
{
    public function test_rfc_normalization_and_regex_validation(): void
    {
        $this->assertSame('BIN010203ABC', InputRules::normalizeRfc(' bin-010203 abc '));
        $this->assertSame('GACL880515HDF', InputRules::normalizeRfc('gacl880515hdf'));
        $this->assertNull(InputRules::normalizeRfc('   '));

        $this->assertMatchesRegularExpression(InputRules::RFC_REGEX, 'BIN010203ABC');
        $this->assertMatchesRegularExpression(InputRules::RFC_REGEX, 'GACL880515HDF');
        $this->assertMatchesRegularExpression(InputRules::RFC_REGEX, 'XAXX010101000');

        $this->assertDoesNotMatchRegularExpression(InputRules::RFC_REGEX, 'BIN010203AB'); // 11 chars
        $this->assertDoesNotMatchRegularExpression(InputRules::RFC_REGEX, 'BIN011303ABC'); // mes 13 inválido
        $this->assertDoesNotMatchRegularExpression(InputRules::RFC_REGEX, 'BIN010232ABC'); // día 32 inválido
        $this->assertDoesNotMatchRegularExpression(InputRules::RFC_REGEX, '123010203ABC'); // prefijo numérico
    }

    public function test_phone_normalization_and_validation_with_national_and_international_ladas(): void
    {
        $this->assertSame('81 1234 5678', InputRules::normalizePhone('8112345678'));
        $this->assertSame('55 9876 5432', InputRules::normalizePhone('55-9876-5432'));
        $this->assertSame('33 4455 6677', InputRules::normalizePhone('(33) 4455 6677'));
        $this->assertSame('662 444 5566', InputRules::normalizePhone('6624445566'));
        $this->assertSame('+52 81 1234 5678', InputRules::normalizePhone('+528112345678'));
        $this->assertSame('+52 662 444 5566', InputRules::normalizePhone('+526624445566'));
        $this->assertSame('+1 956 123 4567', InputRules::normalizePhone('+19561234567'));
        $this->assertSame('+34 612345678', InputRules::normalizePhone('+34 612 345 678'));
        $this->assertSame('+502 55123456', InputRules::normalizePhone('+50255123456'));
        $this->assertNull(InputRules::normalizePhone('   '));

        $this->assertSame(['dial_code' => '+52', 'local' => '81 1234 5678'], InputRules::splitPhone('+528112345678'));
        $this->assertSame(['dial_code' => '+1', 'local' => '9561234567'], InputRules::splitPhone('+1 956 123 4567'));
        $this->assertSame(['dial_code' => '+502', 'local' => '55123456'], InputRules::splitPhone('+50255123456'));
        $this->assertSame(['dial_code' => '+52', 'local' => '81 1234 5678'], InputRules::splitPhone('8112345678'));
        $this->assertSame(['dial_code' => '+52', 'local' => ''], InputRules::splitPhone(null));

        $this->assertTrue(InputRules::isValidPhone('81 1234 5678'));
        $this->assertTrue(InputRules::isValidPhone('662 444 5566'));
        $this->assertTrue(InputRules::isValidPhone('+52 81 1234 5678'));
        $this->assertTrue(InputRules::isValidPhone('+1 956 123 4567'));
        $this->assertTrue(InputRules::isValidPhone('+34 612345678'));
        $this->assertTrue(InputRules::isValidPhone('+502 55123456'));

        $this->assertFalse(InputRules::isValidPhone('12345'));
        $this->assertFalse(InputRules::isValidPhone('81123456789')); // 11 sin +
        $this->assertFalse(InputRules::isValidPhone('+52811234')); // incompleto
        $this->assertFalse(InputRules::isValidPhone('81abc45678')); // letras
    }

    public function test_email_normalization_and_person_name_validation(): void
    {
        $this->assertSame('compras@empresa.mx', InputRules::normalizeEmail('  COMPRAS@Empresa.MX '));
        $this->assertNull(InputRules::normalizeEmail(''));

        $this->assertMatchesRegularExpression(InputRules::PERSON_NAME_REGEX, 'Ing. Laura Méndez');
        $this->assertMatchesRegularExpression(InputRules::PERSON_NAME_REGEX, "O'Connor José-María");
        $this->assertDoesNotMatchRegularExpression(InputRules::PERSON_NAME_REGEX, 'Carlos 123');
    }

    public function test_format_money_formats_currency_and_handles_null(): void
    {
        $this->assertSame('$25,000.00', Format::money(25000));
        $this->assertSame('$1,234.50', Format::money('1234.5'));
        $this->assertSame(Format::EMPTY, Format::money(null));
    }
}

