<?php

namespace Tests\Unit;

use Tests\Support\UnitTester;
use App\Util\ValueObject\Point;
use App\Util\ValueObject\Vector;

class PlainDescriptorsTest extends \Codeception\Test\Unit
{
    protected UnitTester $tester;

    protected function _before(): void
    {
    }

    public function testGeneratePointAndTestSerialization(): void
    {
        $point = new Point(1, 2, 3);
        $serialized = $point->toArray();
        $this->tester->assertEquals(1.0, $serialized[0]);
        $this->tester->assertEquals(2.0, $serialized[1]);
        $this->tester->assertEquals(3.0, $serialized[2]);
        $this->tester->assertEquals(1.0, $serialized[3]); // Type check
    }

    public function testGenerateVectorAndTestSerialization(): void
    {
        $vector = new Vector(1, 2, 3);
        $serialized = $vector->toArray();
        $this->tester->assertEquals(1.0, $serialized[0]);
        $this->tester->assertEquals(2.0, $serialized[1]);
        $this->tester->assertEquals(3.0, $serialized[2]);
        $this->tester->assertEquals(0.0, $serialized[3]); // Type check
    }
}
