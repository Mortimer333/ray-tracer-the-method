<?php

declare(strict_types=1);

namespace tests\Unit\Manager;

use App\Manager\VirtualProjectorManager;
use Tests\Support\UnitTester;

class VirtualProjectorManagerTest extends \Codeception\Test\Unit
{
    protected UnitTester $tester;

    protected function setUp(): void {
        $this->manager = new VirtualProjectorManager();
    }

    public function testRun(): void
    {
        $this->manager->runSimpleSimulation();
    }
}
