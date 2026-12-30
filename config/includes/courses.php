
<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('admin');

$message = '';
$error = '';

// Process course form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);

    $code = trim($_POST['code'] ?? '');
    $title = trim($_POST['title'] ?? '');

    $creditHours = (int) ($_POST['credit_hours'] ?? 0);

    $teacherId = (int) ($_POST['teacher_id'] ?? 0);

    if ($code && $title && $creditHours > 0) {

        try {
            $pdo->beginTransaction();

            if ($id > 0) {

                // Update course
                $stmt = $pdo->prepare(
                    'UPDATE courses
                     SET code = ?,
                         title = ?,
                         credit_hours = ?,
                         teacher_id = ?
                     WHERE id = ?'
                );

                $stmt->execute([
                    $code,
                    $title,
                    $creditHours,
                    $teacherId ?: null,
                    $id
                ]);

                $message = 'Course updated successfully.';

            } else {

                // Insert new course
                $stmt = $pdo->prepare(
                    'INSERT INTO courses
                     (code, title, credit_hours, teacher_id)
                     VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $code,
                    $title,
                    $creditHours,
                    $teacherId ?: null
                ]);

                $message = 'Course added successfully.';

            }

            // Keep teacher access synchronized with the course assignment.
            $courseId = $id ?: (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare(
                'DELETE FROM teacher_courses WHERE course_id = ?'
            );
            $stmt->execute([$courseId]);

            if ($teacherId > 0) {
                $stmt = $pdo->prepare(
                    'INSERT INTO teacher_courses (teacher_id, course_id)
                     VALUES (?, ?)'
                );
                $stmt->execute([$teacherId, $courseId]);
            }

            $pdo->commit();

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Unable to save course. Check whether the course code already exists.';

        }

    } else {

        $error = 'Please complete all required course fields.';

    }

}

// Get teachers
$teachers = $pdo->query(
    "SELECT id, name
     FROM users
     WHERE role = 'teacher'
     AND status = 'active'
     ORDER BY name"
)->fetchAll();

// Get courses
$courses = $pdo->query(
    'SELECT c.*, u.name AS teacher_name
     FROM courses c
     LEFT JOIN users u ON c.teacher_id = u.id
     ORDER BY c.code'
)->fetchAll();

// Get course for editing
$editCourse = null;

if (isset($_GET['edit'])) {

    $stmt = $pdo->prepare(
        'SELECT * FROM courses WHERE id = ?'
    );

    $stmt->execute([(int)$_GET['edit']]);

    $editCourse = $stmt->fetch();

}

$pageTitle = 'Course Management';

require __DIR__ . '/headers.php';

?>

<div class="page-heading">

    <div>

        <h1 class="h3 fw-bold">Course Management</h1>

        <p class="text-muted">

            Manage courses and assign teachers.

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

    <!-- Course form -->

    <div class="col-lg-4">

        <div class="card p-4">

            <h4 class="h5 mb-3">

                <?= $editCourse ? 'Update Course' : 'Add New Course' ?>

            </h4>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= h(csrf_token()) ?>"
                >

                <input type="hidden" name="id"
                       value="<?= h((string)($editCourse['id'] ?? '')) ?>">

                <div class="mb-3">

                    <label class="form-label">Course Code</label>

                    <input
                        type="text"
                        name="code"
                        class="form-control"
                        value="<?= h($editCourse['code'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="mb-3">

                    <label class="form-label">Course Title</label>

                    <input
                        type="text"
                        name="title"
                        class="form-control"
                        value="<?= h($editCourse['title'] ?? '') ?>"
                        required
                    >

                </div>

                <div class="mb-3">

                    <label class="form-label">Credit Hours</label>

                    <input
                        type="number"
                        name="credit_hours"
                        class="form-control"
                        min="1"
                        value="<?= h((string)($editCourse['credit_hours'] ?? 3)) ?>"
                        required
                    >

                </div>

                <div class="mb-3">

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label for="teacher_id" class="form-label mb-0">Assign Teacher</label>
                        <a href="teachers.php" class="small fw-semibold">Add teacher</a>
                    </div>

                    <select id="teacher_id" name="teacher_id" class="form-select">

                        <option value="">

                            Select Teacher

                        </option>

                        <?php foreach ($teachers as $teacher): ?>

                            <option
                                value="<?= $teacher['id'] ?>"
                                <?= ($editCourse['teacher_id'] ?? '') == $teacher['id']
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= h($teacher['name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <button class="btn btn-primary w-100">

                    Save Course

                </button>

                <?php if ($editCourse): ?>

                    <a href="courses.php"
                       class="btn btn-outline-secondary w-100 mt-2">

                        Cancel

                    </a>

                <?php endif; ?>

            </form>

        </div>

    </div>


    <!-- Course list -->

    <div class="col-lg-8">

        <div class="card p-3">

            <h4 class="h5 mb-3">Available Courses</h4>

            <input
                type="search"
                class="form-control mb-3"
                placeholder="Search courses..."
                aria-label="Search courses"
                data-table-filter="courses-table"
            >

            <div class="table-responsive">

                <table class="table align-middle" id="courses-table">

                    <thead>

                        <tr>

                            <th>Code</th>
                            <th>Course Title</th>
                            <th>Credits</th>
                            <th>Teacher</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($courses as $course): ?>

                            <tr>

                                <td><?= h($course['code']) ?></td>

                                <td><?= h($course['title']) ?></td>

                                <td><?= h((string)$course['credit_hours']) ?></td>

                                <td>

                                    <?= h($course['teacher_name'] ?? 'Not assigned') ?>

                                </td>

                                <td>

                                    <a
                                        href="?edit=<?= $course['id'] ?>"
                                        class="btn btn-sm btn-outline-primary">

                                        Edit

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$courses): ?>

                            <tr>

                                <td colspan="5" class="text-center" data-filter-empty>

                                    No courses registered yet.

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
