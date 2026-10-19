<?php
/**
 * StopBouncing API — PHP examples
 *
 * Requires: PHP 8.1+, ext-curl (built-in on most hosts), or Guzzle (composer require guzzlehttp/guzzle)
 *
 * Replace sb_YOUR_API_KEY_HERE with your API key from https://www.stopbouncing.com/dashboard/api-keys
 */

$apiKey  = getenv('STOPBOUNCING_API_KEY') ?: 'sb_YOUR_API_KEY_HERE';
$baseUrl = 'https://www.stopbouncing.com/api/v1';


// ── Single verification (native cURL) ─────────────────────────────────────────

function verifyEmail(string $email, string $apiKey, string $baseUrl): array
{
    $url = $baseUrl . '/verify?email=' . urlencode($email);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $apiKey,
            'Accept: application/json',
        ],
    ]);

    $body    = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error   = curl_error($ch);
    curl_close($ch);

    if ($error) {
        throw new \RuntimeException('cURL error: ' . $error);
    }

    $data = json_decode($body, true);

    if ($httpCode !== 200) {
        throw new \RuntimeException(
            $data['error'] ?? 'HTTP ' . $httpCode,
            $httpCode
        );
    }

    return $data;
    // ['email' => string, 'status' => string, 'credits_remaining' => int]
}


// ── Signup gate ───────────────────────────────────────────────────────────────

function checkEmailAtSignup(string $email, string $apiKey, string $baseUrl): array
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['allowed' => false, 'reason' => 'Invalid email format.'];
    }

    try {
        $result = verifyEmail($email, $apiKey, $baseUrl);
    } catch (\Throwable) {
        // Fail open — don't block signups if the API is unavailable
        return ['allowed' => true];
    }

    if ($result['status'] === 'invalid') {
        return ['allowed' => false, 'reason' => "That email address doesn't exist."];
    }

    if ($result['status'] === 'disposable') {
        return ['allowed' => false, 'reason' => 'Temporary email addresses are not accepted.'];
    }

    return ['allowed' => true];
}


// ── Batch verification ────────────────────────────────────────────────────────

function verifyBatch(array $emails, string $apiKey, string $baseUrl, float $delaySeconds = 1.1): array
{
    $results = [];

    foreach ($emails as $i => $email) {
        try {
            $result = verifyEmail($email, $apiKey, $baseUrl);
            $results[] = $result;
        } catch (\Throwable $e) {
            $results[] = ['email' => $email, 'status' => 'error', 'error' => $e->getMessage()];
        }

        if ($i < count($emails) - 1) {
            usleep((int) ($delaySeconds * 1_000_000)); // stay under 60 req/min
        }
    }

    return $results;
}


// ── Guzzle alternative (if Guzzle is installed) ───────────────────────────────

// use GuzzleHttp\Client;
// use GuzzleHttp\Exception\RequestException;
//
// function verifyEmailGuzzle(string $email, string $apiKey): array
// {
//     $client = new Client(['base_uri' => 'https://www.stopbouncing.com/api/v1/', 'timeout' => 10]);
//
//     try {
//         $response = $client->get('verify', [
//             'query'   => ['email' => $email],
//             'headers' => ['Authorization' => 'Bearer ' . $apiKey],
//         ]);
//     } catch (RequestException $e) {
//         throw new \RuntimeException($e->getMessage(), $e->getCode());
//     }
//
//     return json_decode((string) $response->getBody(), true);
// }


// ── Laravel route example ─────────────────────────────────────────────────────

// Route::post('/register', function (Request $request) {
//     $email = $request->input('email');
//     $check = checkEmailAtSignup($email, config('services.stopbouncing.key'), 'https://www.stopbouncing.com/api/v1');
//
//     if (!$check['allowed']) {
//         return response()->json(['error' => $check['reason']], 422);
//     }
//
//     // create user...
// });


// ── Run examples ──────────────────────────────────────────────────────────────

try {
    $result = verifyEmail('user@example.com', $apiKey, $baseUrl);
    echo 'Status: ' . $result['status'] . ', Credits remaining: ' . $result['credits_remaining'] . PHP_EOL;
} catch (\Throwable $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}

$check = checkEmailAtSignup('test@example.com', $apiKey, $baseUrl);
echo 'Signup allowed: ' . ($check['allowed'] ? 'yes' : 'no — ' . ($check['reason'] ?? '')) . PHP_EOL;
