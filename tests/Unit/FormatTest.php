<?php

namespace Tests\Unit;

use App\Support\Format;
use PHPUnit\Framework\TestCase;

class FormatTest extends TestCase
{
    public function test_numeric_formats(): void
    {
        $this->assertSame('1,234.50 kg', Format::kg(1234.5));
        $this->assertSame('1,235 kg', Format::kg('1234.5', 0));
        $this->assertSame('12 %', Format::percent(12));
        $this->assertSame('1 pza', Format::pieces(1));
        $this->assertSame('2,500 pzas', Format::pieces(2500));
    }

    public function test_empty_and_non_numeric_values_show_dash(): void
    {
        foreach ([Format::kg(null), Format::kg('abc'), Format::percent(null), Format::pieces(null), Format::minutes(null), Format::date(null), Format::dateTime('')] as $text) {
            $this->assertSame(Format::EMPTY, $text);
        }
    }

    public function test_minutes_are_humanized(): void
    {
        $this->assertSame('45 min', Format::minutes(45));
        $this->assertSame('2 h', Format::minutes(120));
        $this->assertSame('2 h 30 min', Format::minutes(150));
        $this->assertSame(Format::EMPTY, Format::minutes(-5));
    }

    public function test_dates(): void
    {
        $this->assertSame('05/03/2026', Format::date('2026-03-05'));
        $this->assertSame('05/03/2026 14:30', Format::dateTime('2026-03-05 14:30:00'));
    }

    public function test_iso_week_shows_dates_not_numbers(): void
    {
        $this->assertSame('26 ene – 01 feb 2026', Format::isoWeek(2026, 5));
        $this->assertSame('29 dic 2025 – 04 ene 2026', Format::isoWeek(2026, 1));
        $this->assertSame(Format::EMPTY, Format::isoWeek(null, 5));
        $this->assertSame(Format::EMPTY, Format::isoWeek(2026, null));
    }
}
