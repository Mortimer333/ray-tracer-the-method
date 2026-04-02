<?php

declare(strict_types=1);

namespace App\Engine;

use App\Util\Contract\PlainDescriptorAbstract;
use App\Util\Enum\DescriptorTypeEnum;
use App\Util\ValueObject\Color;
use App\Util\ValueObject\Point;
use App\Util\ValueObject\Vector;

final class PlainCalculatorEngine
{
    public const BY_X_AXIS = 1 << 0;
    public const BY_Y_AXIS = 1 << 1;
    public const BY_Z_AXIS = 1 << 2;
    public const NEGATE = self::BY_X_AXIS | self::BY_Y_AXIS | self::BY_Z_AXIS;

    public function equal(PlainDescriptorAbstract $a, PlainDescriptorAbstract $b): bool {
        return $a->w === $b->w
            && $this->areEqual($a->x, $b->x)
            && $this->areEqual($a->y, $b->y)
            && $this->areEqual($a->z, $b->z)
        ;
    }

    public function add(
        PlainDescriptorAbstract $descriptor1,
        PlainDescriptorAbstract $descriptor2,
    ): PlainDescriptorAbstract {
        if (
            $descriptor1->w === DescriptorTypeEnum::Point
            && $descriptor2->w === DescriptorTypeEnum::Point
        ) {
            throw new \InvalidArgumentException("Cannot add two points!");
        }

        return $this->descriptorFactoryMethod(
            // I really hate this approach... The book is very weird about operations on "tuples" here.
            // I would rather just do some exception that two Vectors create a Point and that you cannot
            // add two Points, rather than this weird color stuff... I know that colors in RGB
            // also have only 3 values but it weird to allow it to use the same operations...
            //
            // Either way, here is my exception for adding Colors or other values. We keep here the highest number
            // and don't allow to create anything bigger than it. I'm keeping this static and hard coded
            // to keep it quick (otherwise each time we add something, we would have to iterate over all cases
            // and find the biggest).
            min(DescriptorTypeEnum::Color->value, $descriptor1->w->value + $descriptor2->w->value),
            $descriptor1->x + $descriptor2->x,
            $descriptor1->y + $descriptor2->y,
            $descriptor1->z + $descriptor2->z,
        );
    }

    public function subtract(
        PlainDescriptorAbstract $descriptor1,
        PlainDescriptorAbstract $descriptor2,
    ): PlainDescriptorAbstract {
        // I really hate how this started working because we allowed to use Color...
        $w = $descriptor1->w->value;
        if ($descriptor1 instanceof Point && $descriptor2 instanceof Point) {
            $w = DescriptorTypeEnum::Vector->value;
        } else if ($descriptor1 instanceof Point || $descriptor2 instanceof Point) {
            $w = DescriptorTypeEnum::Point->value;
        }

        return $this->descriptorFactoryMethod(
            $w,
            $descriptor1->x - $descriptor2->x,
            $descriptor1->y - $descriptor2->y,
            $descriptor1->z - $descriptor2->z,
        );
    }

    public function reflect(PlainDescriptorAbstract $descriptor, int $options): PlainDescriptorAbstract
    {
        [$x, $y, $z, $w] = $descriptor->toArray();
        if (($options & self::BY_X_AXIS) === self::BY_X_AXIS) {
            $x = -$x;
        }

        if (($options & self::BY_Y_AXIS) === self::BY_Y_AXIS) {
            $y = -$y;
        }

        if (($options & self::BY_Z_AXIS) === self::BY_Z_AXIS) {
            $z = -$z;
        }

        return $this->descriptorFactoryMethod($w, $x, $y, $z);
    }

    public function multiply(PlainDescriptorAbstract $descriptor, float $factor): PlainDescriptorAbstract
    {
        return $this->descriptorFactoryMethod(
            $descriptor->w->value,
            $descriptor->x * $factor,
            $descriptor->y * $factor,
            $descriptor->z * $factor,
        );
    }

    public function divide(PlainDescriptorAbstract $descriptor, float $factor): PlainDescriptorAbstract
    {
        if ($factor == 0) {
            throw new \InvalidArgumentException("Divider cannot be zero!");
        }

        return $this->descriptorFactoryMethod(
            $descriptor->w->value,
            $descriptor->x / $factor,
            $descriptor->y / $factor,
            $descriptor->z / $factor,
        );
    }

    public function magnitude(Vector $descriptor): float
    {
        return sqrt($descriptor->x**2 + $descriptor->y**2 + $descriptor->z**2);
    }

    public function normalize(Vector $descriptor): Vector
    {
        $magnitude = $this->magnitude($descriptor);

        return new Vector(
            $descriptor->x / $magnitude,
            $descriptor->y / $magnitude,
            $descriptor->z / $magnitude,
        );
    }

    public function scalar(Vector $descriptor1, Vector $descriptor2): float
    {
        return $descriptor1->x * $descriptor2->x
            + $descriptor1->y * $descriptor2->y
            + $descriptor1->z * $descriptor2->z
        ;
    }

    public function cross(Vector $a, Vector $b): Vector
    {
        return new Vector(
            $a->y * $b->z - $a->z * $b->y,
            $a->z * $b->x - $a->x * $b->z,
            $a->x * $b->y - $a->y * $b->x,
        );
    }

    public function areEqual(float $a, float $b): bool {
        return abs($a - $b) < PHP_FLOAT_EPSILON * 100; // A working approximation
    }

    private function descriptorFactoryMethod(int $w, float $x, float $y, float $z): PlainDescriptorAbstract
    {
        return match (DescriptorTypeEnum::from($w)) {
            DescriptorTypeEnum::Vector => new Vector($x, $y, $z),
            DescriptorTypeEnum::Point => new Point($x, $y, $z),
            DescriptorTypeEnum::Color => new Color($x, $y, $z),
        };
    }
}
