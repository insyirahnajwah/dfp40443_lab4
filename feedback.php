<?php
require_once __DIR__ . '/security.php';

$errors = [];
$success = false;

$name = trim((string) filter_input(INPUT_POST, 'name'));

$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 5],
]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isValidToken((string) filter_input(INPUT_POST, 'token'))) {
        http_response_code(403);
        exit('Permintaan tidak sah.');
    }

    if ($name === '' || mb_strlen($name) > 50) {
        $errors[] = 'Isi nama (tidak melebihi 50 aksara).';
    }

    if (!is_int($rating)) {
        $errors[] = 'Beri penilaian dari 1 hingga 5.';
    }

    if (isCaptchaBlocked()) {
        $errors[] = 'Terlalu banyak percubaan. Cuba lagi selepas 5 minit.';
    } elseif (!isCorrectCaptcha(trim((string) filter_input(INPUT_POST, 'captcha')))) {

        if (isCaptchaBlocked()) {
            $errors[] = 'Terlalu banyak percubaan. Cuba lagi selepas 5 minit.';
        } else {
            $errors[] = 'Jawapan CAPTCHA salah.';
        }
    }

    $success = $errors === [];

    if ($success) {
        regenerateCsrfToken();
    }

} elseif (isCaptchaBlocked()) {
    $errors[] = 'Terlalu banyak percubaan. Cuba lagi selepas 5 minit.';
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Maklum Balas</title>
</head>
<body>

<h1>Maklum Balas Kursus</h1>

<?php if ($success): ?>

    <p>Terima kasih, <?= escape($name) ?>. Penilaian anda: <?= $rating ?>.</p>

<?php else: ?>

    <?php foreach ($errors as $error): ?>
        <p style="color: red"><?= escape($error) ?></p>
    <?php endforeach; ?>

    <?php if (!isCaptchaBlocked()): ?>

        <form method="post">

            <input type="hidden" name="token" value="<?= csrfToken() ?>">

            <p>
                Nama:
                <input type="text" name="name"
                       value="<?= escape($name) ?>"
                       maxlength="50" required>
            </p>

            <p>
                Penilaian (1–5):
                <input type="number" name="rating"
                       value="<?= escape((string) $rating) ?>"
                       min="1" max="5" required>
            </p>

            <p>
                Berapakah <?= newCaptcha() ?>?
                <input type="number" name="captcha" required>
            </p>

            <button type="submit">Hantar</button>

        </form>

    <?php endif; ?>

<?php endif; ?>

</body>
</html>