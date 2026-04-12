<?php

declare(strict_types=1);

namespace App\Util\ValueObject;

use App\Engine\MatrixCalculatorEngine;

final readonly class MatrixRotation extends Matrix
{
    public const BY_X_AXIS = 1 << 0;
    public const BY_Y_AXIS = 1 << 1;
    public const BY_Z_AXIS = 1 << 2;
    public float $radian;

    public function __construct(
        float $radian,
        public int $rotation,
    ) {
        if ($radian > 2 || $radian < 0) {
            throw new \InvalidArgumentException("Radian has to be between 2 and 0");
        }
        $this->radian = $radian * pi();

        if ($rotation & self::BY_X_AXIS == 0 && $rotation & self::BY_Y_AXIS == 0 && $rotation & self::BY_Z_AXIS == 0) {
            throw new \InvalidArgumentException("Invalid rotation axis");
        }

        $grid = MatrixCalculatorEngine::IDENTITY_MATRIX;

        if (($rotation & self::BY_X_AXIS) == self::BY_X_AXIS) {
            $grid[1][1] = cos($this->radian);
            $grid[1][2] = -sin($this->radian);
            $grid[2][1] = sin($this->radian);
            $grid[2][2] = cos($this->radian);
        }

        if (($rotation & self::BY_Y_AXIS) == self::BY_Y_AXIS) {
            $grid[0][0] = cos($this->radian);
            $grid[0][2] = sin($this->radian);
            $grid[2][0] = -sin($this->radian);
            $grid[2][2] = cos($this->radian);
        }

        if (($rotation & self::BY_Z_AXIS) == self::BY_Z_AXIS) {
            $grid[0][0] = cos($this->radian);
            $grid[0][1] = -sin($this->radian);
            $grid[1][0] = sin($this->radian);
            $grid[1][1] = cos($this->radian);
        }

        parent::__construct($grid);
    }
}
