<?php
declare(strict_types=1);

require_once __DIR__ . '/Auth.php';

require_login(true);

if (profile_image_storage_mode() !== 'database') {
    http_response_code(404);
    exit;
}

$user = current_user();
$filename = $user['profile_image'] ?? null;

if (
    !is_string($filename) ||
    !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $filename)
) {
    http_response_code(404);
    exit;
}

$statement = $pdo->prepare(
    'SELECT mime_type, image_data
     FROM user_profile_images
     WHERE user_id = ? AND filename = ?'
);
$statement->execute([(int)$user['id'], $filename]);
$image = $statement->fetch();

if (!$image) {
    http_response_code(404);
    exit;
}

if (!in_array($image['mime_type'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $image['mime_type']);
header('Content-Length: ' . strlen($image['image_data']));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
echo $image['image_data'];
