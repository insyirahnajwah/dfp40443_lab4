<?php
require_once __DIR__ . '/security.php';

$errors = [];
$success = false;

$name = trim((string) filter_input(INPUT_POST, 'name'));
$email = trim((string) filter_input(INPUT_POST, 'email'));

$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT, [
    'options' => [
        'min_range' => 1,
        'max_range' => 5
    ]
]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isValidToken((string) filter_input(INPUT_POST, 'token'))) {
        http_response_code(403);
        exit('Permintaan tidak sah.');
    }

    // Validate name
    if ($name === '' || mb_strlen($name) > 50) {
        $errors[] = 'Isi nama (tidak melebihi 50 aksara).';
    }

    // Validate email
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Masukkan alamat e-mel yang sah.';
    }

    // Validate rating
    if ($rating === false || $rating === null) {
        $errors[] = 'Beri penilaian dalam nombor 1 hingga 5.';
    }

    // Validate CAPTCHA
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

    <p>
        Terima kasih, <?= escape($name) ?>.
        Penilaian anda: <?= escape((string) $rating) ?>.
    </p>

<?php else: ?>

    <?php foreach ($errors as $error): ?>
        <p style="color: red"><?= escape($error) ?></p>
    <?php endforeach; ?>

    <?php if (!isCaptchaBlocked()): ?>

        <form method="post">

            <input type="hidden" name="token"
                   value="<?= escape(csrfToken()) ?>">

            <p>
                Nama:
                <input type="text" name="name"
                       value="<?= escape($name) ?>">
            </p>

            <p>
                E-mel:
                <input type="text" name="email"
                       value="<?= escape($email) ?>">
            </p>

            <p>
                Penilaian (1–5):
                <input type="text" name="rating"
                       value="<?= escape($rating === false || $rating === null ? '' : (string) $rating) ?>">
            </p>

            <p>
                Berapakah <?= escape(newCaptcha()) ?>?
                <input type="text" name="captcha">
            </p>

            <button type="submit">Hantar</button>

        </form>

    <?php endif; ?>

<?php endif; ?>

</body>
</html>
