<?php

namespace App\Jobs;

use App\Models\TranslationKey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

class AppendTranslationToCacheJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const REDIS_HASH_KEY = 'translations_export';

    public function __construct(
        public TranslationKey $translationKey
    ) {}

    public function handle(): void
    {
        // Map the localized translations
        $translationsData = [];
        foreach ($this->translationKey->translations as $translation) {
            $translationsData[$translation->language->locale] = $translation->content;
        }

        $payload = [
            'key' => $this->translationKey->key,
            'tags' => $this->translationKey->tags->pluck('name')->toArray(),
            'translations' => $translationsData
        ];

        // Store in Redis Hash (O(1) complexity)
        Redis::hset(self::REDIS_HASH_KEY, $this->translationKey->key, json_encode($payload));
    }
}