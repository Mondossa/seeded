<?php

namespace Tests\Unit;

use App\Domain\Services\SeedingGenerator;
use PHPUnit\Framework\TestCase;

class SeedingGeneratorTest extends TestCase
{
    private SeedingGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new SeedingGenerator();
    }

    public function test_calculates_next_power_of_two_correctly(): void
    {
        $this->assertEquals(2, $this->generator->nextPowerOfTwo(2));
        $this->assertEquals(4, $this->generator->nextPowerOfTwo(3));
        $this->assertEquals(4, $this->generator->nextPowerOfTwo(4));
        $this->assertEquals(8, $this->generator->nextPowerOfTwo(5));
        $this->assertEquals(16, $this->generator->nextPowerOfTwo(13));
        $this->assertEquals(32, $this->generator->nextPowerOfTwo(17));
    }

    public function test_calculates_byes_correctly(): void
    {
        $this->assertEquals(0, $this->generator->calculateByes(4));
        $this->assertEquals(3, $this->generator->calculateByes(5));  // 8 - 5 = 3 byes
        $this->assertEquals(0, $this->generator->calculateByes(8));
        $this->assertEquals(3, $this->generator->calculateByes(13)); // 16 - 13 = 3 byes
        $this->assertEquals(15, $this->generator->calculateByes(17)); // 32 - 17 = 15 byes
    }

    public function test_generates_standard_balanced_order_for_power_of_two(): void
    {
        // Size 2: [1, 2]
        $this->assertEquals([1, 2], $this->generator->generateStandardOrder(2));

        // Size 4: [1, 4, 3, 2]
        $this->assertEquals([1, 4, 3, 2], $this->generator->generateStandardOrder(4));

        // Size 8: [1, 8, 5, 4, 3, 6, 7, 2]
        $this->assertEquals([1, 8, 5, 4, 3, 6, 7, 2], $this->generator->generateStandardOrder(8));

        // Size 16: Check specific seeding properties
        $order16 = $this->generator->generateStandardOrder(16);
        $this->assertCount(16, $order16);

        // Seed 1 & 2 meet only in the final (opposite halves)
        $this->assertEquals(1, $order16[0]);
        $this->assertEquals(2, $order16[15]);

        // Seed 1 & 4 can meet in semi (same half, different quarters)
        // Quarter 1 has Seed 1. Quarter 2 has Seed 4.
        $this->assertContains(1, array_slice($order16, 0, 4));
        $this->assertContains(4, array_slice($order16, 4, 4));
    }

    public function test_throws_exception_if_size_is_not_power_of_two(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->generator->generateStandardOrder(6);
    }

    public function test_throws_exception_if_size_is_less_than_one(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->generator->generateStandardOrder(0);
    }
}
