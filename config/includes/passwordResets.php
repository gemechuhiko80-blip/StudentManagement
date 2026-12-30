<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('admin');
header('Cache-Control: no-store, private');

$user = current_user();
$pageTitle = 'Password Reset Requests';
$message = '';
$error = '';
$oneTimePassword = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $requestId = filter_var(
        $_POST['request_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $action = $_POST['action'] ?? '';

    if ($requestId === false || !in_array($action, ['reset', 'reject'], true)) {
        $error = 'Choose a valid pending request.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT p.id, p.user_id, p.status, u.role, u.status AS user_status
                 FROM password_reset_requests p
                 INNER JOIN users u ON u.id = p.user_id
                 WHERE p.id = ?
                 FOR UPDATE'
            );
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request || $request['status'] !== 'pending') {
                $pdo->rollBack();
                $error = 'That request is no longer pending.';
            } elseif (
                !in_array($request['role'], ['student', 'teacher'], true) ||
                $request['user_status'] !== 'active'
            ) {
                $pdo->rollBack();
                $error = 'Only active student or teacher accounts can be reset.';
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare(
                    "UPDATE password_reset_requests
                     SET status = 'rejected', reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP
                     WHERE id = ? AND status = 'pending'"
                );
                $stmt->execute([(int)$user['id'], $requestId]);

                if ($stmt->rowCount() !== 1) {
                    $pdo->rollBack();
                    $error = 'The request could not be rejected. Refresh and try again.';
                } else {
                    $pdo->commit();
                    $message = 'The password reset request was rejected.';
                }
            } else {
                $oneTimePassword = rtrim(
                    strtr(base64_encode(random_bytes(18)), '+/', '-_'),
                    '='
                );
                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET password_hash = ?, must_change_password = 1
                     WHERE id = ?
                       AND role IN ('student', 'teacher')
                       AND status = 'active'"
                );
                $stmt->execute([
                    password_hash($oneTimePassword, PASSWORD_DEFAULT),
                    (int)$request['user_id'],
                ]);

                if ($stmt->rowCount() !== 1) {
                    $pdo->rollBack();
                    $oneTimePassword = null;
                    $error = 'The account password could not be reset.';
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE password_reset_requests
                         SET status = 'approved', reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP
                         WHERE id = ? AND status = 'pending'"
                    );
                    $stmt->execute([(int)$user['id'], $requestId]);

                    if ($stmt->rowCount() !== 1) {
                        $pdo->rollBack();
                        $oneTimePassword = null;
                        $error = 'The request changed while it was being processed. Refresh and try again.';
                    } else {
                        $pdo->commit();
                        $message = 'Password reset complete. Share this one-time password with the verified account owner through a secure channel.';
                    }
                }
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $oneTimePassword = null;
            error_log('Admin password reset action failed: ' . $exception->getMessage());
            $error = 'The request could not be processed. Please refresh and try again.';
        }
    }
}

$requests = $pdo->query(
    "SELECT p.id, p.status, p.requested_at, p.reviewed_at,
            u.name, u.email, u.role, u.status AS user_status,
            s.student_number
     FROM password_reset_requests p
     INNER JOIN users u ON u.id = p.user_id
     LEFT JOIN students s ON s.user_id = u.id
     ORDER BY (p.status = 'pending') DESC, p.requested_at DESC
     LIMIT 50"
)->fetchAll();

require __DIR__ . '/headers.php';
?>

<div class="page-heading">
    <div>
        <h1 class="h3 fw-bold">Password Reset Requests</h1>
        <p class="text-muted mb-0">
            Verify each student or teacher through a trusted channel before approving a reset.
        </p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success" role="status"><?= h($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
<?php endif; ?>

<?php if ($oneTimePassword !== null): ?>
    <div class="alert alert-warning" role="alert">
        <strong>One-time password:</strong>
        <code><?= h($oneTimePassword) ?></code>
        <div class="mt-2">
            It is not stored in plaintext and will not be shown again. Give it only to the verified account owner.
        </div>
    </div>
<?php endif; ?>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Role</th>
                    <th>Requested</th>
                    <th>Status</th>
                    <th>Review</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td>
                            <strong><?= h($request['name']) ?></strong>
                            <div class="small text-muted"><?= h($request['email']) ?></div>
                            <?php if ($request['student_number']): ?>
                                <div class="small text-muted"><?= h($request['student_number']) ?></div>
                            <?php endif; ?>
                            <?php if ($request['user_status'] !== 'active'): ?>
                                <span class="badge bg-secondary">Account inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?= h(ucfirst($request['role'])) ?></td>
                        <td><?= h($request['requested_at']) ?></td>
                        <td>
                            <span class="badge <?= $request['status'] === 'pending' ? 'bg-warning text-dark' : ($request['status'] === 'approved' ? 'bg-success' : 'bg-secondary') ?>">
                                <?= h(ucfirst($request['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($request['status'] === 'pending'): ?>
                                <form method="POST" class="d-flex flex-wrap gap-2">
                                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                                    <?php if ($request['user_status'] === 'active'): ?>
                                        <button class="btn btn-sm btn-primary" name="action" value="reset">
                                            Verify &amp; reset
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-secondary" name="action" value="reject">
                                        Reject
                                    </button>
                                </form>
                            <?php elseif ($request['reviewed_at']): ?>
                                <span class="small text-muted"><?= h($request['reviewed_at']) ?></span>
                            <?php else: ?>
                                <span class="small text-muted">Not available</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$requests): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            No password reset requests have been submitted.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
