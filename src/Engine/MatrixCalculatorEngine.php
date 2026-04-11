<?php

declare(strict_types=1);

namespace App\Engine;

use App\Util\Contract\PlainDescriptorAbstract;
use App\Util\Enum\DescriptorTypeEnum;
use App\Util\ValueObject\Matrix;
use App\Util\ValueObject\Point;
use App\Util\ValueObject\Tuple;
use App\Util\ValueObject\Vector;

final class MatrixCalculatorEngine
{
    public const IDENTITY_MATRIX = [
        [1, 0, 0, 0],
        [0, 1, 0, 0],
        [0, 0, 1, 0],
        [0, 0, 0, 1],
    ];

    public function __construct(
        private PlainCalculatorEngine $calc,
    ) {
    }

    public function equal(Matrix $a, Matrix $b): bool
    {
        if (
            count($a->grid) != count($b->grid)
            || count($a->grid[0]) != count($b->grid[0])
        ) {
            return false;
        }

        foreach ($a->grid as $i => $aRow) {
            foreach ($aRow as $j => $aCell) {
                if (!$this->calc->areEqual($aCell, $b->grid[$i][$j])) {
                    return false;
                }
            }
        }

        return true;
    }

    public function multiply(Matrix $a, Matrix $b): Matrix
    {
        $grid = [];
        if (count($a->grid) !== count($b->grid) || count($a->grid[0]) !== count($b->grid[0])) {
            throw new \InvalidArgumentException("You cannot multiply two different matrix'es!");
        }

        $rowsCount = count($a->grid);
        foreach ($a->grid as $i => $aRow) {
            $row = [];
            foreach ($aRow as $j => $aCell) {
                $row[$j] = 0;
                for ($k=0; $k < $rowsCount; $k++) {
                    $row[$j] += $a->grid[$i][$k]* $b->grid[$k][$j];
                }
            }
            $grid[$i] = $row;
        }

        return new Matrix($grid);
    }

    /**
     * Well this seems like something that will backfire? WTF is this even...
     */
    public function multiplyPlainDescriptor(
        Matrix $matrix,
        PlainDescriptorAbstract $descriptor,
    ): PlainDescriptorAbstract {
        if (count($matrix->grid) != 4) {
            throw new \InvalidArgumentException(
                sprintf(
                    "Cannot multiply plain descriptor by %dx%d matrix, it has to be 4x4",
                    count($matrix->grid),
                    count($matrix->grid),
                ),
            );
        }
        $descRow = $descriptor->toArray();
        $row = [
            0,
            0,
            0,
            0,
        ];
        foreach ($matrix->grid as $i => $aRow) {
            for ($k=0; $k < count($descRow); $k++) {
                $row[$i] += $aRow[$k] * $descRow[$k];
            }
        }

        return $this->descriptorFactoryMethod(...$row);
    }

    public function transpose(Matrix $matrix): Matrix
    {
        $transposed = [];
        foreach ($matrix->grid as $j => $row) {
            foreach ($row as $i => $cell) {
                $transposed[$i][$j] = $cell;
            }
        }

        return new Matrix($transposed);
    }

    public function findDeterminant(Matrix $matrix): float
    {
        if (count($matrix->grid) == 1) {
            throw new \Exception('Not implemented', 500);
        }

        if (count($matrix->grid) == 2) {
            [$row1, $row2] = $matrix->grid;

            return ($row1[0] * $row2[1]) - ($row1[1] * $row2[0]);
        }

        $determinant = 0;
        $grid = $matrix->grid;
        for ($i = 0; $i < count($grid); $i++) {
            $determinant += $grid[0][$i] * $this->findCofactor($matrix, 0, $i);
        }

        return $determinant;
    }

    public function findSubmatrix(Matrix $matrix, int $rowToRemove, int $colToRemove): Matrix
    {
        if (count($matrix->grid) <= 1) {
            throw new \InvalidArgumentException("Matrix of size 1 doesn't have submatrix");
        }

        $submatrix = $matrix->grid;
        array_splice($submatrix, $rowToRemove, 1);
        foreach ($submatrix as &$row) {
            array_splice($row, $colToRemove, 1);
        }

        return new Matrix($submatrix);
    }

    public function findMinor(Matrix $matrix, int $rowToRemove, int $colToRemove): float
    {
        return $this->findDeterminant($this->findSubmatrix($matrix, $rowToRemove, $colToRemove));
    }

    public function findCofactor(Matrix $matrix, int $rowToRemove, int $colToRemove): float
    {
        $minor = $this->findMinor($matrix, $rowToRemove, $colToRemove);

        // if row + column is an odd number, then you negate the minor.
        if (($rowToRemove - $colToRemove) % 2 != 0) {
            return -$minor;
        }

        return $minor;
    }

    public function isInvertible(Matrix $matrix): bool
    {
        return 0 != $this->findDeterminant($matrix);
    }

    public function inverse(Matrix $matrix): Matrix
    {
        $determinant = $this->findDeterminant($matrix);
        if (0 == $determinant) {
            throw new \InvalidArgumentException("Cannot inverse matrix with determinant of 0");
        }

        $grid = [];
        foreach ($matrix->grid as $i => $row) {
            foreach ($row as $j => $cell) {
                $grid[$i][$j] = $this->findCofactor($matrix, $i, $j);
            }
        }

        $transposed = $this->transpose(new Matrix($grid));

        return new Matrix(array_map(function (array $row) use ($determinant) {
            return array_map(fn (float $cell) => $cell/$determinant, $row);
        }, $transposed->grid));
    }

    private function descriptorFactoryMethod(float $x, float $y, float $z, float $w): PlainDescriptorAbstract
    {
        return match (DescriptorTypeEnum::tryFrom((int) min($w, DescriptorTypeEnum::Point->value))) {
            DescriptorTypeEnum::Vector => new Vector($x, $y, $z),
            DescriptorTypeEnum::Point => new Point($x, $y, $z),
            default => new Tuple($x, $y, $z, $w),
        };
    }
}
