
<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('teacher');

$user = current_user();

// Retrieve assigned courses
$stmt = $pdo->prepare(
    'SELECT
        c.id,
        c.code,
        c.title,
        c.credit_hours,
        COUNT(
            CASE WHEN e.status = "active" THEN e.id END
        ) AS total_students

     FROM teacher_courses tc

     INNER JOIN courses c
        ON tc.course_id = c.id

     LEFT JOIN enrollments e
        ON e.course_id = c.id

     WHERE tc.teacher_id = ?

     GROUP BY
        c.id,
        c.code,
        c.title,
        c.credit_hours

     ORDER BY c.code'
);

$stmt->execute([$user['id']]);

$courses = $stmt->fetchAll();

$pageTitle = 'Teacher Courses';

require __DIR__ . '/headers.php';

?>

<h1 class="h3 fw-bold mb-2">My Assigned Courses</h1>

<p class="text-muted mb-4">

    Welcome, <?= h($user['name']) ?>.
    Manage your assigned courses and student records.

</p>


<div class="row g-3">

    <?php foreach ($courses as $course): ?>

        <div class="col-md-6 col-lg-4">

            <div class="card p-4 h-100">

                <span class="badge bg-primary mb-3">

                    <?= h($course['code']) ?>

                </span>

                <h4 class="h5">

                    <?= h($course['title']) ?>

                </h4>

                <p class="text-muted">

                    Credit Hours:

                    <?= h((string)$course['credit_hours']) ?>

                </p>

                <p>

                    Enrolled Students:

                    <strong>
                        <?= (int)$course['total_students'] ?>
                    </strong>

                </p>

                <a
                    href="courseRouter.php?id=<?= (int)$course['id'] ?>"
                    class="btn btn-primary mt-auto">

                    Manage Students

                </a>

            </div>

        </div>

    <?php endforeach; ?>

    <?php if (!$courses): ?>

        <div class="col-12">

            <div class="alert alert-info">

                No courses have been assigned to your account yet.

            </div>

        </div>

    <?php endif; ?>

</div>


<?php require __DIR__ . '/footer.php'; ?>
