# n8n Workflows — StopBouncing

Three ready-to-import n8n workflows for verifying email addresses using the StopBouncing API.

---

## Workflows

| File | What it does |
|---|---|
| `01-verify-incoming-leads.json` | Webhook → verify email → respond 200 (accepted) or 422 (rejected) |
| `02-validate-google-sheets.json` | Schedule → read Google Sheet → verify each email → write status back |
| `03-verify-before-crm.json` | Webhook → split list → verify each → create valid contacts in CRM |

---

## Import instructions

1. Open your n8n instance
2. Click **+** (New workflow) → **Import from file**
3. Select one of the `.json` files from this folder
4. Follow the credential setup steps below
5. Click **Save** — the workflow starts as inactive

---

## Credential setup

All workflows use the same StopBouncing credential. Create it once and n8n reuses it everywhere.

### StopBouncing API Key (HTTP Header Auth)

1. Go to **Credentials** → **Add credential**
2. Search for and select **HTTP Header Auth**
3. Set:
   - **Name:** `Authorization`
   - **Value:** `Bearer sb_YOUR_API_KEY_HERE`  
     *(replace `sb_YOUR_API_KEY_HERE` with your actual API key)*
4. Name the credential **StopBouncing API Key**
5. Click **Save**

Get your API key at: https://www.stopbouncing.com/dashboard/api-keys

### Google Sheets (workflow 02 only)

1. Go to **Credentials** → **Add credential**
2. Search for and select **Google Sheets OAuth2 API**
3. Follow the OAuth2 flow to connect your Google account
4. Name the credential **Google Sheets account**

---

## Workflow notes

### Workflow 01: Verify Incoming Leads

- **Trigger:** POST to `{your-n8n-url}/webhook/verify-lead`
- **Request body:** `{ "email": "user@example.com", "name": "Jane Smith" }`
- **Responses:** HTTP 200 (accepted) or HTTP 422 (rejected with reason)
- **Extend:** Add a HubSpot, Slack, or email node after "Set — Accept" to process valid leads

### Workflow 02: Validate Emails from Google Sheets

- **Trigger:** Runs every 24 hours (configurable in the Schedule Trigger node)
- **Sheet requirements:** Must have columns: `email`, `status`, `verified` (minimum)
- **How it works:** Reads rows where `verified` is empty, verifies each, writes status + timestamp back
- **Update sheet ID:** Open the "Read Unverified Emails" and "Update Sheet Row" nodes — replace `YOUR_GOOGLE_SHEET_ID` with your actual sheet ID (from its URL: `docs.google.com/spreadsheets/d/SHEET_ID/...`)

### Workflow 03: Verify Before CRM Import

- **Trigger:** POST to `{your-n8n-url}/webhook/import-contacts`
- **Request body:** `{ "contacts": [{ "email": "...", "name": "..." }, ...] }`
- **Replace:** The "Create CRM Contact" HTTP Request node with your CRM's native n8n node (HubSpot, Salesforce, Pipedrive, Zoho CRM, etc.)
- **Rejected contacts:** Flow to "Log Skipped Contact" — add a Google Sheets or Slack node there to track them

---

## Rate limiting

All workflows include a 1100ms delay between verification requests (~54 req/min), safely under the 60 req/min API limit. To increase throughput, reduce the delay — but do not go below 1000ms (1 req/sec) to avoid occasional 429s.

---

## Support

- API docs: https://www.stopbouncing.com/api-docs
- n8n docs: https://docs.n8n.io
