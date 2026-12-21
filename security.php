<?php
session_start();

/** Content Security Policy | Add an extra security layer */
header("Content-Security-Policy: default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

/** Papar teks dengan selamat | Display text safely */
function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/** Satu token rawak bagi setiap sesi | One random token for each session */
function csrfToken(): string
{
    $_SESSION['csrfToken'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrfToken'];
}

function isValidToken(string $token): bool
{
    return hash_equals(csrfToken(), $token);
}

/** Soalan CAPTCHA baharu | A new CAPTCHA question */
function newCaptcha(): string
{
    $first = random_int(1, 9);
    $second = random_int(1, 9);

    $_SESSION['captchaAnswer'] = $first + $second;

    return "$first + $second";
}

/** Setiap soalan digunakan sekali sahaja | Each question is used only once */
function isCorrectCaptcha(string $answer): bool
{
    $correct = $_SESSION['captchaAnswer'] ?? null;

    unset($_SESSION['captchaAnswer']);

    return $correct !== null && $answer === (string) $correct;
}
