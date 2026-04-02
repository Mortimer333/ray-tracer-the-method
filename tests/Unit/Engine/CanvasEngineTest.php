<?php

declare(strict_types=1);

namespace Tests\Unit\Engine;

use App\Engine\CanvasEngine;
use App\Util\Entity\Canvas;
use App\Util\ValueObject\Color;
use App\Util\ValueObject\Pixel;
use Codeception\Attribute\Depends;
use Tests\Support\UnitTester;

class CanvasEngineTest extends \Codeception\Test\Unit
{
    protected UnitTester $tester;

    protected function setUp(): void {
        $this->engine = new CanvasEngine();
    }

    public function testPixelIsProperlyInsertedAndReplaced(): void
    {
        $canvas = new Canvas(10, 10);
        $color = new Color(0, 0, 0);
        $pixel = $this->engine->setPixel($canvas, 5, 6, $color);
        $setPixel = $canvas->grid[5][6] ?? null;
        $this->assertEquals(5, $pixel->x);
        $this->assertEquals(6, $pixel->y);
        $this->assertSame($color, $pixel->color);
        $this->assertEquals(5, $setPixel->x);
        $this->assertEquals(6, $setPixel->y);
        $this->assertSame($color, $setPixel->color);

        $newColor = new Color(1, 2, 3);
        $pixel = $this->engine->setPixel($canvas, 5, 6, $newColor);
        $setPixel = $canvas->grid[5][6] ?? null;
        $this->assertEquals(5, $pixel->x);
        $this->assertEquals(6, $pixel->y);
        $this->assertSame($newColor, $pixel->color);
        $this->assertEquals(5, $setPixel->x);
        $this->assertEquals(6, $setPixel->y);
        $this->assertSame($newColor, $setPixel->color);
    }

    public function testPixelIsProperlyRetrieved(): void
    {
        $canvas = new Canvas(10, 10);
        $color = new Color(0,200,255);
        $canvas->grid[1][2] = new Pixel(1, 2, $color);
        $pixel = $this->engine->getPixel($canvas, 1, 2);
        $this->assertEquals(1, $pixel->x);
        $this->assertEquals(2, $pixel->y);
        $this->assertSame($color, $pixel->color);
    }

    public function testNotExistingPixelIsRetrievedAsBlack(): void
    {
        $canvas = new Canvas(10, 10);
        $pixel = $this->engine->getPixel($canvas, 1, 2);
        $this->assertEquals(1, $pixel->x);
        $this->assertEquals(2, $pixel->y);
        $this->assertEquals(0, $pixel->color->getR());
        $this->assertEquals(0, $pixel->color->getG());
        $this->assertEquals(0, $pixel->color->getB());
    }

    public function testIfPPMIsGenerated(): void
    {
        $canvas = new Canvas(10, 20);
        $ppm = $this->engine->convertToPPM($canvas);
        $expected = "P3\n10 20\n255\n";
        $this->assertEquals($expected, substr($ppm, 0, strlen($expected)));
    }

    #[Depends("testPixelIsProperlyInsertedAndReplaced")]
    public function testIfPPMColorsAreGenerated(): void
    {
        $canvas = new Canvas(5, 3);
        $this->engine->setPixel($canvas, 0, 0, new Color(1.5, 0, 0));
        $this->engine->setPixel($canvas, 2, 1, new Color(0, .5, 0));
        $this->engine->setPixel($canvas, 4, 2, new Color(-.5, 0, 1));
        $ppm = $this->engine->convertToPPM($canvas);
        $this->assertEquals(
            "P3\n5 3\n255\n"
            . "255 0 0 0 0 0 0 0 0 0 0 0 0 0 0\n"
            . "0 0 0 0 0 0 0 128 0 0 0 0 0 0 0\n"
            . "0 0 0 0 0 0 0 0 0 0 0 0 0 0 255\n",
            $ppm,
        );
    }

    public function testPPMIsGeneratedWithTheMaxLength(): void
    {
        $canvas = new Canvas(10, 2);
        for ($i=0; $i < 10; $i++) {
            for ($j=0; $j < 2; $j++) {
                $this->engine->setPixel($canvas, $i, $j, new Color(1, .8, .6));
            }
        }
        $ppm = $this->engine->convertToPPM($canvas);
        $this->assertEquals(
            "P3\n10 2\n255\n"
            . "255 204 153 255 204 153 255 204 153 255 204 153 255 204 153 255 204\n"
            . "153 255 204 153 255 204 153 255 204 153 255 204 153\n"
            . "255 204 153 255 204 153 255 204 153 255 204 153 255 204 153 255 204\n"
            . "153 255 204 153 255 204 153 255 204 153 255 204 153\n",
            $ppm,
        );
    }
}
