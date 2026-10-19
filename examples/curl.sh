#!/usr/bin/env bash
# StopBouncing API — cURL examples
# Replace sb_YOUR_API_KEY_HERE with your API key from https://www.stopbouncing.com/dashboard/api-keys

API_KEY="sb_YOUR_API_KEY_HERE"
BASE_URL="https://www.stopbouncing.com/api/v1"

# ── Verify a single email ─────────────────────────────────────────────────────

curl -s "${BASE_URL}/verify?email=user@example.com" \
  -H "Authorization: Bearer ${API_KEY}"

# Response:
# {"email":"user@example.com","status":"valid","credits_remaining":4920}


# ── Verify with pretty-printed output (requires jq) ──────────────────────────

curl -s "${BASE_URL}/verify?email=user@example.com" \
  -H "Authorization: Bearer ${API_KEY}" \
  | jq .


# ── Check just the status field ───────────────────────────────────────────────

curl -s "${BASE_URL}/verify?email=user@example.com" \
  -H "Authorization: Bearer ${API_KEY}" \
  | jq -r '.status'

# Output: valid


# ── Verify multiple emails in a loop ─────────────────────────────────────────

EMAILS=("alice@example.com" "bob@company.org" "invalid@fakexyz123.com")

for email in "${EMAILS[@]}"; do
  result=$(curl -s "${BASE_URL}/verify?email=${email}" \
    -H "Authorization: Bearer ${API_KEY}")
  status=$(echo "$result" | jq -r '.status')
  echo "${email}: ${status}"
  sleep 1  # stay well within the 60 req/min rate limit
done

# Output:
# alice@example.com: valid
# bob@company.org: unknown
# invalid@fakexyz123.com: invalid


# ── Handle a 429 rate limit response ─────────────────────────────────────────

response=$(curl -s -w "\n%{http_code}" "${BASE_URL}/verify?email=user@example.com" \
  -H "Authorization: Bearer ${API_KEY}")

http_code=$(echo "$response" | tail -1)
body=$(echo "$response" | head -1)

if [ "$http_code" -eq 429 ]; then
  echo "Rate limited. Waiting 60 seconds..."
  sleep 60
  # retry here
elif [ "$http_code" -eq 200 ]; then
  echo "$body" | jq .
else
  echo "Error ${http_code}: $body"
fi


# ── Verify an email address with special characters (URL-encoded) ─────────────

EMAIL="user+tag@example.com"
ENCODED_EMAIL=$(python3 -c "import urllib.parse; print(urllib.parse.quote('${EMAIL}'))")

curl -s "${BASE_URL}/verify?email=${ENCODED_EMAIL}" \
  -H "Authorization: Bearer ${API_KEY}"
