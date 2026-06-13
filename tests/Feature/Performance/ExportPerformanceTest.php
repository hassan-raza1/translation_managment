<?php

namespace Tests\Feature\Performance;

use Tests\TestCase;
use Illuminate\Support\Benchmark;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ExportPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_speed_is_within_acceptable_limits()
    {
        // Populate 1000 items (simulating a "warm" cache state)
        $this->artisan('translations:populate 1000');

        // Measure execution time
        $time = Benchmark::measure(fn () => $this->getJson('/api/translations/export'));

        // Assert that the request finishes in under 500ms
        $this->assertLessThan(500, $time, "Export endpoint is too slow: {$time}ms");
    }
}