// StopBouncing API — Node.js / JavaScript examples
// Replace sb_YOUR_API_KEY_HERE with your API key from https://www.stopbouncing.com/dashboard/api-keys
//
// Works in Node.js 18+ (native fetch) and modern browsers (server-side only recommended — never expose your API key client-side).

const API_KEY = process.env.STOPBOUNCING_API_KEY || "sb_YOUR_API_KEY_HERE";
const BASE_URL = "https://www.stopbouncing.com/api/v1";

// ── Single verification ───────────────────────────────────────────────────────

async function verifyEmail(email) {
  const url = `${BASE_URL}/verify?email=${encodeURIComponent(email)}`;

  const res = await fetch(url, {
    headers: { Authorization: `Bearer ${API_KEY}` },
    signal: AbortSignal.timeout(10_000), // 10s timeout
  });

  if (!res.ok) {
    const body = await res.json().catch(() => ({}));
    throw Object.assign(new Error(body.error || `HTTP ${res.status}`), {
      status: res.status,
    });
  }

  return res.json();
  // { email: string, status: "valid"|"invalid"|"unknown"|"disposable"|"role", credits_remaining: number }
}

// ── Signup gate (accept valid + unknown, reject invalid + disposable) ─────────

async function checkEmailAtSignup(email) {
  // Format check — fast, no API call
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    return { allowed: false, reason: "Invalid email format." };
  }

  let result;
  try {
    result = await verifyEmail(email);
  } catch {
    // Fail open — don't block signups if the API is unavailable
    return { allowed: true };
  }

  if (result.status === "invalid") {
    return { allowed: false, reason: "That email address doesn't exist. Check for typos." };
  }

  if (result.status === "disposable") {
    return { allowed: false, reason: "Temporary email addresses are not accepted." };
  }

  return { allowed: true };
}

// ── Batch verification with rate limiting (60 req/min) ────────────────────────

async function verifyBatch(emails, { delayMs = 1100 } = {}) {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  const results = [];

  for (const email of emails) {
    try {
      const result = await verifyEmail(email);
      results.push({ email, ...result });
    } catch (err) {
      results.push({ email, status: "error", error: err.message });
    }
    await sleep(delayMs); // ~55 req/min — safe margin under the 60/min limit
  }

  return results;
}

// ── Express middleware example ────────────────────────────────────────────────

// Uncomment if using Express:
//
// const express = require("express");
// const app = express();
// app.use(express.json());
//
// app.post("/api/register", async (req, res) => {
//   const { email } = req.body;
//   const check = await checkEmailAtSignup(email);
//   if (!check.allowed) {
//     return res.status(422).json({ error: check.reason });
//   }
//   // proceed with account creation
// });

// ── Run examples ─────────────────────────────────────────────────────────────

(async () => {
  // Single check
  try {
    const result = await verifyEmail("user@example.com");
    console.log("Single check:", result);
  } catch (err) {
    console.error("Error:", err.message);
  }

  // Signup gate
  const signupCheck = await checkEmailAtSignup("test@example.com");
  console.log("Signup gate:", signupCheck);

  // Batch (small sample — remove in production or reduce to avoid burning credits)
  const batch = await verifyBatch(["alice@example.com", "bob@company.org"]);
  console.log("Batch results:", batch);
})();
