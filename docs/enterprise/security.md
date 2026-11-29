# Security and privacy (AF-010, AF-014, AF-028)

## Identity and authorization
Keycloak OIDC for users (authorization code + PKCE), client credentials for workloads. Validate JWT signature, issuer, audience, expiry and allowed algorithms; rotate JWKS with bounded cache. Apply scopes and tenant/object ownership in API, not only gateway. Admin actions use least privilege and audit. API keys are hashed at rest, shown once, scoped and revocable.

## Threat model and mitigations
| Threat | Control |
|---|---|
| Cross-tenant IDOR | Ownership filters and negative integration tests |
| Open redirect | Approved HTTPS merchant targets; signed link with version, expiry and key ID |
| Token tampering/replay | HMAC constant-time verification; key rotation; unique click/settlement IDs |
| SSRF in feeds/webhooks | Approved host/port, deny private/link-local/metadata addresses, revalidate redirects and DNS, bounded egress |
| XML/zip bombs | Disable external entities, limits on bytes/decompression/time |
| XSS/injection | Escape widgets, parameterized DB queries, CSP, input schema |
| Duplicate billing | Unique business keys, inbox/outbox, atomic journal |
| Credential leaks | Secret manager references, redacted logs, no credentials in repository |
| Denial of service | Quotas, request limits, timeouts, worker concurrency, bounded retries |

Fraud rules detect synthetic bot patterns, impossible rates, repetitive events and known abuse signals. Version rules, capture reason codes, allow authorized manual review. Fraud rejection does not delete original click. Treat IP/device signals as potentially personal; minimize and restrict access; use synthetic signals for tests. Do not claim fingerprinting is anonymous.

## Privacy
Document purpose, lawful basis and consent requirements before real deployment. Minimize tracking, avoid third-party identifiers by default, define configurable retention and deletion workflows; separate legally required accounting retention from analytics. Redact personal data from logs and event envelopes. No real tracking or money in demo. Obtain legal review before production.

## Verification
Tests for expired/forged tokens, wrong issuer/audience, revoked key, cross-tenant access, malformed feed, unsafe redirect, duplicate financial events, rate limit and secret redaction. Dependency audit, static analysis, container scan and optional OWASP ZAP against local synthetic environment.
