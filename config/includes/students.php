
<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('admin');

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    // Register or update student
    if ($action === 'save') {

        $id = (int) ($_POST['id'] ?? 0);

        $studentNumber = trim($_POST['student_number'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $year = (int) ($_POST['year'] ?? 1);

        $password = $_POST['password'] ?? '';

        if (
            $studentNumber &&
            $name &&
            filter_var($email, FILTER_VALIDATE_EMAIL) &&
            $department &&
            $year > 0
        ) {

            try {

                if ($id > 0) {

                    // Update existing student
                    $stmt = $pdo->prepare(
                        'UPDATE students
                         SET student_number = ?,
                             name = ?,
                             email = ?,
                             department = ?,
                             year = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $studentNumber,
                        $name,
                        $email,
                        $department,
                        $year,
                        $id
                    ]);

                    $stmt = $pdo->prepare(
                        'UPDATE users u
                         JOIN students s ON s.user_id = u.id
                         SET u.name = ?, u.email = ?
                         WHERE s.id = ?'
                    );

                    $stmt->execute([$name, $email, $id]);

                } else {

                    // Create student login account
                    if (strlen($password) < 8) {

                        throw new Exception(
                            'Student password must contain at least 8 characters.'
                        );

                    }

                    $pdo->beginTransaction();

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $pdo->prepare(
                        "INSERT INTO users
                         (name, email, password_hash, role)
                         VALUES (?, ?, ?, 'student')"
                    );

                    $stmt->execute([
                        $name,
                        $email,
                        $hashedPassword
                    ]);

                    $userId = $pdo->lastInsertId();

                    // Save student information
                    $stmt = $pdo->prepare(
                        'INSERT INTO students
                         (user_id, student_number, name,
                          email, department, year)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );

                    $stmt->execute([
                        $userId,
                        $studentNumber,
                        $name,
                        $email,
                        $department,
                        $year
                    ]);

                    $pdo->commit();

                }

                $message = 'Student record saved successfully.';

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = 'Unable to save student. Check that the student ID and email are unique.';

            }

        } else {

            $error = 'Please complete all required fields correctly.';

        }

    }

    // Deactivate student
    elseif ($action === 'deactivate') {

        $id = (int) $_POST['id'];

        $stmt = $pdo->prepare(
            "UPDATE users u
             JOIN students s ON s.user_id = u.id
             SET u.status = 'inactive',
                 s.status = 'inactive'
             WHERE s.id = ?"
        );

        $stmt->execute([$id]);

        $message = 'Student deactivated successfully.';

    }

}

// Search functionality
$search = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM students';
$params = [];

if ($search !== '') {

    $sql .= ' WHERE name LIKE ?
              OR student_number LIKE ?
              OR email LIKE ?';

    $keyword = "%$search%";

    $params = [$keyword, $keyword, $keyword];

}

$sql .= ' ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$students = $stmt->fetchAll();

// Get student for editing
$editStudent = null;

if (isset($_GET['edit'])) {

    $stmt = $pdo->prepare(
        'SELECT * FROM students WHERE id = ?'
    );

    $stmt->execute([(int) $_GET['edit']]);

    $editStudent = $stmt->fetch();

}

$pageTitle = 'Student Management';

require __DIR__ . '/headers.php';

?>

<div class="page-heading">

    <div>

        <h1 class="h3 fw-bold">Student Management</h1>

        <p class="text-muted">
            Register and manage university student records.
        </p>

    </div>

</div>

<?php if ($message): ?>

    <div class="alert alert-success">
        <?= h($message) ?>
    </div>

<?php endif; ?>

<?php if ($error): ?>

    <div class="alert alert-danger">
        <?= h($error) ?>
    </div>

<?php endif; ?>


<div class="row g-4">

    <!-- Student registration form -->

    <div class="col-lg-4">

        <div class="card p-4">

            <h4 class="h5 mb-3">

                <?= $editStudent ? 'Update Student' : 'Register Student' ?>

            </h4>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= h(csrf_token()) ?>"
                >

                <input type="hidden" name="action" value="save">

                <input
                    type="hidden"
                    name="id"
                    value="<?= h((string)($editStudent['id'] ?? '')) ?>"
                >

                <div class="mb-3">

                    <label class="form-label">Student ID</label>

                    <input
                        type="text"
                        name="student_number"
                        class="form-control"
                        value="<?= h($editStudent['student_number'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="mb-3">

                    <label class="form-label">Full Name</label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        value="<?= h($editStudent['name'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="mb-3">

                    <label class="form-label">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="<?= h($editStudent['email'] ?? '') ?>"
                        required
                    >

                </div>

                <?php if (!$editStudent): ?>

                    <div class="mb-3">

                        <label class="form-label">Initial Password</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            minlength="8"
                            required
                        >

                    </div>

                <?php endif; ?>

                <div class="mb-3">

                    <label class="form-label">Department</label>

                    <input
                        type="text"
                        name="department"
                        class="form-control"
                        value="<?= h($editStudent['department'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="mb-3">

                    <label class="form-label">Academic Year</label>

                    <input
                        type="number"
                        name="year"
                        class="form-control"
                        min="1"
                        value="<?= h((string)($editStudent['year'] ?? 1)) ?>"
                        required
                    >

                </div>

                <button class="btn btn-primary w-100">

                    Save Student

                </button>

                <?php if ($editStudent): ?>

                    <a href="students.php"
                       class="btn btn-outline-secondary w-100 mt-2">

                        Cancel

                    </a>

                <?php endif; ?>

            </form>

        </div>

    </div>


    <!-- Student records table -->

    <div class="col-lg-8">

        <div class="card p-3">

            <h4 class="h5 mb-3">Registered Students</h4>

            <form method="GET" class="d-flex gap-2 mb-3">

                <input
                    type="text"
                    name="q"
                    class="form-control"
                    placeholder="Search student..."
                    value="<?= h($search) ?>"
                    aria-label="Search students"
                    data-table-filter="students-table"
                >

                <button class="btn btn-outline-primary">

                    Search

                </button>

            </form>

            <div class="table-responsive">

                <table class="table align-middle" id="students-table">

                    <thead>

                        <tr>

                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Year</th>
                            <th>Status</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($students as $student): ?>

                            <tr>

                                <td>
                                    <?= h($student['student_number']) ?>
                                </td>

                                <td>

                                    <?= h($student['name']) ?>

                                    <div class="small text-muted">

                                        <?= h($student['email']) ?>

                                    </div>

                                </td>

                                <td>
                                    <?= h($student['department']) ?>
                                </td>

                                <td>
                                    <?= h((string)$student['year']) ?>
                                </td>

                                <td>

                                    <?= h($student['status']) ?>

                                </td>

                                <td>

                                    <a
                                        href="?edit=<?= $student['id'] ?>"
                                        class="btn btn-sm btn-outline-primary">

                                        Edit

                                    </a>

                                    <?php if ($student['status'] === 'active'): ?>

                                        <form method="POST" class="d-inline">

                                            <input
                                                type="hidden"
                                                name="csrf"
                                                value="<?= h(csrf_token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="deactivate"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= $student['id'] ?>"
                                            >

                                            <button
                                                class="btn btn-sm btn-outline-danger"
                                                data-confirm="Deactivate this student?">

                                                Deactivate

                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$students): ?>

                            <tr>

                                <td colspan="6" class="text-center" data-filter-empty>

                                    No student records found.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php require __DIR__ . '/footer.php'; ?>
