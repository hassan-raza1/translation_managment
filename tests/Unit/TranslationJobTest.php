<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Jobs\AppendTranslationToCacheJob;
use App\Models\TranslationKey;
use App\Models\Language;
use Illuminate\Support\Facades\Redis;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TranslationJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_formats_cache_correctly()
    {
        // 1. Clear Redis before test
        Redis::del('translations_export');
        
        // 2. Create a mock translation
        $key = TranslationKey::factory()->create(['key' => 'auth.login']);
        $key->tags()->create(['name' => 'web']);
        $key->translations()->create([
            'content' => 'Hello',
            'language_id' => Language::create(['locale' => 'en', 'name' => 'English'])->id
        ]);

        // 3. Run the job
        $job = new AppendTranslationToCacheJob($key);
        $job->handle();

        // 4. Verify using Redis HGETALL
        $raw = Redis::hgetall('translations_export');
        
        // The data is stored as JSON strings in the hash
        $this->assertArrayHasKey('auth.login', $raw, "Key 'auth.login' not found in Redis Hash");
        
        $cached = json_decode($raw['auth.login'], true);
        
        $this->assertEquals('Hello', $cached['translations']['en']);
        $this->assertEquals(['web'], $cached['tags']);
    }
}