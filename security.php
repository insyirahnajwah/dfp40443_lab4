<?php
session_start();

header("Content-Security-Policy: default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string
{
    $_SESSION['csrfToken'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrfToken'];
}

function regenerateCsrfToken(): void
{
    $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
}

function isValidToken(string $token): bool
{
    return hash_equals(csrfToken(), $token);
}

function newCaptcha(): string
{
    $first = random_int(1, 9);
    $second = random_int(1, 9);

    $_SESSION['captchaAnswer'] = $first + $second;

    return "$first + $second";
}

function isCaptchaBlocked(): bool
{
    if (isset($_SESSION['captchaBlockedUntil'])) {
        if (time() < $_SESSION['captchaBlockedUntil']) {
            return true;
        }

        unset($_SESSION['captchaBlockedUntil']);
        $_SESSION['captchaAttempts'] = 0;
    }

    return false;
}

function isCorrectCaptcha(string $answer): bool
{
    if (isCaptchaBlocked()) {
        return false;
    }

    $correct = $_SESSION['captchaAnswer'] ?? null;
    unset($_SESSION['captchaAnswer']);

    if ($correct !== null && $answer === (string) $correct) {
        $_SESSION['captchaAttempts'] = 0;
        return true;
    }

    $_SESSION['captchaAttempts'] = ($_SESSION['captchaAttempts'] ?? 0) + 1;

    if ($_SESSION['captchaAttempts'] >= 5) {
        $_SESSION['captchaBlockedUntil'] = time() + 300;
    }

    return false;
}
