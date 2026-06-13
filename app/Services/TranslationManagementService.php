<?php

namespace App\Services;

use App\Models\TranslationKey;
use App\Models\Translation;
use App\Models\Language;
use App\Models\Tag;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;

class TranslationManagementService
{
    private const REDIS_HASH_KEY = 'translations_export';

    public function search(array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return TranslationKey::query()
            ->with(['tags', 'translations.language'])
            ->when(!empty($filters['tag']), function (Builder $query) use ($filters) {
                $query->whereHas('tags', function ($q) use ($filters) {
                    $q->where('name', $filters['tag']);
                });
            })
            ->when(!empty($filters['key']), function (Builder $query) use ($filters) {
                $query->where('key', 'like', $filters['key'] . '%');
            })
            ->when(!empty($filters['content']), function (Builder $query) use ($filters) {
                $query->whereHas('translations', function ($q) use ($filters) {
                    $q->whereFullText('content', $filters['content']);
                });
            })
            ->paginate(50);
    }

    public function upsertTranslation(array $data): TranslationKey
    {
        $translationKey = DB::transaction(function () use ($data) {
            $key = TranslationKey::firstOrCreate(['key' => $data['key']]);

            if (isset($data['tags'])) {
                $tagIds = collect($data['tags'])->map(fn($name) => Tag::firstOrCreate(['name' => $name])->id);
                $key->tags()->sync($tagIds);
            }

            foreach ($data['translations'] as $locale => $content) {
                $language = Language::firstOrCreate(
                    ['locale' => $locale],
                    ['name' => strtoupper($locale) . ' Language']
                );

                Translation::updateOrCreate(
                    ['translation_key_id' => $key->id, 'language_id' => $language->id],
                    ['content' => $content]
                );
            }

            return $key->load(['tags', 'translations.language']);
        });

        \App\Jobs\AppendTranslationToCacheJob::dispatch($translationKey);

        return $translationKey;
    }

    public function getExportData(): array
    {
        // 1. Fetch all items from the Hash (O(N) operation but memory efficient)
        $raw = Redis::hgetall(self::REDIS_HASH_KEY);
        
        // 2. Decode the JSON strings into arrays
        return array_map(fn($item) => json_decode($item, true), $raw);
    }

    public function clearExportCache(): void
    {
        Redis::del(self::REDIS_HASH_KEY);
    }
}