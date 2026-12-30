<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$form = [
    'student_number' => '',
    'name' => '',
    'email' => '',
    'department' => '',
    'year' => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($form as $field => $default) {
        $form[$field] = trim((string)($_POST[$field] ?? $default));
    }

    $studentNumber = $form['student_number'];
    $name = $form['name'];
    $email = strtolower($form['email']);
    $department = $form['department'];
    $year = filter_var($form['year'], FILTER_VALIDATE_INT);
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');

    if (
        $studentNumber === '' ||
        mb_strlen($studentNumber) > 50 ||
        $name === '' ||
        mb_strlen($name) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        mb_strlen($email) > 190 ||
        $department === '' ||
        mb_strlen($department) > 150 ||
        $year === false ||
        $year < 1 ||
        $year > 255
    ) {
        $error = 'Enter valid details for all required fields.';
    } elseif (strlen($password) < 8) {
        $error = 'Your password must contain at least 8 characters.';
    } elseif (!hash_equals($password, $passwordConfirmation)) {
        $error = 'The password confirmation does not match.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, role)
                 VALUES (?, ?, ?, 'student')"
            );
            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
            ]);
            $userId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO students
                    (user_id, student_number, name, email, department, year)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $studentNumber,
                $name,
                $email,
                $department,
                $year,
            ]);

            $pdo->commit();
            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23000') {
                $error = 'That email address or student ID is already registered.';
            } else {
                error_log('Student registration failed: ' . $e->getMessage());
                $error = 'Registration could not be completed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Student Registration';
require __DIR__ . '/headers.php';
?>

<div class="login-wrap">
    <div class="login-box">
        <h2>Create Student Account</h2>
        <p class="text-center text-muted mb-4">
            Register to access courses, grades, and your student dashboard.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

            <div class="mb-3">
                <label for="student_number" class="form-label">Student ID</label>
                <input
                    id="student_number"
                    type="text"
                    name="student_number"
                    class="form-control"
                    maxlength="50"
                    value="<?= h($form['student_number']) ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="name" class="form-label">Full Name</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    class="form-control"
                    maxlength="150"
                    value="<?= h($form['name']) ?>"
                    autocomplete="name"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    class="form-control"
                    maxlength="190"
                    value="<?= h($form['email']) ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="department" class="form-label">Department</label>
                <input
                    id="department"
                    type="text"
                    name="department"
                    class="form-control"
                    maxlength="150"
                    value="<?= h($form['department']) ?>"
                    placeholder="e.g. Computer Science"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="year" class="form-label">Academic Year</label>
                <input
                    id="year"
                    type="number"
                    name="year"
                    class="form-control"
                    min="1"
                    max="255"
                    value="<?= h($form['year']) ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control"
                    minlength="8"
                    autocomplete="new-password"
                    data-password-visibility
                    required
                >
            </div>

            <div class="mb-4">
                <label for="password_confirmation" class="form-label">Confirm Password</label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    class="form-control"
                    minlength="8"
                    autocomplete="new-password"
                    data-password-visibility
                    required
                >
            </div>

            <div class="form-check mb-4">
                <input
                    id="show_passwords"
                    type="checkbox"
                    class="form-check-input"
                    data-password-visibility-toggle
                    aria-controls="password password_confirmation"
                >
                <label for="show_passwords" class="form-check-label">
                    Show passwords
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Create Account
            </button>
        </form>

        <p class="text-center mt-4 mb-0">
            Already registered? <a href="login.php">Log in</a>
        </p>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
