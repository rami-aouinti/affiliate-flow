# Local development (AF-001)

Requires Docker Compose v2 with --wait support. No host PHP installation needed.

```bash
docker compose up -d --build --wait --wait-timeout 240
docker compose ps
curl -fsS http://localhost:8080/health/live
curl -fsS http://localhost:8080/health/ready
docker compose exec -T api composer quality
docker compose exec -T api php bin/console debug:router
```

The liveness endpoint checks the PHP process; readiness checks PostgreSQL via SELECT 1 and RabbitMQ via authenticated AMQP connection. It returns 503 when either fails. Functional tests need both containers. PostgreSQL and RabbitMQ are not exposed to the host. The PHP built-in server is for local development only.

Set HTTP_PORT in a local .env file if 8080 is occupied. Development credentials are not production secrets. Use URL-safe credentials for Compose DSNs. Stop using docker compose down; avoid -v unless intentionally deleting local data.

Source changes require docker compose up -d --build. Composer dependencies are currently resolved on image build; generate and commit composer.lock before relying on reproducible builds. No business feature or production high-availability deployment is implemented yet.
