<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('admin');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $enrollmentId = filter_input(INPUT_POST, 'enrollment_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'] ?? '';
    $status = [
        'approve' => 'active',
        'reject' => 'rejected',
    ][$action] ?? null;

    if (!$enrollmentId || !$status) {
        $error = 'Invalid enrollment action.';
    } else {
        $stmt = $pdo->prepare(
            "UPDATE enrollments
             SET status = ?
             WHERE id = ?
               AND status IN ('requested', 'pending')"
        );
        $stmt->execute([$status, $enrollmentId]);

        if ($stmt->rowCount() === 1) {
            $message = $status === 'active'
                ? 'Enrollment approved. The student can now access this course.'
                : 'Enrollment request rejected.';
        } else {
            $error = 'This request is no longer awaiting review.';
        }
    }
}

$stmt = $pdo->query(
    "SELECT
        e.id,
        e.date,
        e.status,
        s.student_number,
        s.name AS student_name,
        s.email AS student_email,
        c.code AS course_code,
        c.title AS course_title
     FROM enrollments e
     INNER JOIN students s ON s.user_id = e.student_id
     INNER JOIN courses c ON c.id = e.course_id
     ORDER BY
        CASE WHEN e.status IN ('requested', 'pending') THEN 0 ELSE 1 END,
        e.created_at DESC"
);
$enrollments = $stmt->fetchAll();

$pageTitle = 'Enrollment Requests';
require __DIR__ . '/headers.php';
?>

<div class="page-heading">
    <div>
        <h1 class="h3 fw-bold">Enrollment Requests</h1>
        <p class="text-muted mb-0">Review student requests and manage course access.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="card p-3">
    <input
        type="search"
        class="form-control mb-3"
        placeholder="Search enrollment requests..."
        aria-label="Search enrollment requests"
        data-table-filter="enrollments-table"
    >
    <div class="table-responsive">
        <table class="table table-hover align-middle" id="enrollments-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Requested</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($enrollments as $enrollment): ?>
                    <tr>
                        <td>
                            <strong><?= h($enrollment['student_name']) ?></strong>
                            <div class="small text-muted">
                                <?= h($enrollment['student_number']) ?> ·
                                <?= h($enrollment['student_email']) ?>
                            </div>
                        </td>
                        <td>
                            <strong><?= h($enrollment['course_code']) ?></strong>
                            <div class="small text-muted"><?= h($enrollment['course_title']) ?></div>
                        </td>
                        <td><?= h($enrollment['date']) ?></td>
                        <td>
                            <?php
                            $badgeClass = match ($enrollment['status']) {
                                'active', 'approved' => 'bg-success',
                                'rejected' => 'bg-danger',
                                default => 'bg-warning text-dark',
                            };
                            ?>
                            <span class="badge <?= h($badgeClass) ?>">
                                <?= h(ucfirst($enrollment['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if (in_array($enrollment['status'], ['requested', 'pending'], true)): ?>
                                <div class="d-flex gap-2">
                                    <?php foreach (['approve' => 'Approve', 'reject' => 'Reject'] as $action => $label): ?>
                                        <form method="POST">
                                            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                                            <input type="hidden" name="enrollment_id" value="<?= (int)$enrollment['id'] ?>">
                                            <input type="hidden" name="action" value="<?= h($action) ?>">
                                            <button
                                                class="btn btn-sm <?= $action === 'approve' ? 'btn-success' : 'btn-outline-danger' ?>"
                                                data-confirm="<?= $action === 'approve'
                                                    ? 'Approve this course enrollment?'
                                                    : 'Reject this course enrollment?' ?>">
                                                <?= h($label) ?>
                                            </button>
                                        </form>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">Reviewed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$enrollments): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4" data-filter-empty>
                            No enrollment requests have been submitted yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
