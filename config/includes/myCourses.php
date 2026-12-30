
<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('student');

$user = current_user();

$message = '';
$error = '';

// Handle enrollment request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $courseId = (int) ($_POST['course_id'] ?? 0);

    try {

        // Check whether the student already has an enrollment
        $stmt = $pdo->prepare(
            'SELECT id, status
             FROM enrollments
             WHERE student_id = ?
             AND course_id = ?'
        );

        $stmt->execute([$user['id'], $courseId]);

        $existing = $stmt->fetch();

        if ($existing) {

            $error = 'You have already submitted an enrollment request for this course.';

        } else {

            // Submit a new enrollment request
            $stmt = $pdo->prepare(
                "INSERT INTO enrollments
                 (student_id, course_id, date, status)
                 VALUES (?, ?, CURDATE(), 'requested')"
            );

            $stmt->execute([$user['id'], $courseId]);

            $message = 'Your enrollment request was submitted successfully.';

        }

    } catch (PDOException $e) {

        $error = 'Unable to submit your enrollment request.';

    }
}

// Retrieve available courses and enrollment information
$stmt = $pdo->prepare(
    'SELECT
        c.id,
        c.code,
        c.title,
        c.credit_hours,
        u.name AS teacher_name,
        e.status AS enrollment_status

     FROM courses c

     LEFT JOIN users u
        ON c.teacher_id = u.id

     LEFT JOIN enrollments e
        ON e.course_id = c.id
        AND e.student_id = ?

     ORDER BY c.code'
);

$stmt->execute([$user['id']]);

$courses = $stmt->fetchAll();

$pageTitle = 'My Courses';

require __DIR__ . '/headers.php';

?>

<h1 class="h3 fw-bold mb-2">My Courses</h1>

<p class="text-muted mb-4">
    Browse available courses and manage your enrollment requests.
</p>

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


<div class="card p-3">

    <input
        type="search"
        class="form-control mb-3"
        placeholder="Search courses..."
        aria-label="Search courses"
        data-table-filter="my-courses-table"
    >

    <div class="table-responsive">

        <table class="table table-hover align-middle" id="my-courses-table">

            <thead>

                <tr>
                    <th>Course Code</th>
                    <th>Course Title</th>
                    <th>Credit Hours</th>
                    <th>Teacher</th>
                    <th>Enrollment Status</th>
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

                            <?php if ($course['enrollment_status']): ?>

                                <span class="badge bg-info text-dark">

                                    <?= h(ucfirst($course['enrollment_status'])) ?>

                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary">
                                    Not enrolled
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <?php if (!$course['enrollment_status']): ?>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= h(csrf_token()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="course_id"
                                        value="<?= (int)$course['id'] ?>"
                                    >

                                    <button class="btn btn-sm btn-primary">

                                        Enroll

                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="text-muted small">
                                    Request submitted
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$courses): ?>

                    <tr>
                        <td colspan="6" class="text-center" data-filter-empty>
                            No courses are currently available.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php require __DIR__ . '/footer.php'; ?>
