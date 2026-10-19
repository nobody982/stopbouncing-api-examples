# StopBouncing API Reference

**Version:** v1  
**Base URL:** `https://www.stopbouncing.com/api/v1`

---

## Authentication

Every request must include an `Authorization` header with a Bearer token:

```
Authorization: Bearer sb_YOUR_API_KEY_HERE
```

Get your API key at https://www.stopbouncing.com/dashboard/api-keys.

---

## Endpoints

### `GET /verify`

Verify a single email address.

#### Request

```
GET /api/v1/verify?email={email}
Host: www.stopbouncing.com
Authorization: Bearer sb_YOUR_API_KEY_HERE
```

**Query parameters**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `email` | string | Yes | The email address to verify. URL-encode special characters. |

#### Response — 200 OK

```json
{
  "email": "user@example.com",
  "status": "valid",
  "credits_remaining": 4920
}
```

**Response fields**

| Field | Type | Description |
|---|---|---|
| `email` | string | The email address that was checked |
| `status` | string | Verification result — see status values below |
| `credits_remaining` | integer | Your remaining credit balance after this request |

**Status values**

| Value | Meaning |
|---|---|
| `valid` | Address exists and is deliverable |
| `invalid` | Address does not exist or is not deliverable |
| `unknown` | Could not confirm — catch-all domain, server timeout, or temporary block |
| `disposable` | Temporary or throwaway inbox |
| `role` | Shared inbox (info@, admin@, support@, noreply@, etc.) |

#### Error responses

**400 Bad Request — missing or invalid email**

```json
{
  "error": "Invalid or missing 'email' query parameter."
}
```

POST body equivalent:
```json
{
  "error": "Invalid request body. Expected JSON: { \"email\": \"...\" }"
}
```

**401 Unauthorized — no Authorization header**

```json
{
  "error": "Missing or malformed Authorization header. Expected: Bearer sb_..."
}
```

**401 Unauthorized — key doesn't start with `sb_`**

```json
{
  "error": "Invalid API key format. Keys must start with 'sb_'."
}
```

**401 Unauthorized — key not found or revoked**

```json
{
  "error": "API key not found or has been revoked."
}
```

**402 Payment Required — no credits**

```json
{
  "error": "Insufficient credits. Please top up your account at stopbouncing.com/dashboard/billing.",
  "credits_remaining": 0
}
```

**429 Too Many Requests — rate limit exceeded**

```json
{
  "error": "Rate limit exceeded. Maximum 60 requests per minute per API key.",
  "retry_after": 60
}
```

**502 Bad Gateway — temporary provider error**

```json
{
  "error": "Verification provider error. Credit has been refunded."
}
```

> A 502 means the credit was automatically refunded. Retry after a short delay.

---

## Rate limits

- **60 requests per minute** per API key
- Limit resets on a rolling 60-second window
- HTTP 429 is returned when the limit is exceeded
- The `Retry-After` header (when present) indicates seconds until the limit resets

**Handling 429 in code:**

```javascript
async function verifyWithRetry(email, apiKey, maxRetries = 2) {
  for (let attempt = 0; attempt <= maxRetries; attempt++) {
    const res = await fetch(
      `https://www.stopbouncing.com/api/v1/verify?email=${encodeURIComponent(email)}`,
      { headers: { Authorization: `Bearer ${apiKey}` } }
    );

    if (res.status !== 429) {
      return res.json();
    }

    if (attempt < maxRetries) {
      const retryAfter = parseInt(res.headers.get("Retry-After") || "60", 10);
      await new Promise(r => setTimeout(r, retryAfter * 1000));
    }
  }

  throw new Error("Rate limit exceeded after retries");
}
```

---

## Verification policy recommendations

### At signup (real-time)

```javascript
const result = await verifyEmail(email);

if (result.status === "invalid") {
  // Definitive rejection — the address does not exist
  return { error: "That email address doesn't exist." };
}

if (result.status === "disposable") {
  // Reject temporary inboxes
  return { error: "Temporary email addresses are not accepted." };
}

// Accept "valid", "unknown", and "role" — failing open is safer than blocking real users
return { accepted: true };
```

### Before a campaign (bulk)

- Remove `invalid` and `disposable` before sending
- Keep `valid`
- Decide on `unknown` (catch-all) based on list age and source — include for opt-in lists, exclude for cold outreach
- Keep `role` if it's a B2B list; remove if it's consumer

---

## Code examples

See [`examples/`](examples/) for complete implementations in:
- [cURL](examples/curl.sh)
- [JavaScript / Node.js](examples/javascript/verify.js)
- [Python](examples/python/verify.py)
- [PHP](examples/php/verify.php)
- [Go](examples/go/verify.go)

---

## n8n and automation

Import the workflows in [`n8n/`](n8n/) to get started in minutes without writing code.
