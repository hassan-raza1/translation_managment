<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TranslationManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use OpenApi\Attributes as OA;

class TranslationController extends Controller
{
    public function __construct(
        protected TranslationManagementService $translationService
    )
    {
    }

    #[OA\Get(
        path: '/api/translations',
        summary: 'List & Search Translations',
        description: 'Returns a paginated list of translation keys with their associated tags and language translations. Supports filtering by tag name, key prefix, or translation content (full-text search).',
        security: [['sanctum' => []]],
        tags: ['Translations'],
        parameters: [
            new OA\Parameter(name: 'tag', in: 'query', required: false, description: 'Filter by tag name (exact match)', schema: new OA\Schema(type: 'string', example: 'mobile')),
            new OA\Parameter(name: 'key', in: 'query', required: false, description: 'Filter by translation key prefix (LIKE search)', schema: new OA\Schema(type: 'string', example: 'welcome')),
            new OA\Parameter(name: 'content', in: 'query', required: false, description: 'Full-text search across all translation content values', schema: new OA\Schema(type: 'string', example: 'Hello')),
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Page number (50 items per page)', schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated list of translation keys',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: '#/components/schemas/TranslationKey')
                        ),
                        new OA\Property(property: 'links', ref: '#/components/schemas/PaginationLinks'),
                        new OA\Property(property: 'meta', ref: '#/components/schemas/PaginationMeta'),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated — Bearer token missing or invalid',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError')
            ),
        ]
    )]
   public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['tag', 'key', 'content']);
        $results = $this->translationService->search($filters);
        return response()->json($results);
    }
    #[OA\Post(
        path: '/api/translations',
        summary: 'Create or Update a Translation Key',
        description: 'Creates a new translation key or updates an existing one. If the key already exists, the provided translations and tags are merged/synced. Language locales are auto-created if they do not already exist. The export cache is updated asynchronously via a background job.',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            description: 'Translation key payload',
            content: new OA\JsonContent(
                required: ['key', 'translations'],
                properties: [
                    new OA\Property(
                        property: 'key',
                        type: 'string',
                        maxLength: 255,
                        example: 'welcome_message',
                        description: 'Unique identifier for this translation key (snake_case recommended)'
                    ),
                    new OA\Property(
                        property: 'tags',
                        type: 'array',
                        nullable: true,
                        description: 'Optional list of tag names to associate with this key',
                        items: new OA\Items(type: 'string', maxLength: 50, example: 'mobile')
                    ),
                    new OA\Property(
                        property: 'translations',
                        type: 'object',
                        description: 'Key-value map of locale codes to translated strings',
                        example: ['en' => 'Hello World', 'fr' => 'Bonjour le monde', 'ar' => 'مرحبا بالعالم']
                    ),
                ]
            )
        ),
        tags: ['Translations'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Translation key created or updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Translation structured successfully.'),
                        new OA\Property(property: 'data', ref: '#/components/schemas/TranslationKey'),
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error — required fields missing or invalid format',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated — Bearer token missing or invalid',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthorizedError')
            ),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
            'translations' => 'required|array',
            'translations.*' => 'required|string'
        ]);

        $translationKey = $this->translationService->upsertTranslation($validated);

        return response()->json([
            'message' => 'Translation structured successfully.',
            'data' => $translationKey
        ], 201);
    }
    #[OA\Get(
        path: '/api/translations/export',
        summary: 'Export All Translations',
        description: 'Returns the full export payload of all translation keys as a raw JSON object. This is the public-facing endpoint used by client applications to fetch the complete translations bundle. The response is served from the cache layer for maximum performance.',
        tags: ['Translations'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Full translation export payload (served from cache)',
                content: new OA\MediaType(
                    mediaType: 'application/json',
                    schema: new OA\Schema(
                        type: 'object',
                        description: 'Object where each key is a translation key name',
                        example: [
                            'welcome_message' => [
                                'key' => 'welcome_message',
                                'tags' => ['mobile', 'onboarding'],
                                'translations' => ['en' => 'Hello World', 'fr' => 'Bonjour le monde'],
                            ],
                            'logout_button' => [
                                'key' => 'logout_button',
                                'tags' => ['mobile'],
                                'translations' => ['en' => 'Logout', 'fr' => 'Déconnexion'],
                            ],
                        ]
                    )
                )
            ),
        ]
    )]
   public function export()
    {
        // Call the service method which now handles the Redis Hash retrieval and decoding
        $exportData = $this->translationService->getExportData();
        
        return response()->json($exportData);
    }
}
