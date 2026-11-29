# Proposed API and event contracts

These are target contracts, not claims about existing routes. Preserve current APIs; publish OpenAPI/AsyncAPI and migration plan before implementation.

## HTTP conventions
Version /api/v1; JSON; OAuth2/OIDC bearer token for protected routes; scopes plus resource ownership. Public redirects use signed links. Return RFC 9457-style problem details without secrets. 401 unauthenticated, 403 forbidden, 404 missing/not visible, 409 conflict, 422 invalid business input, 429 quota, 503 temporary unavailability. Cursor pagination for large lists; idempotency key scoped to actor and operation for financial/creation commands; conflicting payload reuse returns 409. Correlation IDs propagated.

| Method and proposed path | Scope / behavior |
|---|---|
| POST /api/v1/advertisers | advertiser:write / onboarding |
| POST /api/v1/campaigns | campaign:write |
| POST /api/v1/campaigns/{id}/fund | campaign:fund, synthetic |
| PUT /api/v1/campaigns/{id}/policy | campaign:write, version check |
| POST /api/v1/feeds | feed:write |
| POST /api/v1/feeds/{id}/imports | feed:write, 202 job ID |
| GET /api/v1/imports/{id} | feed:read |
| GET /api/v1/products | catalog:read |
| GET /api/v1/products/{id}/offers | catalog:read |
| GET /api/v1/offers/{id}/prices | catalog:read |
| GET /api/v1/search | catalog:read/public policy |
| POST /api/v1/publisher-sites | publisher:write |
| POST /api/v1/tracking-links | links:write |
| GET /r/{token} | public signed redirect, 302 |
| POST /api/v1/conversions | signed merchant postback |
| GET /api/v1/reports | reports:read, tenant filter |
| GET /api/v1/invoices | billing:read |
| POST /api/v1/payouts | payout:write, sandbox |
| POST /api/v1/webhooks | webhooks:write |
| GET /api/v1/recommendations | catalog:read/public policy |

## Example link request
```json
{"offerId":"offer-demo-1","siteId":"site-demo-1"}
```
Response: 201 with linkId, signed URL and expiry. Reject inactive offer/site, unsupported destination or foreign tenant. Never accept arbitrary redirect URL supplied by visitor.

## Event envelope
```json
{"eventId":"uuid","type":"affiliate.click.recorded","schemaVersion":1,"aggregateId":"click-demo-1","aggregateVersion":1,"occurredAt":"2026-01-01T00:00:00Z","correlationId":"uuid","causationId":"uuid","tenantId":"merchant-demo","data":{"clickId":"click-demo-1","offerId":"offer-demo-1","publisherId":"publisher-demo","policyVersion":1}}
```
Events carry stable IDs, no secrets or unnecessary personal data. Context-local sequence/version; no global ordering assumption. Version additive changes; incompatible schemas use explicit new version and compatibility tests.

| Event | Producer -> consumers |
|---|---|
| FeedImportCompleted/Failed | Import -> portal/notification |
| OfferUpdated/Expired | Catalog -> search/cache/recommendation |
| PriceChanged | Pricing -> history/notification |
| CampaignPolicyChanged/BudgetLow | Campaign/revenue -> cache/notification |
| ClickRecorded | Tracking -> fraud/reporting |
| ClickValidated/Rejected | Fraud -> revenue/reporting |
| ConversionAttributed/Rejected | Conversion -> revenue/reporting |
| SettlementRecorded/Rejected/Reversed | Revenue -> reporting/billing |
| InvoiceIssued | Billing -> portal/notification |
| PayoutStatusChanged | Payment -> reporting/notification |
| AuditRecorded | Administration -> audit projection |

Outbox committed with business data; publisher confirms then marks sent; crash after publish causes duplicate delivery. Inbox unique consumer/event ID committed with side effects. Ack after commit. Replay projections from checkpoint without invoking external side effects. DLQ contains sanitized diagnostic metadata; authorized replay records actor and reason.
