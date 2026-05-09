# Image API

REST API for image management built with Laravel 11, Docker, and MySQL.

## Tech Stack

- **Laravel 11** + **Sanctum** (token-based auth)
- **MySQL 8** (data storage)
- **Redis** (queue driver)
- **Intervention Image** (compression → WebP)
- **Nginx** + **PHP-FPM 8.3**

## Features

- JWT-free token auth via Laravel Sanctum
- Upload PNG/JPEG only, max 5MB
- **Deduplication**: SHA-256 hash prevents storing identical files twice
- **Compression**: All images converted to WebP at 80% quality (lossless-looking, ~30-70% smaller)
- **Queue-ready**: Worker container handles async processing for high-volume uploads (100k+/day)
- Users can only access their own images

## Quick Start

```bash
git clone <repo-url>
cd image-api
make setup
```

API runs at `http://localhost:8000/api`

## API Endpoints

### Auth

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register` | Register new user |
| POST | `/api/auth/login` | Login, get token |
| POST | `/api/auth/logout` | Revoke token |

### Images (require `Authorization: Bearer <token>`)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/images` | Upload image (multipart `image` field) |
| GET | `/api/images` | List own images (paginated) |
| GET | `/api/images/{id}` | Download/view image |
| DELETE | `/api/images/{id}` | Delete image |

## Usage Examples

```bash
# Register
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Alice","email":"alice@example.com","password":"secret123","password_confirmation":"secret123"}'

# Login
TOKEN=$(curl -s -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"alice@example.com","password":"secret123"}' | jq -r '.token')

# Upload image
curl -X POST http://localhost:8000/api/images \
  -H "Authorization: Bearer $TOKEN" \
  -F "image=@/path/to/photo.jpg"

# List images
curl http://localhost:8000/api/images \
  -H "Authorization: Bearer $TOKEN"

# View image (returns binary)
curl http://localhost:8000/api/images/1 \
  -H "Authorization: Bearer $TOKEN" -o output.webp

# Delete image
curl -X DELETE http://localhost:8000/api/images/1 \
  -H "Authorization: Bearer $TOKEN"
```

## Bonus: High Volume & Deduplication Design

### Deduplication (no duplicate files on disk)
Every upload computes a **SHA-256** hash before storing. If the hash already exists in the DB, a new `images` record is created pointing to the same physical file — zero extra disk usage.

### Compression
Uses `intervention/image` to convert every upload to **WebP** at 80% quality. Typical savings: 30–70% vs JPEG, 50–80% vs PNG with near-identical visual quality.

### 100k+ uploads/day
- Laravel **queue worker** container processes uploads asynchronously
- Redis-backed queue scales horizontally (just add more `queue` containers)
- Database index on `(user_id, created_at)` keeps list queries fast at scale

## Run Tests

```bash
make test
```

## Commands

```bash
make up        # Start containers
make down      # Stop containers
make setup     # First-time setup
make migrate   # Run migrations
make test      # Run PHPUnit tests
make logs      # Tail logs
make shell     # Enter app container
```
