<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('teacher');

$contactConfigPath = __DIR__ . '/../AdminContact.php';
if (is_file($contactConfigPath)) {
    $contact = require $contactConfigPath;
} else {
    $phone = getenv('SMS_ADMIN_PHONE');
    $telegramUsername = getenv('SMS_ADMIN_TELEGRAM_USERNAME');
    $contact = [
        'phone' => $phone === false ? '' : $phone,
        'telegram_username' => $telegramUsername === false ? '' : $telegramUsername,
    ];
}

if (
    !is_array($contact) ||
    !is_string($contact['phone'] ?? null) ||
    !is_string($contact['telegram_username'] ?? null)
) {
    http_response_code(503);
    exit('Administrator contact configuration is invalid.');
}

$admin = $pdo->query(
    "SELECT id, name
     FROM users
     WHERE role = 'admin' AND status = 'active'
     ORDER BY id
     LIMIT 1"
)->fetch();

if (!$admin) {
    http_response_code(503);
    exit('Administrator contact is not available.');
}

$phone = trim($contact['phone']);
$phoneDigits = preg_replace('/\D+/', '', $phone);
$telegramUsername = ltrim(trim($contact['telegram_username']), '@');
$hasContactMethods = $phoneDigits !== '' || $telegramUsername !== '';
$pageTitle = 'Contact Administrator';

require __DIR__ . '/headers.php';
?>

<div class="page-heading">
    <div>
        <h1 class="h3 fw-bold">Contact <?= h($admin['name']) ?></h1>
        <p class="text-muted mb-0">
            Reach the administrator about courses, students, or university operations.
        </p>
    </div>
</div>

<section class="surface-card p-4 p-md-5">
    <span class="section-kicker">Administrator contact</span>
    <h2 class="h4 mb-2"><?= h($admin['name']) ?></h2>
    <p
        class="admin-presence"
        data-admin-presence
        data-presence-role="admin"
        data-presence-id="<?= (int)$admin['id'] ?>"
        data-status="checking"
        role="status"
        aria-live="polite"
    >
        <span class="admin-presence-dot" aria-hidden="true"></span>
        <span data-presence-label>Checking availability…</span>
    </p>
    <p class="text-muted mb-4">
        Choose a contact method. Phone and messaging links open the corresponding app on your device.
    </p>

    <div class="d-flex flex-wrap gap-2">
        <?php if ($phoneDigits !== ''): ?>
            <a class="btn btn-primary" href="tel:<?= h($phone) ?>">Call <?= h($phone) ?></a>
            <a class="btn btn-outline-primary" href="sms:<?= h($phone) ?>">Text by SMS</a>
            <a
                class="btn btn-outline-primary"
                href="https://wa.me/<?= h($phoneDigits) ?>"
                target="_blank"
                rel="noopener noreferrer"
            >Message on WhatsApp</a>
        <?php endif; ?>
        <?php if ($telegramUsername !== ''): ?>
            <a
                class="btn btn-outline-primary"
                href="https://t.me/<?= rawurlencode($telegramUsername) ?>"
                target="_blank"
                rel="noopener noreferrer"
            >Message on Telegram</a>
        <?php endif; ?>
    </div>
    <?php if (!$hasContactMethods): ?>
        <p class="alert alert-info mb-0">
            No administrator phone or social contact is configured yet.
        </p>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
