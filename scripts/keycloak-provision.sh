#!/usr/bin/env bash
set -euo pipefail

realm=affiliate-flow
kc() {
  docker compose exec -T keycloak /opt/keycloak/bin/kcadm.sh "$@"
}
# Keep the admin password inside the container.
docker compose exec -T keycloak bash -ec '
  /opt/keycloak/bin/kcadm.sh config credentials --server http://localhost:8080 --realm master --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD"
'
client=$(kc get clients -r "$realm" -q clientId=affiliate-api | jq -er 'map(select(.clientId == "affiliate-api")) | if length == 1 then .[0].id else error("Expected one affiliate-api client") end')
for role in publisher merchant; do
  if ! kc get "roles/$role" -r "$realm" >/dev/null 2>&1; then
    kc create roles -r "$realm" -s "name=$role"
  fi
done
for scope in offers:read reports:read tracking:write campaigns:read campaigns:write; do
  id=$(kc get client-scopes -r "$realm" | jq -r --arg name "$scope" '.[] | select(.name == $name) | .id')
  if [[ -z "$id" ]]; then
    id=$(jq -n --arg name "$scope" '{name:$name,protocol:"openid-connect",attributes:{"include.in.token.scope":"true","display.on.consent.screen":"false"}}' | kc create client-scopes -r "$realm" -f - -i)
  fi
  kc update "client-scopes/$id" -r "$realm" -s 'attributes."include.in.token.scope"=true'
  if ! kc get "clients/$client/optional-client-scopes" -r "$realm" | jq -e --arg id "$id" 'any(.[]; .id == $id)' >/dev/null; then
    kc update "clients/$client/optional-client-scopes/$id" -r "$realm" -n
  fi
done
roles_id=$(kc get client-scopes -r "$realm" | jq -er '.[] | select(.name == "roles") | .id')
if ! kc get "clients/$client/default-client-scopes" -r "$realm" | jq -e --arg id "$roles_id" 'any(.[]; .id == $id)' >/dev/null; then
  kc update "clients/$client/default-client-scopes/$roles_id" -r "$realm" -n
fi
kc add-roles -r "$realm" --uusername service-account-affiliate-api --rolename publisher
echo "Configured optional scopes and publisher service-account role."
kc get "clients/$client/optional-client-scopes" -r "$realm" | jq -r '.[].name'
