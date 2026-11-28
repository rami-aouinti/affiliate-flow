# Proposed API contracts

Campaign and publisher endpoints are implemented; see [Partners OpenAPI](openapi/partners.yaml). Other endpoints below are planned unless noted. Partner provisioning currently uses the administrative CLI. Publish OpenAPI per service when implemented. Use JSON, UUID identifiers, UTC timestamps, integer minor-unit amounts and ISO currency codes. Use RFC 9457 problem details for errors.

| Method | Path | Purpose |
|---|---|---|
| CLI | app:demo:partners | Provision synthetic advertiser and publisher |
| POST | /api/v1/campaigns | Create campaign |
| POST | /api/v1/campaigns/{id}/deposits | Fund demo budget |
| GET | /api/v1/publishers/me | Resolve authenticated publisher |
| POST | /api/v1/publishers/me/rotate-key | Rotate publisher key |
| GET | /api/v1/campaigns/{id} | Read own campaign |
| POST | /api/v1/campaigns/{id}/status | Change campaign status |
| POST | /api/v1/imports | Submit import job |
| GET | /api/v1/imports/{id} | Job status |
| GET | /api/v1/offers?q=phone | Search offers |
| POST | /api/v1/tracking-links | Create signed link |
| GET | /r/{token} | Record visit and redirect |
| GET | /api/v1/reports/daily | Publisher statistics |
| GET | /health/live | Liveness |
| GET | /health/ready | Readiness |

Mutations accept Idempotency-Key where appropriate; reuse with different payload returns 409. Search uses bounded pagination. Import returns 202. Redirect returns 302 only to an approved destination after durable click capture; define failure behavior explicitly. Publisher credentials remain server-side; validate scopes and tenant ownership on every protected endpoint.
