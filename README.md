Here is the complete, detailed `README.md` file. It includes the full setup guide, architectural highlights, detailed API payloads and responses, the Swagger link, and the specific Postman warning for the export endpoint.

You can copy this entire block and paste it directly into your `README.md` file.

```markdown
# Translation Management API

A high-performance, scalable REST API built with **Laravel** for managing multilingual translation keys, tags, and language content. Designed to handle large-scale datasets (100,000+ records) utilizing Redis Hashes, background queue processing, and chunked database ingestion.

---

## 🚀 Architecture & Performance Optimizations

To ensure the system remains highly available and performant under heavy load, the following architectural decisions were implemented:

1. **Redis Hashes ($O(1)$ Complexity):** Instead of storing 100k+ records as a single JSON blob in memory, the cache layer utilizes Redis Hashes (`HSET`/`HGETALL`). This allows individual translations to be updated in constant time without loading the entire dataset into RAM.
2. **Asynchronous Processing:** Cache invalidation and payload structuring are offloaded to background Redis queue workers, keeping the main HTTP thread non-blocking and fast.
3. **Optimized Resource Limits:** The queue workers are tuned with explicit memory thresholds (`--memory=1024`) to handle massive data chunking without crashing.
4. **Environment Parity:** The entire infrastructure (PHP, MySQL, Redis) is containerized via Docker/Laravel Sail to prevent configuration conflicts.

---

## ⚙️ Setup & Installation Instructions

### Prerequisites
* [Docker Desktop](https://www.docker.com/products/docker-desktop/) installed and running.
* Port `8080` available on your local machine (mapped to prevent default port 80 collisions).

### 1. Initialize the Environment
Clone the repository and set up your environment variables:
```bash
git clone <your-repository-url>
cd translation-management
cp .env.example .env

```

*Ensure your `.env` has the following critical settings:*

```env
APP_PORT=8080
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=translation_managment
DB_USERNAME=sail
DB_PASSWORD=password
CACHE_STORE=redis
QUEUE_CONNECTION=redis

```

### 2. Build and Start the Containers

Install Composer dependencies and spin up the Docker network:

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php82-composer:latest \
    composer install --ignore-platform-reqs

./vendor/bin/sail up -d

```

### 3. Generate Key & Migrate Database

```bash
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate

```

### 4. Populate the Database (100k Records)

Run the custom seeder command to generate test data and dispatch the caching jobs:

```bash
./vendor/bin/sail artisan translations:populate 100000

```

### 5. Start the Queue Worker

*Crucial: You must run this command so the background jobs can process the 100k records into Redis.*

```bash
./vendor/bin/sail artisan queue:work --memory=1024 --timeout=300

```

---

## 📖 Swagger API Documentation

Interactive API documentation is available via Swagger UI. Once the Docker containers are running, visit:
👉 **[http://localhost:8080/api/documentation](http://localhost:8080/api/documentation)**

---

## 🔌 Detailed API Endpoints

### 1. Authentication (Login)

Authenticate a user to receive a Sanctum Bearer token.

* **Endpoint:** `POST /api/login`
* **Headers:** `Accept: application/json`
* **Payload:**
```json
{
    "email": "admin@example.com",
    "password": "password"
}

```


* **Response (200 OK):**
```json
{
    "message": "Login successful",
    "access_token": "1|abc123xyz...",
    "token_type": "Bearer",
    "user": {
        "id": 1,
        "name": "Admin",
        "email": "admin@example.com"
    }
}

```



### 2. Search & List Translations

Fetch a paginated list of translation keys. Supports filtering by tag, key prefix, or full-text content.

* **Endpoint:** `GET /api/translations`
* **Headers:** `Accept: application/json`, `Authorization: Bearer <your_token>`
* **Query Parameters (Optional):**
* `?tag=mobile` (Exact match)
* `?key=welcome` (Prefix match)
* `?content=Hello` (Full-text search)
* `?page=1`


* **Response (200 OK):**
```json
{
    "data": [
        {
            "id": 5,
            "key": "welcome_message",
            "tags": [{"id": 1, "name": "mobile"}],
            "translations": [
                {"language": {"locale": "en"}, "content": "Hello World"}
            ]
        }
    ],
    "links": {...},
    "meta": {"current_page": 1, "per_page": 50, "total": 100000}
}

```



### 3. Create or Update Translation

Upserts a translation key, attaches tags, and maps language content. Dispatches a background job to update the Redis cache.

* **Endpoint:** `POST /api/translations`
* **Headers:** `Accept: application/json`, `Authorization: Bearer <your_token>`
* **Payload:**
```json
{
    "key": "dashboard.title",
    "tags": ["web", "admin"],
    "translations": {
        "en": "Dashboard Overview",
        "fr": "Aperçu du tableau de bord",
        "es": "Resumen del panel"
    }
}

```


* **Response (201 Created):**
```json
{
    "message": "Translation structured successfully.",
    "data": {
        "id": 100001,
        "key": "dashboard.title",
        "tags": [...],
        "translations": [...]
    }
}

```



### 4. Export Translations (High Performance)

Retrieves the fully structured, localized JSON object of all translations directly from the Redis Hash.

> ⚠️ **IMPORTANT: DO NOT TEST THIS IN A WEB BROWSER**
> Because this endpoint returns 100,000+ records at once, standard web browsers (Chrome/Safari) will likely freeze or crash due to memory limitations when attempting to render the raw JSON tree.
> **For accurate results and performance testing, please use [Postman](https://www.postman.com/), Insomnia, or a terminal `curl` command.**

* **Endpoint:** `GET /api/translations/export`
* **Headers:** `Accept: application/json`
* **Response (200 OK):**
```json
{
    "welcome_message": {
        "key": "welcome_message",
        "tags": ["mobile", "onboarding"],
        "translations": {
            "en": "Hello World",
            "fr": "Bonjour le monde"
        }
    },
    "logout_button": {
        "key": "logout_button",
        "tags": ["mobile"],
        "translations": {
            "en": "Logout",
            "fr": "Déconnexion"
        }
    }
    // ... 99,998 more records
}

```



---

## 🧪 Automated Testing

The application includes a comprehensive test suite covering Unit logic, Feature integration, and Performance benchmarking.

To run the full test suite:

```bash
./vendor/bin/sail artisan test

```

### Test Coverage Includes:

* **Unit Tests (`TranslationJobTest.php`):** Validates that the background jobs correctly transform Eloquent models into the precise array structure required by the Redis Hash.
* **Feature Tests (`TranslationExportTest.php`):** Validates API request/response lifecycles, authentication guards, and correct JSON structures.
* **Performance Tests (`ExportPerformanceTest.php`):** Benchmarks the `/api/translations/export` endpoint to ensure the response time remains under the acceptable 500ms threshold, proving the effectiveness of the Redis layer.

```

```