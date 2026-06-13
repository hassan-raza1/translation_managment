<?php

namespace App\Jobs;

use App\Models\TranslationKey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Redis;

class AppendTranslationChunkToCacheJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const REDIS_HASH_KEY = 'translations_export';

    public function __construct(
        public array $translationKeyIds
    ) {}

    public function handle(): void
    {
        $keys = TranslationKey::with(['tags', 'translations.language'])
            ->whereIn('id', $this->translationKeyIds)
            ->get();

        // Use a pipeline for high-performance bulk insertion into the Hash
        Redis::pipeline(function ($pipe) use ($keys) {
            foreach ($keys as $keyItem) {
                $translationsData = [];
                foreach ($keyItem->translations as $translation) {
                    $translationsData[$translation->language->locale] = $translation->content;
                }

                $payload = [
                    'key' => $keyItem->key,
                    'tags' => $keyItem->tags->pluck('name')->toArray(),
                    'translations' => $translationsData
                ];

                $pipe->hset(self::REDIS_HASH_KEY, $keyItem->key, json_encode($payload));
            }
        });
    }
}