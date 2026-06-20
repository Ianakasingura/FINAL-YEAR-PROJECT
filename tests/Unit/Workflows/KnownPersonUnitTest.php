<?php

namespace Tests\Unit\Workflows;

use App\Models\KnownPerson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnownPersonUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_known_person_constants_are_correct()
    {
        $this->assertEquals('active', KnownPerson::STATUS_ACTIVE);
        $this->assertEquals('inactive', KnownPerson::STATUS_INACTIVE);
        $this->assertEquals('low', KnownPerson::RISK_LOW);
        $this->assertEquals('critical', KnownPerson::RISK_CRITICAL);
    }

    public function test_soft_deletes_exclude_person_from_queries()
    {
        $person = KnownPerson::create([
            'reference_number' => 'TEST-001',
            'full_name' => 'Soft Delete Test',
            'status' => KnownPerson::STATUS_ACTIVE,
            'risk_level' => KnownPerson::RISK_LOW,
        ]);

        $this->assertDatabaseCount('known_persons', 1);

        $person->delete();

        // The record still exists in the database
        $this->assertDatabaseCount('known_persons', 1);

        // But it should be excluded from standard Eloquent queries
        $this->assertEquals(0, KnownPerson::count());
        $this->assertNull(KnownPerson::find($person->id));
        
        // It should be accessible via withTrashed
        $this->assertNotNull(KnownPerson::withTrashed()->find($person->id));
    }
}
