<?php

namespace App\Http\Controllers\Api;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'Translation Management API',
    version: '1.0.0',
    description: 'REST API for managing multilingual translation keys, tags, and language content. Supports searching, filtering, creating/updating translations, and exporting the full translation payload.',
    contact: new OA\Contact(email: 'admin@example.com')
)]
#[OA\Server(
    url: L5_SWAGGER_CONST_HOST,
    description: 'Local Development Server'
)]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'Enter the token returned from POST /api/login. Do NOT include the word "Bearer" — it is added automatically.'
)]
#[OA\Tag(name: 'Authentication', description: 'Endpoints for user login and logout')]
#[OA\Tag(name: 'Translations', description: 'Endpoints for managing and exporting translation keys')]
// ---------------------------------------------------------------------------
// Reusable Schemas
// ---------------------------------------------------------------------------
#[OA\Schema(
    schema: 'PaginationLinks',
    type: 'object',
    properties: [
        new OA\Property(property: 'first', type: 'string', example: 'http://localhost:8000/api/translations?page=1'),
        new OA\Property(property: 'last', type: 'string', example: 'http://localhost:8000/api/translations?page=10'),
        new OA\Property(property: 'prev', type: 'string', nullable: true, example: null),
        new OA\Property(property: 'next', type: 'string', nullable: true, example: 'http://localhost:8000/api/translations?page=2'),
    ]
)]
#[OA\Schema(
    schema: 'PaginationMeta',
    type: 'object',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'from', type: 'integer', example: 1),
        new OA\Property(property: 'last_page', type: 'integer', example: 10),
        new OA\Property(property: 'per_page', type: 'integer', example: 50),
        new OA\Property(property: 'to', type: 'integer', example: 50),
        new OA\Property(property: 'total', type: 'integer', example: 500),
    ]
)]
#[OA\Schema(
    schema: 'Tag',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'mobile'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'Language',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'locale', type: 'string', example: 'en'),
        new OA\Property(property: 'name', type: 'string', example: 'EN Language'),
    ]
)]
#[OA\Schema(
    schema: 'Translation',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'translation_key_id', type: 'integer', example: 5),
        new OA\Property(property: 'language_id', type: 'integer', example: 1),
        new OA\Property(property: 'content', type: 'string', example: 'Hello World'),
        new OA\Property(property: 'language', ref: '#/components/schemas/Language'),
    ]
)]
#[OA\Schema(
    schema: 'TranslationKey',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 5),
        new OA\Property(property: 'key', type: 'string', example: 'welcome_message'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'tags', type: 'array', items: new OA\Items(ref: '#/components/schemas/Tag')),
        new OA\Property(property: 'translations', type: 'array', items: new OA\Items(ref: '#/components/schemas/Translation')),
    ]
)]
#[OA\Schema(
    schema: 'ValidationError',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The given data was invalid.'),
        new OA\Property(property: 'errors', type: 'object', example: ['email' => ['The email field is required.']]),
    ]
)]
#[OA\Schema(
    schema: 'UnauthorizedError',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.'),
    ]
)]
class SwaggerInfoController
{
    // This class exists solely to hold global OpenAPI annotations.
    // It has no HTTP routes or methods.
}
