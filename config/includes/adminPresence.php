<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

header('Cache-Control: no-store, private');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin', 'teacher');
    verify_csrf();

    $user = current_user();
    $stmt = $pdo->prepare(
        "UPDATE users
         SET last_seen_at = CURRENT_TIMESTAMP
         WHERE id = ? AND role IN ('admin', 'teacher') AND status = 'active'"
    );
    $stmt->execute([(int)$user['id']]);

    echo json_encode(['ok' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    require_role('teacher', 'student');

    $targetId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $targetRole = $_GET['role'] ?? '';

    if (
        $targetId === false ||
        !in_array($targetRole, ['admin', 'teacher'], true)
    ) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid account.']);
        exit;
    }

    $viewerRole = current_user()['role'];
    if (
        ($targetRole === 'admin' && $viewerRole !== 'teacher') ||
        ($targetRole === 'teacher' && $viewerRole !== 'student')
    ) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied.']);
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT MAX(last_seen_at) >= CURRENT_TIMESTAMP - INTERVAL 60 SECOND
         FROM users
         WHERE id = ? AND role = ? AND status = 'active'"
    );
    $stmt->execute([$targetId, $targetRole]);

    echo json_encode(['online' => (int)$stmt->fetchColumn() === 1]);
    exit;
}

http_response_code(405);
header('Allow: GET, POST');
echo json_encode(['error' => 'Method not allowed.']);
