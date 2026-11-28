# Proposed API contracts

All endpoints are planned, not live. Publish OpenAPI per service when implemented. Use JSON, UUID identifiers, UTC timestamps, integer minor-unit amounts and ISO currency codes. Use RFC 9457 problem details for errors.

| Method | Path | Purpose |
|---|---|---|
| POST | /api/v1/merchants | Create advertiser |
| POST | /api/v1/campaigns | Create campaign |
| POST | /api/v1/campaigns/{id}/deposits | Fund demo budget |
| POST | /api/v1/publishers | Register publisher |
| POST | /api/v1/imports | Submit import job |
| GET | /api/v1/imports/{id} | Job status |
| GET | /api/v1/offers?q=phone | Search offers |
| POST | /api/v1/tracking-links | Create signed link |
| GET | /r/{token} | Record visit and redirect |
| GET | /api/v1/reports/daily | Publisher statistics |
| GET | /health/live | Liveness |
| GET | /health/ready | Readiness |

Mutations accept Idempotency-Key where appropriate; reuse with different payload returns 409. Search uses bounded pagination. Import returns 202. Redirect returns 302 only to an approved destination after durable click capture; define failure behavior explicitly. Publisher credentials remain server-side; validate scopes and tenant ownership on every protected endpoint.
