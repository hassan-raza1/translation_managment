<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TranslationPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_json_export_endpoint_performance_under_heavy_load(): void
    {
        $this->artisan('translations:populate 100000');

        $startTime = microtime(true);

        $response = $this->getJson('/api/translations/export');

        $endTime = microtime(true);
        $durationMs = ($endTime - $startTime) * 1000;

        $response->assertStatus(200);

        // Fails the test if it takes longer than 500ms
        $this->assertLessThan(500, $durationMs, "Export performance degraded! Took: {$durationMs}ms");
    }
}
