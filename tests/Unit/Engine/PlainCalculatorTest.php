<?php

declare(strict_types=1);

namespace Tests\Unit\Engine;

use App\Util\Contract\PlainDescriptorAbstract;
use App\Util\ValueObject\Color;
use App\Util\ValueObject\Point;
use App\Util\ValueObject\Vector;
use Codeception\Attribute\Examples;
use App\Engine\PlainCalculatorEngine;
use Tests\Support\UnitTester;

class PlainCalculatorTest extends \Codeception\Test\Unit
{
    protected UnitTester $tester;

    protected function setUp(): void {
        $this->calc = new PlainCalculatorEngine();
    }

    #[Examples(new Point(1,1,1), new Point(1,1,1), true, "Happy path")]
    #[Examples(new Point(1,1,1), new Point(0,1,1), false, "Different X")]
    #[Examples(new Point(1,1,1), new Point(1,0,1), false, "Different Y")]
    #[Examples(new Point(1,1,1), new Point(1,1,0), false, "Different Z")]
    #[Examples(new Point(1,1,1), new Vector(1,1,1), false, "Different W")]
    #[Examples(new Point(0.1, 0.1, 0.1), new Point(0.1, 0.1, 0.1), true, "Happy path 2")]
    #[Examples(new Point(0.1 + 0.2, 0, 0), new Point(0.3, 0, 0), true, "0.1 + 0.2 should equal 0.3 with epsilon")]
    #[Examples(new Point(1.0000000000001, 0, 0), new Point(1.0000000000002, 0, 0), false, "Just outside the Epsilon range")]
    #[Examples(new Point(0.00000000000000001, 0, 0), new Point(0.0, 0, 0), true, "Zero comparisons")]
    #[Examples(new Point(1000000000.0000001, 0, 0), new Point(1000000000.0000001, 0, 0), true, "Large Numbers")]
    #[Examples(new Point(1, 0, 0), new Point(0.9999999999999998, 0, 0), true, "Prod fail #1")]
    #[Examples(new Point(3, 0, 0), new Point(3.000000000000001, 0, 0), true, "Prod fail #2")]
    #[Examples(new Point(3, 0, 0), new Point(2.999999999999999, 0, 0), true, "Prod fail #3")]
    public function testPointComparing(PlainDescriptorAbstract $a, PlainDescriptorAbstract $b, $expected, $desc): void {
        $this->assertEquals($this->calc->equal($a, $b), $expected, $desc);
    }

    #[Examples(new Vector(1,2,3), new Vector(3,2,1), 4, 4, 4, Vector::class)]
    #[Examples(new Vector(-1,-2,-3), new Point(3,2,1), 2, 0, -2, Point::class)]
    #[Examples(new Color(1,.2,.4), new Color(.9,1,.1), 1.9, 1.2, .5, Color::class)]
    public function testAddingFunctionsProperly(
        PlainDescriptorAbstract $a,
        PlainDescriptorAbstract $b,
        float $x,
        float $y,
        float $z,
        string $class,
    ): void {
        $vector3 = $this->calc->add($a, $b);
        $this->assertEquals($x, $vector3->x);
        $this->assertEquals($y, $vector3->y);
        $this->assertEquals($z, $vector3->z);
        $this->assertInstanceOf($class, $vector3);
    }

    public function testAddingTwoPointResultsInException(): void {
        $vector1 = new Point(-1,-2,-3);
        $point = new Point(3,2,1);
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->add($vector1, $point);
    }

    #[Examples(new Point(-1,-2,-3), new Point(3,2,1), -4, -4, -4, Vector::class)]
    #[Examples(new Point(-1,-2,-3), new Vector(3,2,1), -4, -4, -4, Point::class)]
    #[Examples(new Vector(3,2,1), new Point(-1,-2,-3), 4, 4, 4, Point::class)]
    #[Examples(new Vector(3,2,1), new Vector(-1,-2,-3), 4, 4, 4, Vector::class)]
    #[Examples(new Color(3,2,1), new Color(-1,-2,-3), 4, 4, 4, Color::class)]
    public function testSubtractingFunctionsProperly(
        PlainDescriptorAbstract $a,
        PlainDescriptorAbstract $b,
        float $x,
        float $y,
        float $z,
        string $class,
    ): void {
        $vector3 = $this->calc->subtract($a, $b);
        $this->assertEquals($x, $vector3->x);
        $this->assertEquals($y, $vector3->y);
        $this->assertEquals($z, $vector3->z);
        $this->assertInstanceOf($class, $vector3);
    }

    #[Examples(new Point(1,1,1), PlainCalculatorEngine::BY_X_AXIS, -1, 1, 1)]
    #[Examples(new Point(1,1,1), PlainCalculatorEngine::BY_Y_AXIS, 1, -1, 1)]
    #[Examples(new Point(1,1,1), PlainCalculatorEngine::BY_Z_AXIS, 1, 1, -1)]
    #[Examples(new Point(1,1,1), PlainCalculatorEngine::NEGATE, -1, -1, -1)]
    #[Examples(new Point(1,1,1), PlainCalculatorEngine::BY_X_AXIS | PlainCalculatorEngine::BY_Y_AXIS, -1, -1, 1)]
    #[Examples(new Point(1,1,1), PlainCalculatorEngine::BY_X_AXIS | PlainCalculatorEngine::BY_Z_AXIS, -1, 1, -1)]
    #[Examples(new Point(1,1,1), PlainCalculatorEngine::BY_Y_AXIS | PlainCalculatorEngine::BY_Z_AXIS, 1, -1, -1)]
    #[Examples(new Vector(1,1,1), PlainCalculatorEngine::BY_X_AXIS, -1.0, 1.0, 1.0)]
    public function testDescriptorIsProperlyReflected(
        PlainDescriptorAbstract $a,
        int $option,
        float $x,
        float $y,
        float $z,
    ): void {
        $newDescriptor = $this->calc->reflect($a, $option);
        $this->assertSame($x, $newDescriptor->x);
        $this->assertSame($y, $newDescriptor->y);
        $this->assertSame($z, $newDescriptor->z);
        $this->assertSame($a->w, $newDescriptor->w);
    }

    #[Examples(new Vector(2,3,5), 2, 4, 6, 10)]
    #[Examples(new Vector(2,2,2), 0, 0, 0, 0)]
    #[Examples(new Vector(2,2,2), 1, 2, 2, 2)]
    #[Examples(new Vector(2,2,2), .5, 1, 1, 1)]
    #[Examples(new Color(.2,.3,.4), 2, .4, .6, .8)]
    public function testDescriptorIsMultipliedProperly(
        PlainDescriptorAbstract $a,
        float $factor,
        float $x,
        float $y,
        float $z,
    ): void {
        $descriptor = $this->calc->multiply($a, $factor);
        $this->assertEquals($x, $descriptor->x);
        $this->assertEquals($y, $descriptor->y);
        $this->assertEquals($z, $descriptor->z);
    }

    #[Examples(new Vector(2,3,5), 2, 1, 1.5, 2.5)]
    #[Examples(new Vector(2,2,2), 1, 2, 2, 2)]
    #[Examples(new Vector(2,2,2), .5, 4, 4, 4)]
    public function testDescriptorIsDividedProperly(
        PlainDescriptorAbstract $a,
        float $factor,
        float $x,
        float $y,
        float $z,
    ): void {
        $descriptor = $this->calc->divide($a, $factor);
        $this->assertEquals($x, $descriptor->x);
        $this->assertEquals($y, $descriptor->y);
        $this->assertEquals($z, $descriptor->z);
    }

    public function testDivisionByZeroThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->divide(new Point(1,1,1), 0);
    }

    #[Examples(new Vector(1, 0, 0), 1)]
    #[Examples(new Vector(0, 1, 0), 1)]
    #[Examples(new Vector(0, 0, 1), 1)]
    #[Examples(new Vector(1, 2, 3), 14, true)]
    #[Examples(new Vector(-1, -2, -3), 14, true)]
    public function testMagnitudeIsProperlyCalculated(
        PlainDescriptorAbstract $a,
        float $expected,
        bool $sqrtExpected = false,
    ): void {
        $this->assertEquals(
            $sqrtExpected ? sqrt($expected) : $expected,
            $this->calc->magnitude($a),
        );
    }

    #[Examples(new Vector(4, 0, 0), 1, 0, 0)]
    #[Examples(new Vector(1, 2, 3), 0.26726, 0.53452, 0.80178)]
    public function testNormalizationIsProperlyCalculated(
        PlainDescriptorAbstract $a,
        float $x,
        float $y,
        float $z,
    ): void {
        $vector = $this->calc->normalize($a);
        $this->assertEqualsWithDelta($x, $vector->x, .00001);
        $this->assertEqualsWithDelta($y, $vector->y, .00001);
        $this->assertEqualsWithDelta($z, $vector->z, .00001);
        $this->assertEquals(1, $this->calc->magnitude($vector));
    }

    #[Examples(new Vector(1, 2, 3), new Vector(2, 3, 4), 20)]
    #[Examples(new Vector(0, 0, 0), new Vector(0, 0, 0), 0)]
    #[Examples(new Vector(0, 0, 0), new Vector(1, 1, 1), 0)]
    #[Examples(new Vector(1, 1, 1), new Vector(1, 1, 1), 3)]
    public function testScalarProductIsProperlyCalculated(
        PlainDescriptorAbstract $a,
        PlainDescriptorAbstract $b,
        float $product,
    ): void {
        $this->assertEquals($this->calc->scalar($a, $b), $product);
    }

    #[Examples(new Vector(1, 2, 3), new Vector(2, 3, 4), -1, 2, -1)]
    #[Examples(new Vector(3, 4, 6), new Vector(1, 3, 5), 2, -9, 5)]
    public function testCrossProductIsProperlyCalculated(
        PlainDescriptorAbstract $a,
        PlainDescriptorAbstract $b,
        float $x,
        float $y,
        float $z,
    ): void {
        $vector = $this->calc->cross($a, $b);
        $this->assertEquals($x, $vector->x);
        $this->assertEquals($y, $vector->y);
        $this->assertEquals($z, $vector->z);
        $vector2 = $this->calc->cross($b, $a);
        $this->assertEquals($x, -$vector2->x);
        $this->assertEquals($y, -$vector2->y);
        $this->assertEquals($z, -$vector2->z);
    }
}
