// StopBouncing API — Go examples
//
// Requires: Go 1.21+, no external dependencies.
//
// Set STOPBOUNCING_API_KEY in your environment or replace the constant below.

package main

import (
	"context"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"net/url"
	"os"
	"sync"
	"time"
)

const baseURL = "https://www.stopbouncing.com/api/v1"

type VerifyResult struct {
	Email            string `json:"email"`
	Status           string `json:"status"` // "valid" | "invalid" | "unknown" | "disposable" | "role"
	CreditsRemaining int    `json:"credits_remaining"`
}

type APIError struct {
	Message    string
	StatusCode int
}

func (e *APIError) Error() string {
	return fmt.Sprintf("StopBouncing API error %d: %s", e.StatusCode, e.Message)
}

// ── Single verification ───────────────────────────────────────────────────────

func verifyEmail(ctx context.Context, email, apiKey string) (*VerifyResult, error) {
	endpoint := baseURL + "/verify?email=" + url.QueryEscape(email)

	req, err := http.NewRequestWithContext(ctx, http.MethodGet, endpoint, nil)
	if err != nil {
		return nil, err
	}
	req.Header.Set("Authorization", "Bearer "+apiKey)

	client := &http.Client{Timeout: 10 * time.Second}
	resp, err := client.Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()

	body, err := io.ReadAll(resp.Body)
	if err != nil {
		return nil, err
	}

	if resp.StatusCode != http.StatusOK {
		var errBody struct {
			Error string `json:"error"`
		}
		json.Unmarshal(body, &errBody)
		return nil, &APIError{
			Message:    errBody.Error,
			StatusCode: resp.StatusCode,
		}
	}

	var result VerifyResult
	if err := json.Unmarshal(body, &result); err != nil {
		return nil, err
	}
	return &result, nil
}

// ── Signup gate ───────────────────────────────────────────────────────────────

type SignupCheck struct {
	Allowed bool
	Reason  string
}

func checkEmailAtSignup(ctx context.Context, email, apiKey string) SignupCheck {
	result, err := verifyEmail(ctx, email, apiKey)
	if err != nil {
		// Fail open — don't block signups if the API is unavailable
		return SignupCheck{Allowed: true}
	}

	switch result.Status {
	case "invalid":
		return SignupCheck{Allowed: false, Reason: "That email address doesn't exist."}
	case "disposable":
		return SignupCheck{Allowed: false, Reason: "Temporary email addresses are not accepted."}
	}
	return SignupCheck{Allowed: true}
}

// ── Concurrent batch verification ────────────────────────────────────────────
// Uses a token bucket to stay within 60 req/min.

type BatchResult struct {
	Email  string
	Result *VerifyResult
	Err    error
}

func verifyBatch(ctx context.Context, emails []string, apiKey string, ratePerMin int) []BatchResult {
	if ratePerMin <= 0 {
		ratePerMin = 55 // safe default
	}
	interval := time.Minute / time.Duration(ratePerMin)
	ticker := time.NewTicker(interval)
	defer ticker.Stop()

	results := make([]BatchResult, len(emails))
	var wg sync.WaitGroup

	for i, email := range emails {
		<-ticker.C // rate-limit gate
		wg.Add(1)

		go func(idx int, e string) {
			defer wg.Done()
			result, err := verifyEmail(ctx, e, apiKey)
			results[idx] = BatchResult{Email: e, Result: result, Err: err}
		}(i, email)
	}

	wg.Wait()
	return results
}

// ── Run examples ─────────────────────────────────────────────────────────────

func main() {
	apiKey := os.Getenv("STOPBOUNCING_API_KEY")
	if apiKey == "" {
		apiKey = "sb_YOUR_API_KEY_HERE"
	}

	ctx := context.Background()

	// Single check
	result, err := verifyEmail(ctx, "user@example.com", apiKey)
	if err != nil {
		fmt.Fprintf(os.Stderr, "Error: %v\n", err)
	} else {
		fmt.Printf("Status: %s, Credits remaining: %d\n", result.Status, result.CreditsRemaining)
	}

	// Signup gate
	check := checkEmailAtSignup(ctx, "test@example.com", apiKey)
	fmt.Printf("Signup allowed: %v\n", check)

	// Batch
	emails := []string{"alice@example.com", "bob@company.org"}
	batchResults := verifyBatch(ctx, emails, apiKey, 55)
	for _, r := range batchResults {
		if r.Err != nil {
			fmt.Printf("%s: error — %v\n", r.Email, r.Err)
		} else {
			fmt.Printf("%s: %s\n", r.Email, r.Result.Status)
		}
	}
}
