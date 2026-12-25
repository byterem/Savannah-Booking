SHELL := /bin/bash
COMPOSE := docker compose

export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

.PHONY: setup up down logs shell artisan test pint assets watch migrate backup restore reset

## First-time setup. Keeps an existing .env and APP_KEY.
setup:
	@test -f .env || cp .env.docker.example .env
	$(COMPOSE) build
	$(COMPOSE) run --rm --no-deps app composer install --no-interaction --prefer-dist
	@key=$$(awk -F= '/^APP_KEY=/{sub(/^[^=]*=/,""); gsub(/[ \t"\047]/,""); print; exit}' .env); \
	if [ -z "$$key" ]; then \
		$(COMPOSE) run --rm --no-deps app php artisan key:generate --force; \
	else \
		echo "APP_KEY already set, keeping it."; \
	fi
	$(COMPOSE) run --rm node
	$(COMPOSE) up -d --wait db
	$(COMPOSE) run --rm app php artisan migrate --force
	$(COMPOSE) run --rm app php artisan db:seed --force
	$(COMPOSE) run --rm app php artisan db:seed --class=StaffUserSeeder --force
	$(COMPOSE) up -d

up:
	$(COMPOSE) up -d

down:
	$(COMPOSE) down

logs:
	$(COMPOSE) logs -f --tail=100

shell:
	$(COMPOSE) exec app bash

artisan:
	$(COMPOSE) exec app php artisan $(cmd)

## Runs the tests against savannah_grill_test only. The dev database is not touched.
test:
	@key=$$(awk -F= '/^APP_KEY=/{sub(/^[^=]*=/,""); print; exit}' .env); \
	db_user=$$(awk -F= '/^DB_USERNAME=/{sub(/^[^=]*=/,""); print; exit}' .env); \
	db_pass=$$(awk -F= '/^DB_PASSWORD=/{sub(/^[^=]*=/,""); print; exit}' .env); \
	$(COMPOSE) run --rm \
		-v "$(CURDIR)/docker/env.testing:/var/www/html/.env.testing:ro" \
		-e APP_ENV=testing \
		-e APP_KEY="$$key" \
		-e APP_TIMEZONE=Africa/Nairobi \
		-e DB_CONNECTION=pgsql \
		-e DB_HOST=db \
		-e DB_PORT=5432 \
		-e DB_DATABASE=savannah_grill_test \
		-e DB_USERNAME="$$db_user" \
		-e DB_PASSWORD="$$db_pass" \
		-e SMS_MODE=log \
		-e WHATSAPP_MODE=log \
		-e OWNER_EMAIL= \
		-e OWNER_PASSWORD= \
		-e RECEPTION_EMAIL= \
		-e RECEPTION_PASSWORD= \
		app sh -c 'test "$$DB_DATABASE" = "savannah_grill_test" && php artisan test'

pint:
	$(COMPOSE) run --rm --no-deps app ./vendor/bin/pint --test

assets:
	$(COMPOSE) run --rm node

watch:
	$(COMPOSE) run --rm node sh -c '[ -d node_modules ] || npm ci; npm run dev'

migrate:
	$(COMPOSE) run --rm app php artisan migrate --force

backup:
	@mkdir -p backups
	$(COMPOSE) exec -T db sh -c 'pg_dump -U "$$POSTGRES_USER" -d "$$POSTGRES_DB" --clean --if-exists' \
		> backups/savannah_grill-$$(date +%Y%m%d-%H%M%S).sql
	@ls -1t backups/*.sql | head -n 1

restore:
	@test -n "$(file)" || (echo 'Usage: make restore file=backups/your-backup.sql'; exit 1)
	@test -f "$(file)" || (echo 'File not found: $(file)'; exit 1)
	$(COMPOSE) exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"' < "$(file)"
	@echo "Restored $(file)"

reset:
	@read -r -p "This deletes the database volume and all data. Type yes to continue: " answer; \
	if [ "$$answer" = "yes" ]; then \
		$(COMPOSE) down -v; \
		echo "Database volume deleted."; \
	else \
		echo "Cancelled."; \
	fi
