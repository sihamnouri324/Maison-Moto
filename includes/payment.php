<?php
declare(strict_types=1);

function load_project_env(): void
{
    $envFile = dirname(__DIR__) . '/.env';
    if (!is_readable($envFile)) return;
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$name, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($name !== '' && getenv($name) === false) putenv($name . '=' . $value);
    }
}

load_project_env();

function payment_provider(): string
{
    return strtolower(trim((string) (getenv('PAYMENT_PROVIDER') ?: 'simulation')));
}

function stripe_secret_key(): string
{
    return (string) (getenv('STRIPE_SECRET_KEY') ?: '');
}

function stripe_webhook_secret(): string
{
    return (string) (getenv('STRIPE_WEBHOOK_SECRET') ?: '');
}

function stripe_request(string $method, string $path, array $fields = [], ?string $idempotencyKey = null): array
{
    $key = stripe_secret_key();
    if ($key === '') {
        throw new RuntimeException('Stripe n’est pas configuré sur le serveur.');
    }
    $headers = ['Authorization: Bearer ' . $key];
    if ($idempotencyKey !== null) {
        $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
    }
    $ch = curl_init('https://api.stripe.com/v1' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($method !== 'GET' && $fields !== []) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    }
    $body = curl_exec($ch);
    if ($body === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Connexion au prestataire impossible: ' . $error);
    }
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = json_decode((string) $body, true);
    if (!is_array($json)) {
        throw new RuntimeException('Réponse invalide du prestataire.');
    }
    if ($status < 200 || $status >= 300) {
        $message = $json['error']['message'] ?? 'Erreur du prestataire.';
        throw new RuntimeException($message);
    }
    return $json;
}

function verify_stripe_signature(string $rawBody, ?string $signatureHeader): bool
{
    $secret = stripe_webhook_secret();
    if ($secret === '' || $signatureHeader === null) return false;
    $timestamp = null;
    $signatures = [];
    foreach (explode(',', $signatureHeader) as $part) {
        $pair = explode('=', trim($part), 2);
        if (count($pair) !== 2) continue;
        if ($pair[0] === 't') $timestamp = $pair[1];
        if ($pair[0] === 'v1') $signatures[] = $pair[1];
    }
    if ($timestamp === null || $signatures === []) return false;
    if (abs(time() - (int) $timestamp) > 300) return false;
    $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
    foreach ($signatures as $signature) {
        if (hash_equals($expected, $signature)) return true;
    }
    return false;
}
