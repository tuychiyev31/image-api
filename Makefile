.PHONY: up down build setup migrate test logs shell

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build --no-cache

setup:
	docker compose up -d --build
	docker compose exec app composer install --no-interaction --prefer-dist
	docker compose exec app cp .env.example .env
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan migrate --force
	docker compose exec app php artisan storage:link
	@echo ""
	@echo "Setup complete. API: http://localhost:8000/api"

migrate:
	docker compose exec app php artisan migrate

test:
	docker compose exec app php artisan test

logs:
	docker compose logs -f

shell:
	docker compose exec app bash
