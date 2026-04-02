<?php

declare(strict_types=1);

namespace App\Engine;

use App\Util\Entity\Canvas;
use App\Util\ValueObject\Color;
use App\Util\ValueObject\Pixel;
use App\Util\ValueObject\Point;

final class CanvasEngine
{
    public function setPoint(Canvas $canvas, Point $point, Color $color): Pixel|null
    {
        if ($point->x > $canvas->width || $point->x < 0 || $point->y < 0 || $point->y > $canvas->height) {
            return null;
        }

        return $this->setPixel(
            $canvas,
            (int) $point->x,
            $canvas->height - ((int) $point->y),
            $color,
        );
    }

    public function setPixel(Canvas $canvas, int $x, int $y, Color $color): Pixel
    {
        $this->verifyCanvasBoundaries($canvas, $x, $y);

        $pixel = new Pixel($x, $y, $color);
        $canvas->grid[$x][$y] = $pixel;

        return $pixel;
    }

    public function getPixel(Canvas $canvas, int $x, int $y): Pixel
    {
        $this->verifyCanvasBoundaries($canvas, $x, $y);

        $pixel = $canvas->grid[$x][$y] ?? null;
        if (!$pixel) {
            // This way we don't have to set whole canvas from the start
            // in case it will be overwritten by something else
            $pixel = $this->setPixel($canvas, $x, $y, new Color(0,0,0));
        }

        return $pixel;
    }

    public function saveToPPM(Canvas $canvas, string $path, string $name): bool
    {
        try {
            $name = preg_replace('/.ppm$/', '', $name) . ".ppm";
            $path = rtrim($path, "/") . "/";
            if (!is_writable($path)) {
                throw new \Exception("Passed path is not writable");
            }
            $file = fopen($path . $name, "w");
            if (!$file) {
                throw new \Exception("Coudln\'t open new file");
            }
            fwrite($file, $this->convertToPPM($canvas));
            fclose($file);
        } catch (\Throwable) {
            unlink($path . $name);
            return false;
        }

        return true;
    }

    public function convertToPPM(Canvas $canvas): string
    {
        $maxLength = 70;
        $maxColor = 255;
        $header ="P3" . PHP_EOL
            . $canvas->width . " " . $canvas->height . PHP_EOL
            . $maxColor . PHP_EOL
        ;

        $body = "";
        $line = "";
        for ($y=0; $y < $canvas->height; $y++) {
            for ($x=0; $x < $canvas->width; $x++) {
                $pixel = $this->getPixel($canvas, $x, $y);
                foreach (["getR", "getG", "getB"] as $methodName) {
                    $color = $this->getBetween($pixel->color->$methodName()*$maxColor, 0, 255);
                    if (strlen($line . $color) >= $maxLength) {
                        $body .= trim($line) . PHP_EOL;
                        $line = "";
                    }
                    if (strlen($line) > 0) {
                        $line .= " ";
                    }
                    $line .= $color;
                }
            }
            if (strlen($line) >= 0) {
                $body .= trim($line) . PHP_EOL;
                $line = "";
            }
        }


        return $header . $body;
    }

    private function verifyCanvasBoundaries(Canvas $canvas, int $x, int $y): void {
        if ($x < 0 || $canvas->width < $x || $y < 0 || $canvas->height < $y) {
            throw new \InvalidArgumentException(
                sprintf(
                    "Provided coordinates (%d, %d) for pixel is outside canvas range (%d, %d)",
                    $x,
                    $y,
                    $canvas->width,
                    $canvas->height,
                )
            );
        }
    }

    private function getBetween(float $value, float $min, float $max): float
    {
        return round(min($max, max($value, $min)));
    }
}
