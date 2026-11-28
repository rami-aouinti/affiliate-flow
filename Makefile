.PHONY: up down logs test quality
up:
	docker compose up -d --build --wait
down:
	docker compose down
logs:
	docker compose logs -f
test:
	docker compose exec -T api composer test
quality:
	docker compose exec -T api composer quality
