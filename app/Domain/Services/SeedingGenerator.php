<?php

namespace App\Domain\Services;

final class SeedingGenerator
{
    /**
     * Generates a balanced seed order array of size N (must be a power of 2).
     *
     * Uses the bit-reversal balanced seeding algorithm.
     * For N = 8, returns: [1, 8, 5, 4, 3, 6, 7, 2]
     * For N = 16, returns: [1, 16, 9, 8, 5, 12, 13, 4, 3, 14, 11, 6, 7, 10, 15, 2]
     */
    public function generateStandardOrder(int $size): array
    {
        if ($size < 1 || ($size & ($size - 1)) !== 0) {
            throw new \InvalidArgumentException("Size must be a positive power of 2.");
        }

        $order = [1];
        while (count($order) < $size) {
            $nextOrder = [];
            $currentSize = count($order);
            $targetSum = ($currentSize * 2) + 1;
            
            foreach ($order as $index => $seed) {
                $opponent = $targetSum - $seed;
                // Alternate order based on even/odd index to balance halves recursively
                if ($index % 2 === 0) {
                    $nextOrder[] = $seed;
                    $nextOrder[] = $opponent;
                } else {
                    $nextOrder[] = $opponent;
                    $nextOrder[] = $seed;
                }
            }
            $order = $nextOrder;
        }

        return $order;
    }

    /**
     * Calculates the next power of two greater than or equal to $count.
     */
    public function nextPowerOfTwo(int $count): int
    {
        if ($count <= 2) {
            return 2;
        }

        $power = 1;
        while ($power < $count) {
            $power <<= 1;
        }

        return $power;
    }

    /**
     * Calculates the number of Byes required for a given participant count.
     */
    public function calculateByes(int $participantCount): int
    {
        $bracketSize = $this->nextPowerOfTwo($participantCount);
        return $bracketSize - $participantCount;
    }
}
