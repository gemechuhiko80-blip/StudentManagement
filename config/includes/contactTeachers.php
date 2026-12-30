<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('student');

$user = current_user();
$stmt = $pdo->prepare(
    "SELECT
        teacher.id,
        teacher.name,
        teacher.email,
        GROUP_CONCAT(
            DISTINCT CONCAT(c.code, ' - ', c.title)
            ORDER BY c.code
            SEPARATOR ', '
        ) AS course_list
     FROM enrollments e
     INNER JOIN courses c ON c.id = e.course_id
     INNER JOIN teacher_courses tc ON tc.course_id = c.id
     INNER JOIN users teacher
        ON teacher.id = tc.teacher_id
        AND teacher.role = 'teacher'
        AND teacher.status = 'active'
     WHERE e.student_id = ?
       AND e.status = 'active'
     GROUP BY teacher.id, teacher.name, teacher.email
     ORDER BY teacher.name"
);
$stmt->execute([(int)$user['id']]);
$teachers = $stmt->fetchAll();

$pageTitle = 'Contact Teachers';
require __DIR__ . '/headers.php';
?>

<div class="page-heading">
    <div>
        <h1 class="h3 fw-bold">Contact Your Teachers</h1>
        <p class="text-muted mb-0">
            Contact instructors assigned to your active courses.
        </p>
    </div>
</div>

<?php if ($teachers): ?>
    <div class="row g-3">
        <?php foreach ($teachers as $teacher): ?>
            <div class="col-md-6">
                <section class="surface-card p-4 h-100">
                    <span class="section-kicker">Course instructor</span>
                    <h2 class="h5 mb-2"><?= h($teacher['name']) ?></h2>
                    <p
                        class="admin-presence"
                        data-admin-presence
                        data-presence-role="teacher"
                        data-presence-id="<?= (int)$teacher['id'] ?>"
                        data-status="checking"
                        role="status"
                        aria-live="polite"
                    >
                        <span class="admin-presence-dot" aria-hidden="true"></span>
                        <span data-presence-label>Checking availability…</span>
                    </p>
                    <p class="small text-muted mb-2">Your course(s)</p>
                    <p><?= h($teacher['course_list']) ?></p>
                    <a class="btn btn-primary" href="mailto:<?= h($teacher['email']) ?>">
                        Email <?= h($teacher['name']) ?>
                    </a>
                    <p class="form-text mb-0 mt-3">
                        Email is the contact method currently on file for this teacher.
                    </p>
                </section>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        No teachers are assigned to your active course enrollments yet.
    </div>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
