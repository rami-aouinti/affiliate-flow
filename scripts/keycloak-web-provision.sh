#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
kc(){ docker compose -f compose.yaml -f compose.rr.yaml exec -T keycloak /opt/keycloak/bin/kcadm.sh "$@"; }
docker compose -f compose.yaml -f compose.rr.yaml exec -T keycloak bash -ec '/opt/keycloak/bin/kcadm.sh config credentials --server http://localhost:8080 --realm master --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD"'
realm=affiliate-flow
client=$(kc get clients -r "$realm" -q clientId=affiliate-web | jq -r '.[0].id // empty')
if [[ -z "$client" ]]; then
  client=$(jq '.clients[]|select(.clientId=="affiliate-web")|del(.optionalClientScopes,.defaultClientScopes)' infra/keycloak/realm.json | kc create clients -r "$realm" -f - -i)
else
  jq '.clients[]|select(.clientId=="affiliate-web")|del(.optionalClientScopes,.defaultClientScopes,.protocolMappers)' infra/keycloak/realm.json | kc update "clients/$client" -r "$realm" -f -
fi
for scope in offers:read tracking:write reports:read campaigns:read campaigns:write roles profile; do
  id=$(kc get client-scopes -r "$realm" | jq -er --arg n "$scope" '.[]|select(.name==$n)|.id')
  kind=optional
  [[ "$scope" == roles || "$scope" == profile ]] && kind=default
  if ! kc get "clients/$client/$kind-client-scopes" -r "$realm" | jq -e --arg id "$id" 'any(.[];.id==$id)' >/dev/null; then
    kc update "clients/$client/$kind-client-scopes/$id" -r "$realm" -n
  fi
done
echo 'affiliate-web client configured.'
