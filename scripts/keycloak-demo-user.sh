#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
role="${1:-publisher}"
[[ "$role" == publisher || "$role" == merchant ]] || exit 2
kc(){ docker compose -f compose.yaml -f compose.rr.yaml exec -T keycloak /opt/keycloak/bin/kcadm.sh "$@"; }
docker compose -f compose.yaml -f compose.rr.yaml exec -T keycloak bash -ec '/opt/keycloak/bin/kcadm.sh config credentials --server http://localhost:8080 --realm master --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD"'
demo=$(docker compose exec -T api php bin/console app:demo:partners)
tenant=$(jq -er --arg role "$role" '.[$role].id' <<<"$demo")
username="demo-$role-$(date +%s)-$RANDOM"
password=$(openssl rand -hex 12)
subject=$(kc create users -r affiliate-flow -s "username=$username" -s enabled=true -s firstName=Demo -s "lastName=$role" -s "email=$username@example.invalid" -s emailVerified=true -i)
kc set-password -r affiliate-flow --userid "$subject" --new-password "$password"
kc add-roles -r affiliate-flow --uid "$subject" --rolename "$role"
docker compose exec -T api php bin/console app:oidc:bind "$subject" "$role" "$tenant"
echo "Username: $username"
echo "Password: $password"
echo "Tenant: $tenant"
