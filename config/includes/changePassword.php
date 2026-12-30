<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_login(true);

$user = current_user();
if (!in_array($user['role'], ['student', 'teacher'], true)) {
    http_response_code(403);
    exit('Access denied.');
}

if (empty($user['must_change_password'])) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Set a New Password';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $password = (string)($_POST['password'] ?? '');
    $confirmation = (string)($_POST['password_confirmation'] ?? '');

    if (strlen($password) < 8) {
        $error = 'Choose a password with at least 8 characters.';
    } elseif (!hash_equals($password, $confirmation)) {
        $error = 'The password confirmation does not match.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "UPDATE users
                 SET password_hash = ?, must_change_password = 0
                 WHERE id = ?
                   AND role IN ('student', 'teacher')
                   AND status = 'active'
                   AND must_change_password = 1"
            );
            $stmt->execute([
                password_hash($password, PASSWORD_DEFAULT),
                (int)$user['id'],
            ]);

            if ($stmt->rowCount() !== 1) {
                $error = 'Your password could not be updated. Please request a new reset.';
            } else {
                $_SESSION['user']['must_change_password'] = 0;
                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $exception) {
            error_log('Required password change failed: ' . $exception->getMessage());
            $error = 'Your password could not be updated. Please try again.';
        }
    }
}

require __DIR__ . '/headers.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <section class="card p-4 p-md-5">
            <h1 class="h3 fw-bold">Set a new password</h1>
            <p class="text-muted">
                For your security, choose a new password before continuing to your account.
            </p>

            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <div class="mb-3">
                    <label for="password" class="form-label">New password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">Confirm new password</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        class="form-control"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Save new password
                </button>
            </form>
        </section>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
