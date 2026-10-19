# StopBouncing — Developer Resources

Email verification API examples, Postman collection, and n8n workflows.

**API base URL:** `https://www.stopbouncing.com/api/v1`  
**Docs:** https://www.stopbouncing.com/api-docs  
**Get an API key:** https://www.stopbouncing.com/register

---

## Contents

| Path | What it is |
|---|---|
| [`api-reference.md`](api-reference.md) | Complete endpoint reference with request/response examples |
| [`examples/curl.sh`](examples/curl.sh) | cURL one-liners for every common scenario |
| [`examples/javascript/verify.js`](examples/javascript/verify.js) | Node.js — single verify, batch, error handling |
| [`examples/python/verify.py`](examples/python/verify.py) | Python — single verify, batch with rate limiting |
| [`examples/php/verify.php`](examples/php/verify.php) | PHP — single verify with Guzzle |
| [`examples/go/verify.go`](examples/go/verify.go) | Go — single verify, concurrent batch |
| [`postman/StopBouncing-API.postman_collection.json`](postman/StopBouncing-API.postman_collection.json) | Importable Postman collection with environment variables |
| [`n8n/01-verify-incoming-leads.json`](n8n/01-verify-incoming-leads.json) | n8n workflow: verify emails from a webhook |
| [`n8n/02-validate-google-sheets.json`](n8n/02-validate-google-sheets.json) | n8n workflow: read emails from Google Sheets, update results |
| [`n8n/03-verify-before-crm.json`](n8n/03-verify-before-crm.json) | n8n workflow: filter list before creating CRM contacts |
| [`n8n/README.md`](n8n/README.md) | n8n import instructions and credential setup |

---

## Quick start

Replace `sb_YOUR_API_KEY_HERE` with your API key from the dashboard.

```bash
curl -s "https://www.stopbouncing.com/api/v1/verify?email=test@example.com" \
  -H "Authorization: Bearer sb_YOUR_API_KEY_HERE"
```

```json
{
  "email": "test@example.com",
  "status": "valid",
  "credits_remaining": 4920
}
```

**Status values:**

| Value | Meaning | Recommended action |
|---|---|---|
| `valid` | Deliverable address | Accept |
| `invalid` | Address does not exist | Reject |
| `unknown` | Catch-all domain or server timeout | Accept with caution or require confirmation |
| `disposable` | Temporary/throwaway inbox | Reject |
| `role` | Shared inbox (info@, admin@, …) | Accept or flag for review |

---

## Authentication

All requests require an `Authorization` header:

```
Authorization: Bearer sb_YOUR_API_KEY_HERE
```

API keys are created in your [dashboard](https://www.stopbouncing.com/dashboard/api-keys).

---

## Rate limits

- 60 requests per minute per API key
- HTTP 429 when exceeded — retry after 60 seconds
- HTTP 402 when credits are exhausted

---

## Error codes

| Code | Meaning |
|---|---|
| `400` | Missing or invalid `email` parameter |
| `401` | Missing, malformed, or invalid API key |
| `402` | Account has no credits remaining |
| `429` | Rate limit exceeded (60 req/min) |
| `502` | Temporary provider error — the credit is automatically refunded |

---

## Support

- Docs: https://www.stopbouncing.com/api-docs
- Dashboard: https://www.stopbouncing.com/dashboard
- Contact: https://www.stopbouncing.com/contact
