#!/usr/bin/env bash
set -euo pipefail
realm=affiliate-flow
kc() { docker compose exec -T keycloak /opt/keycloak/bin/kcadm.sh "$@"; }
docker compose exec -T keycloak bash -ec '/opt/keycloak/bin/kcadm.sh config credentials --server http://localhost:8080 --realm master --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD"'
for scope in catalog:read catalog:write feeds:read feeds:write; do
  id=$(kc get client-scopes -r "$realm" | jq -r --arg n "$scope" '.[]|select(.name==$n)|.id')
  if [[ -z "$id" ]]; then
    id=$(jq -n --arg n "$scope" '{name:$n,protocol:"openid-connect",attributes:{"include.in.token.scope":"true","display.on.consent.screen":"false"}}' | kc create client-scopes -r "$realm" -f - -i)
  fi
  kc update "client-scopes/$id" -r "$realm" -s 'attributes."include.in.token.scope"=true'
  for name in affiliate-api affiliate-web; do
    client=$(kc get clients -r "$realm" -q clientId="$name" | jq -r --arg n "$name" '.[]|select(.clientId==$n)|.id')
    [[ -n "$client" ]] || continue
    if ! kc get "clients/$client/optional-client-scopes" -r "$realm" | jq -e --arg id "$id" 'any(.[];.id==$id)' >/dev/null; then
      kc update "clients/$client/optional-client-scopes/$id" -r "$realm" -n
    fi
  done
done
echo 'Catalog and feed optional scopes configured; no roles or tenant bindings granted.'
