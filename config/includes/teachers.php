<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('admin');

$message = '';
$error = '';
$form = [
    'name' => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['name'] = trim((string)($_POST['name'] ?? ''));
    $form['email'] = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');

    if (
        $form['name'] === '' ||
        mb_strlen($form['name']) > 150 ||
        !filter_var($form['email'], FILTER_VALIDATE_EMAIL) ||
        mb_strlen($form['email']) > 190
    ) {
        $error = 'Enter a valid teacher name and email address.';
    } elseif (strlen($password) < 8) {
        $error = 'The password must contain at least 8 characters.';
    } elseif (!hash_equals($password, $passwordConfirmation)) {
        $error = 'The password confirmation does not match.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, role)
                 VALUES (?, ?, ?, 'teacher')"
            );
            $stmt->execute([
                $form['name'],
                $form['email'],
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            $message = 'Teacher account created. Assign courses from Course Management.';
            $form = ['name' => '', 'email' => ''];
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'That email address is already used by an account.';
            } else {
                error_log('Teacher account creation failed: ' . $exception->getMessage());
                $error = 'The teacher account could not be created. Please try again.';
            }
        }
    }
}

$teachers = $pdo->query(
    "SELECT u.id, u.name, u.email, u.status,
            COUNT(DISTINCT tc.course_id) AS assigned_courses
     FROM users u
     LEFT JOIN teacher_courses tc ON tc.teacher_id = u.id
     WHERE u.role = 'teacher'
     GROUP BY u.id, u.name, u.email, u.status
     ORDER BY u.status, u.name"
)->fetchAll();

$pageTitle = 'Teacher Management';
require __DIR__ . '/headers.php';
?>

<div class="page-heading">
    <div>
        <h1 class="h3 fw-bold">Teacher Management</h1>
        <p class="text-muted">Create teacher accounts, then assign them to courses.</p>
    </div>
    <a href="courses.php" class="btn btn-outline-primary">Course Management</a>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <section class="col-lg-4">
        <div class="card p-4">
            <h2 class="h5 mb-3">Add a teacher</h2>
            <form method="POST">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <div class="mb-3">
                    <label for="name" class="form-label">Full name</label>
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
                    <label for="email" class="form-label">Email address</label>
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
                    <label for="password" class="form-label">Temporary password</label>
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

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">Confirm password</label>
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

                <div class="form-check mb-3">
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
                    Create teacher account
                </button>
                <p class="form-text mb-0 mt-3">
                    Share the temporary password with the teacher securely.
                </p>
            </form>
        </div>
    </section>

    <section class="col-lg-8">
        <div class="card p-3">
            <h2 class="h5 mb-3">Teachers</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Assigned courses</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                            <tr>
                                <td><?= h($teacher['name']) ?></td>
                                <td><?= h($teacher['email']) ?></td>
                                <td>
                                    <span class="badge <?= $teacher['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= h(ucfirst($teacher['status'])) ?>
                                    </span>
                                </td>
                                <td><?= (int)$teacher['assigned_courses'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$teachers): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    No teacher accounts have been created.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<?php require __DIR__ . '/footer.php'; ?>
