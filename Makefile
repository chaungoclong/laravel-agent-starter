.DEFAULT_GOAL := help
.PHONY: help setup up down logs api artisan composer analyse lint format test check
help:
	@printf '%s\n' 'make setup | up | down | logs | api | analyse | lint | test | check' 'make artisan ARGS="route:list" | make composer ARGS="install"'
setup:
	./scripts/setup.sh
up:
	docker compose up -d --wait
down:
	docker compose down
logs:
	docker compose logs -f api
api:
	docker compose exec api sh
artisan:
	docker compose exec api php artisan $(ARGS)
composer:
	docker compose exec api composer $(ARGS)
analyse:
	docker compose exec -T api vendor/bin/phpstan analyse
lint:
	docker compose exec -T api vendor/bin/pint --test
format:
	docker compose exec -T api vendor/bin/pint
test:
	docker compose exec -T api php artisan test
check: analyse lint test
