#!/usr/bin/env bash
set -euo pipefail
umask 077
realm=affiliate-flow
kc() { docker compose exec -T keycloak /opt/keycloak/bin/kcadm.sh "$@"; }
docker compose exec -T keycloak bash -ec '/opt/keycloak/bin/kcadm.sh config credentials --server http://localhost:8080 --realm master --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD"'
scope=$(kc get client-scopes -r "$realm" | jq -r '.[]|select(.name=="catalog:import")|.id')
if [[ -z "$scope" ]]; then
  scope=$(printf '%s' '{"name":"catalog:import","protocol":"openid-connect","attributes":{"include.in.token.scope":"true"}}' | kc create client-scopes -r "$realm" -f - -i)
fi
if ! kc get roles/feed-service -r "$realm" >/dev/null 2>&1; then kc create roles -r "$realm" -s name=feed-service; fi
client=$(kc get clients -r "$realm" -q clientId=affiliate-feed-service | jq -r '.[]|select(.clientId=="affiliate-feed-service")|.id')
if [[ -z "$client" ]]; then
  client=$(printf '%s' '{"clientId":"affiliate-feed-service","enabled":true,"publicClient":false,"serviceAccountsEnabled":true,"standardFlowEnabled":false,"directAccessGrantsEnabled":false,"protocol":"openid-connect","fullScopeAllowed":false,"defaultClientScopes":["roles"],"optionalClientScopes":[],"protocolMappers":[{"name":"catalog-audience","protocol":"openid-connect","protocolMapper":"oidc-audience-mapper","config":{"included.client.audience":"affiliate-api","access.token.claim":"true","id.token.claim":"false"}}]}' | kc create clients -r "$realm" -f - -i)
fi
kc update "clients/$client" -r "$realm" -s publicClient=false -s serviceAccountsEnabled=true -s standardFlowEnabled=false -s directAccessGrantsEnabled=false -s fullScopeAllowed=false
if ! kc get "clients/$client/optional-client-scopes" -r "$realm" | jq -e --arg id "$scope" 'any(.[];.id==$id)' >/dev/null; then kc update "clients/$client/optional-client-scopes/$scope" -r "$realm" -n; fi
role=$(kc get roles/feed-service -r "$realm")
if ! kc get "clients/$client/scope-mappings/realm" -r "$realm" | jq -e 'any(.[];.name=="feed-service")' >/dev/null; then jq -n --argjson role "$role" '[$role]' | kc create "clients/$client/scope-mappings/realm" -r "$realm" -f -; fi
kc add-roles -r "$realm" --uusername service-account-affiliate-feed-service --rolename feed-service
subject=$(kc get "clients/$client/service-account-user" -r "$realm" | jq -er .id)
secret=$(kc get "clients/$client/client-secret" -r "$realm" | jq -er .value)
mkdir -p .local
chmod 700 .local
printf 'export FEED_SERVICE_SUBJECT=%q\nexport FEED_OAUTH_CLIENT_SECRET=%q\nexport FEED_CATALOG_AUTH_MODE=oauth\n' "$subject" "$secret" > .local/feed-oauth.env
chmod 600 .local/feed-oauth.env
echo 'Feed service OAuth client configured. Source .local/feed-oauth.env (do not commit).'
