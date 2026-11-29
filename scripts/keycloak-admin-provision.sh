#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
kc(){ docker compose -f compose.yaml -f compose.rr.yaml exec -T keycloak /opt/keycloak/bin/kcadm.sh "$@"; }
docker compose -f compose.yaml -f compose.rr.yaml exec -T keycloak bash -ec '/opt/keycloak/bin/kcadm.sh config credentials --server http://localhost:8080 --realm master --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD"'
realm=affiliate-flow
if ! kc get roles/platform-admin -r "$realm" >/dev/null 2>&1; then kc create roles -r "$realm" -s name=platform-admin; fi
scope=$(kc get client-scopes -r "$realm" | jq -r '.[]|select(.name=="admin:read")|.id')
if [[ -z "$scope" ]]; then
  scope=$(jq -n '{name:"admin:read",protocol:"openid-connect",attributes:{"include.in.token.scope":"true","display.on.consent.screen":"false"}}' | kc create client-scopes -r "$realm" -f - -i)
fi
client=$(kc get clients -r "$realm" -q clientId=affiliate-web | jq -er '.[0].id')
if ! kc get "clients/$client/optional-client-scopes" -r "$realm" | jq -e --arg id "$scope" 'any(.[];.id==$id)' >/dev/null; then kc update "clients/$client/optional-client-scopes/$scope" -r "$realm" -n; fi
if [[ "${1:-}" == --create-user ]]; then
  username="demo-admin-$(date +%s)-$RANDOM"
  password=$(openssl rand -hex 16)
  subject=$(kc create users -r "$realm" -s "username=$username" -s enabled=true -s firstName=Platform -s lastName=Administrator -s "email=$username@example.invalid" -s emailVerified=true -i)
  kc set-password -r "$realm" --userid "$subject" --new-password "$password"
  kc add-roles -r "$realm" --uid "$subject" --rolename platform-admin
  printf 'Username: %s\nPassword: %s\n' "$username" "$password"
fi
echo 'Admin role and scope configured.'
