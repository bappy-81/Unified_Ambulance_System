<?php

namespace Tests\Unit;

use App\Enums\AmbulanceType;
use PHPUnit\Framework\TestCase;

class AmbulanceTypeTest extends TestCase
{
    public function test_ambulance_type_enum_returns_all_expected_types(): void
    {
        $values = AmbulanceType::values();

        $this->assertCount(10, $values);
        $this->assertContains('Basic Life Support (BLS)', $values);
        $this->assertContains('Advanced Life Support (ALS)', $values);
        $this->assertContains('ICU Ambulance', $values);
        $this->assertContains('AC Ambulance', $values);
        $this->assertContains('Freezer Ambulance', $values);
    }

    public function test_ambulance_type_has_bilingual_or_bangla_descriptions(): void
    {
        $blsDescription = AmbulanceType::BasicLifeSupport->description();
        $this->assertNotEmpty($blsDescription);
        $this->assertStringContainsString('রোগী', $blsDescription);
    }
}
