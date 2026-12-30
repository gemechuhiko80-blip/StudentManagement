
<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$registered = isset($_GET['registered']) && $_GET['registered'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        'SELECT id, name, email, password_hash, role, status,
                profile_image, must_change_password
         FROM users
         WHERE email = ?
         LIMIT 1'
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if (
        $user &&
        $user['status'] === 'active' &&
        password_verify($password, $user['password_hash'])
    ) {

        session_regenerate_id(true);

        unset($user['password_hash']);
        unset($user['status']);

        $_SESSION['user'] = $user;

        header(
            !empty($user['must_change_password'])
                ? 'Location: changePassword.php'
                : 'Location: dashboard.php'
        );
        exit;

    } else {

        $error = 'Invalid email or password.';

    }
}

$pageTitle = 'Login';

require __DIR__ . '/headers.php';

?>

<div class="login-wrap">

    <div class="card p-4 p-md-5">

        <div class="text-center mb-4">

            <h2 class="fw-bold text-primary">

                Student Management System

            </h2>

            <p class="text-muted">

                Welcome! Please login to your account.

            </p>

        </div>

        <?php if ($error): ?>

            <div class="alert alert-danger">

                <?= h($error) ?>

            </div>

        <?php endif; ?>

        <?php if ($registered): ?>

            <div class="alert alert-success">

                Registration complete. You can now log in.

            </div>

        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf"
                value="<?= h(csrf_token()) ?>"
            >

            <div class="mb-3">

                <label class="form-label">

                    Email Address

                </label>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    placeholder="Enter your email"
                    required
                >

            </div>

            <div class="mb-4">

                <label class="form-label">

                    Password

                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Enter your password"
                    required
                >

            </div>

            <button
                type="submit"
                class="btn btn-primary w-100">

                Login

            </button>

        </form>

        <p class="text-center mt-3 mb-0">
            <a href="forgotPassword.php">Forgot your password?</a>
        </p>

        <p class="text-center mt-4 mb-0">

            New student? <a href="register.php">Create an account</a>

        </p>

        <p class="text-center text-muted small mt-4">

            Arsi University Student Management System

        </p>

    </div>

</div>

<?php require __DIR__ . '/footer.php'; ?>
