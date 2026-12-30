<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

$pageTitle = 'Password Recovery';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim((string)($_POST['email'] ?? '')));

    if (filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 190) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT id
                 FROM users
                 WHERE email = ?
                   AND role IN ('student', 'teacher')
                   AND status = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute([$email]);
            $userId = $stmt->fetchColumn();

            if ($userId !== false) {
                $stmt = $pdo->prepare(
                    "SELECT id
                     FROM password_reset_requests
                     WHERE user_id = ? AND status = 'pending'
                     LIMIT 1"
                );
                $stmt->execute([(int)$userId]);

                if ($stmt->fetchColumn() === false) {
                    $stmt = $pdo->prepare(
                        "INSERT INTO password_reset_requests (user_id, status)
                         VALUES (?, 'pending')"
                    );
                    $stmt->execute([(int)$userId]);
                }
            }

            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Password recovery request failed: ' . $exception->getMessage());
            $error = 'Your request could not be submitted. Please contact the administrator.';
        }
    }

    if ($error === '') {
        header('Location: forgotPassword.php?submitted=1');
        exit;
    }
}

$submitted = isset($_GET['submitted']) && $_GET['submitted'] === '1';

require __DIR__ . '/headers.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <section class="card p-4 p-md-5">
            <h1 class="h3 fw-bold">Forgot your password?</h1>
            <p class="text-muted">
                Submit the email address on your student or teacher account. An administrator will verify your identity and review the request.
            </p>

            <?php if ($submitted): ?>
                <div class="alert alert-success" role="status">
                    If an active student or teacher account matches that email, a reset request is now available for administrator review.
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <div class="mb-3">
                    <label for="email" class="form-label">Account email address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        class="form-control"
                        maxlength="190"
                        autocomplete="email"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Submit reset request
                </button>
            </form>

            <p class="text-center mb-0 mt-4">
                <a href="login.php">Back to login</a>
            </p>
        </section>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
