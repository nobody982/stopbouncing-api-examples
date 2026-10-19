"""
StopBouncing API — Python examples

Install dependencies:
    pip install requests

Replace sb_YOUR_API_KEY_HERE with your API key from https://www.stopbouncing.com/dashboard/api-keys
"""

import os
import time
from dataclasses import dataclass
from typing import Optional
from urllib.parse import quote

import requests

API_KEY = os.environ.get("STOPBOUNCING_API_KEY", "sb_YOUR_API_KEY_HERE")
BASE_URL = "https://www.stopbouncing.com/api/v1"


@dataclass
class VerifyResult:
    email: str
    status: str  # "valid" | "invalid" | "unknown" | "disposable" | "role"
    credits_remaining: int


class StopBouncingError(Exception):
    def __init__(self, message: str, status_code: int):
        super().__init__(message)
        self.status_code = status_code


# ── Single verification ───────────────────────────────────────────────────────

def verify_email(email: str) -> VerifyResult:
    """Verify a single email address."""
    try:
        response = requests.get(
            f"{BASE_URL}/verify",
            params={"email": email},
            headers={"Authorization": f"Bearer {API_KEY}"},
            timeout=10,
        )
    except requests.Timeout:
        raise StopBouncingError("Request timed out", 0)
    except requests.RequestException as e:
        raise StopBouncingError(str(e), 0)

    if not response.ok:
        body = response.json() if response.content else {}
        raise StopBouncingError(
            body.get("error", f"HTTP {response.status_code}"),
            response.status_code,
        )

    data = response.json()
    return VerifyResult(
        email=data["email"],
        status=data["status"],
        credits_remaining=data["credits_remaining"],
    )


# ── Signup gate ───────────────────────────────────────────────────────────────

def check_email_at_signup(email: str) -> dict:
    """
    Returns {"allowed": True} or {"allowed": False, "reason": str}.
    Rejects invalid and disposable; accepts everything else (fail-open on errors).
    """
    import re

    if not re.match(r"^[^\s@]+@[^\s@]+\.[^\s@]+$", email):
        return {"allowed": False, "reason": "Invalid email format."}

    try:
        result = verify_email(email)
    except StopBouncingError:
        # Fail open — don't block signups if the API is unavailable
        return {"allowed": True}

    if result.status == "invalid":
        return {"allowed": False, "reason": "That email address doesn't exist."}

    if result.status == "disposable":
        return {"allowed": False, "reason": "Temporary email addresses are not accepted."}

    return {"allowed": True}


# ── Batch verification ────────────────────────────────────────────────────────

def verify_batch(emails: list[str], delay_seconds: float = 1.1) -> list[dict]:
    """
    Verify a list of emails with rate limiting.
    delay_seconds=1.1 gives ~55 req/min, safely under the 60/min limit.
    """
    results = []

    for i, email in enumerate(emails):
        try:
            result = verify_email(email)
            results.append(
                {
                    "email": result.email,
                    "status": result.status,
                    "credits_remaining": result.credits_remaining,
                }
            )
        except StopBouncingError as e:
            results.append({"email": email, "status": "error", "error": str(e)})

        if i < len(emails) - 1:
            time.sleep(delay_seconds)

    return results


# ── Django view example ───────────────────────────────────────────────────────

# from django.http import JsonResponse
# from django.views.decorators.http import require_POST
#
# @require_POST
# def register(request):
#     email = request.POST.get("email", "").strip()
#     check = check_email_at_signup(email)
#
#     if not check["allowed"]:
#         return JsonResponse({"error": check["reason"]}, status=422)
#
#     # create account...
#     return JsonResponse({"success": True})


# ── FastAPI example ───────────────────────────────────────────────────────────

# from fastapi import FastAPI, HTTPException
# from pydantic import BaseModel
#
# app = FastAPI()
#
# class RegisterRequest(BaseModel):
#     email: str
#
# @app.post("/register")
# async def register(body: RegisterRequest):
#     check = check_email_at_signup(body.email)
#     if not check["allowed"]:
#         raise HTTPException(status_code=422, detail=check["reason"])
#     return {"success": True}


# ── Run examples ─────────────────────────────────────────────────────────────

if __name__ == "__main__":
    # Single check
    try:
        result = verify_email("user@example.com")
        print(f"Status: {result.status}, Credits remaining: {result.credits_remaining}")
    except StopBouncingError as e:
        print(f"Error ({e.status_code}): {e}")

    # Signup gate
    check = check_email_at_signup("test@example.com")
    print(f"Signup allowed: {check}")

    # Batch (small sample)
    batch_results = verify_batch(["alice@example.com", "bob@company.org"])
    for r in batch_results:
        print(f"{r['email']}: {r['status']}")
