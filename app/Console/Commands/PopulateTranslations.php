<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('translations:populate {count=100000}')]
#[Description('Optimized bulk seeding for translation records.')]
class PopulateTranslations extends Command
{

    public function handle(): int
    {
        $count = (int) $this->argument('count');
        $this->info("Initializing database allocation for {$count} translation keys...");

        $locales = ['en'];
        $langIds = [];
        foreach ($locales as $locale) {
            $lang = \App\Models\Language::firstOrCreate(
                ['locale' => $locale],
                ['name' => strtoupper($locale) . ' Lang']
            );
            $langIds[$locale] = $lang->id;
        }

        $tagNames = ['mobile', 'web'];
        $tagIds = [];
        foreach ($tagNames as $name) {
            $tag = \App\Models\Tag::firstOrCreate(['name' => $name]);
            $tagIds[] = $tag->id;
        }

        $chunkSize = 100;
        \Illuminate\Support\Facades\DB::disableQueryLog();

        for ($i = 0; $i < $count; $i += $chunkSize) {
            $actualChunkSize = min($chunkSize, $count - $i);

            // We need to capture the inserted IDs outside the transaction so we can pass them to the job
            $chunkInsertedIds = [];

            \Illuminate\Support\Facades\DB::transaction(function () use ($actualChunkSize, $langIds, $tagIds, $i, &$chunkInsertedIds) {
                $keysData = [];
                $keyStrings = [];
                $translationsData = [];
                $pivotData = [];
                $timestamp = now()->toDateTimeString();

                for ($j = 0; $j < $actualChunkSize; $j++) {
                    $currentIdx = $i + $j;
                    $keyString = "test.key.{$currentIdx}." . Str::random(6);;

                    $keyStrings[] = $keyString;
                    $keysData[] = [
                        'key' => $keyString,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp
                    ];
                }

                \Illuminate\Support\Facades\DB::table('translation_keys')->insert($keysData);

                $insertedKeys = \Illuminate\Support\Facades\DB::table('translation_keys')
                    ->whereIn('key', $keyStrings)
                    ->pluck('id');

                // Store the IDs for the Job dispatch
                $chunkInsertedIds = $insertedKeys->toArray();

                foreach ($insertedKeys as $realKeyId) {
                    $assignedTags = (array) array_rand(array_flip($tagIds), rand(1, 2));
                    foreach ($assignedTags as $tagId) {
                        $pivotData[] = [
                            'translation_key_id' => $realKeyId,
                            'tag_id' => $tagId
                        ];
                    }

                    foreach ($langIds as $locale => $langId) {
                        $translationsData[] = [
                            'translation_key_id' => $realKeyId,
                            'language_id' => $langId,
                            'content' => "Localized content phrase sample for {$locale}.",
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp
                        ];
                    }
                }

                \Illuminate\Support\Facades\DB::table('translations')->insert($translationsData);
                \Illuminate\Support\Facades\DB::table('tag_translation_key')->insert($pivotData);
            });

            // ---------------------------------------------------------
            // DISPATCH THE CHUNK CACHE JOB
            // ---------------------------------------------------------
            \App\Jobs\AppendTranslationChunkToCacheJob::dispatch($chunkInsertedIds);
            // ---------------------------------------------------------

            $this->output->write('.');
        }

        $this->newLine();
        $this->info("Successfully seeded database and dispatched " . ceil($count / $chunkSize) . " cache update jobs to the queue.");

        return self::SUCCESS;
    }
}
