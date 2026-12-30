<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/GradeScale.php';

require_login();

$user = current_user();
$role = $user['role'];
$pageTitle = 'Dashboard';

require __DIR__ . '/headers.php';

?>

<section class="hero mb-4">
    <div class="hero-content">
        <span class="hero-eyebrow">Arsi University · <?= h(ucfirst($role)) ?> portal</span>
        <h1 class="h2 fw-bold">Welcome back, <?= h($user['name']) ?></h1>
        <p class="mb-0">Here’s your academic workspace at a glance.</p>
    </div>
    <div class="hero-profile-wrap">
        <?php if ($profileImage): ?>
            <img
                src="<?= h($profileImage) ?>"
                class="hero-profile"
                alt="<?= h(ucfirst($role)) ?> profile"
            >
        <?php else: ?>
            <span class="hero-profile hero-profile-initial" aria-hidden="true">
                <?= h($profileInitial) ?>
            </span>
        <?php endif; ?>
    </div>
    <div class="hero-mark" aria-hidden="true">AU</div>
</section>

<?php if ($role === 'admin'): ?>

    <?php
    $students = (int) $pdo->query(
        "SELECT COUNT(*) FROM students WHERE status='active'"
    )->fetchColumn();

    $courses = (int) $pdo->query(
        "SELECT COUNT(*) FROM courses"
    )->fetchColumn();

    $teachers = (int) $pdo->query(
        "SELECT COUNT(*) FROM users
         WHERE role='teacher' AND status='active'"
    )->fetchColumn();

    $pendingPasswordResets = (int) $pdo->query(
        "SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'"
    )->fetchColumn();

    $enrollments = (int) $pdo->query(
        "SELECT COUNT(*) FROM enrollments"
    )->fetchColumn();

    $enrollmentStatus = [
        'requested' => 0,
        'pending' => 0,
        'active' => 0,
        'approved' => 0,
        'rejected' => 0,
    ];

    foreach ($pdo->query(
        'SELECT status, COUNT(*) AS total FROM enrollments GROUP BY status'
    )->fetchAll(PDO::FETCH_KEY_PAIR) as $status => $total) {
        if (array_key_exists($status, $enrollmentStatus)) {
            $enrollmentStatus[$status] = (int) $total;
        }
    }

    $activeEnrollments = $enrollmentStatus['active'] + $enrollmentStatus['approved'];
    $pendingEnrollments = $enrollmentStatus['requested'] + $enrollmentStatus['pending'];
    $rejectedEnrollments = $enrollmentStatus['rejected'];
    $activeShare = $enrollments > 0 ? $activeEnrollments / $enrollments * 100 : 0;
    $pendingShare = $enrollments > 0 ? $pendingEnrollments / $enrollments * 100 : 0;
    $rejectedShare = $enrollments > 0 ? $rejectedEnrollments / $enrollments * 100 : 0;
    ?>

    <div class="section-heading">
        <div>
            <span class="section-kicker">Overview</span>
            <h2 class="h4 mb-0">University snapshot</h2>
        </div>
        <a href="enrollments.php" class="text-link">Review requests <span aria-hidden="true">→</span></a>
    </div>

    <div class="stat-grid">
        <article class="stat-card stat-blue">
            <span class="stat-icon" aria-hidden="true">ST</span>
            <div>
                <span class="stat-label">Active students</span>
                <strong class="stat-value"><?= $students ?></strong>
            </div>
            <span class="stat-note">registered learners</span>
        </article>
        <article class="stat-card stat-violet">
            <span class="stat-icon" aria-hidden="true">CR</span>
            <div>
                <span class="stat-label">Courses</span>
                <strong class="stat-value"><?= $courses ?></strong>
            </div>
            <span class="stat-note">in the catalog</span>
        </article>
        <article class="stat-card stat-teal">
            <span class="stat-icon" aria-hidden="true">TC</span>
            <div>
                <span class="stat-label">Teachers</span>
                <strong class="stat-value"><?= $teachers ?></strong>
            </div>
            <span class="stat-note">active educators</span>
        </article>
        <article class="stat-card stat-amber">
            <span class="stat-icon" aria-hidden="true">EN</span>
            <div>
                <span class="stat-label">Enrollments</span>
                <strong class="stat-value"><?= $enrollments ?></strong>
            </div>
            <span class="stat-note"><?= $pendingEnrollments ?> awaiting review</span>
        </article>
    </div>

    <div class="dashboard-grid mt-4">
        <section class="surface-card chart-card">
            <div class="section-heading">
                <div>
                    <span class="section-kicker">Enrollment health</span>
                    <h2 class="h5 mb-0">Course access overview</h2>
                </div>
                <span class="chart-total"><?= $enrollments ?> total</span>
            </div>

            <div
                class="stacked-bar"
                role="img"
                aria-label="<?= $activeEnrollments ?> active, <?= $pendingEnrollments ?> awaiting review, <?= $rejectedEnrollments ?> rejected enrollments"
            >
                <span class="bar-active" style="width: <?= $activeShare ?>%"></span>
                <span class="bar-pending" style="width: <?= $pendingShare ?>%"></span>
                <span class="bar-rejected" style="width: <?= $rejectedShare ?>%"></span>
            </div>

            <div class="chart-legend">
                <div><span class="legend-dot dot-active"></span><span>Active</span><strong><?= $activeEnrollments ?></strong></div>
                <div><span class="legend-dot dot-pending"></span><span>Awaiting review</span><strong><?= $pendingEnrollments ?></strong></div>
                <div><span class="legend-dot dot-rejected"></span><span>Rejected</span><strong><?= $rejectedEnrollments ?></strong></div>
            </div>

            <p class="chart-caption mb-0">Enrollment statuses update as requests are reviewed.</p>
        </section>

        <section class="surface-card quick-actions">
            <span class="section-kicker">Get things done</span>
            <h2 class="h5 mb-3">Administration</h2>
            <a href="students.php" class="action-link">
                <span class="action-icon" aria-hidden="true">01</span>
                <span><strong>Manage students</strong><small>Register and update student records</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
            <a href="courses.php" class="action-link">
                <span class="action-icon" aria-hidden="true">02</span>
                <span><strong>Manage courses</strong><small>Update the course catalog and teachers</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
            <a href="teachers.php" class="action-link">
                <span class="action-icon" aria-hidden="true">03</span>
                <span><strong>Manage teachers</strong><small>Add teacher accounts and assign courses</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
            <a href="enrollments.php" class="action-link">
                <span class="action-icon" aria-hidden="true">04</span>
                <span><strong>Review enrollments</strong><small><?= $pendingEnrollments ?> requests need attention</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
            <a href="passwordResets.php" class="action-link">
                <span class="action-icon" aria-hidden="true">05</span>
                <span><strong>Password reset requests</strong><small><?= $pendingPasswordResets ?> pending student or teacher requests</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
        </section>
    </div>

<?php elseif ($role === 'student'): ?>

    <?php
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM enrollments
         WHERE student_id = ? AND status = 'active'"
    );
    $stmt->execute([$user['id']]);
    $activeCourses = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM enrollments
         WHERE student_id = ? AND status IN ('requested', 'pending')"
    );
    $stmt->execute([$user['id']]);
    $pendingRequests = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT c.credit_hours, g.score, g.letter
         FROM grades g
         INNER JOIN enrollments e ON e.id = g.enrollment_id
         INNER JOIN courses c ON c.id = e.course_id
         WHERE e.student_id = ? AND e.status = "active"'
    );
    $stmt->execute([$user['id']]);
    $gradeRows = $stmt->fetchAll();
    $gradedCredits = 0;
    $weightedScore = 0;
    $totalGradePoints = 0;

    foreach ($gradeRows as $gradeRow) {
        $credits = (int)$gradeRow['credit_hours'];
        if ($credits <= 0) {
            continue;
        }

        $gradedCredits += $credits;
        $weightedScore += $credits * (float)$gradeRow['score'];
        $totalGradePoints += $credits * GradeScale::pointsForLetter($gradeRow['letter']);
    }

    $averageScore = $gradedCredits > 0
        ? $weightedScore / $gradedCredits
        : null;
    $cgpa = $gradedCredits > 0
        ? $totalGradePoints / $gradedCredits
        : null;
    $gpaWidth = $cgpa === null
        ? 0
        : max(0, min(100, $cgpa / GradeScale::MAX_GRADE_POINTS * 100));
    ?>

    <div class="section-heading">
        <div>
            <span class="section-kicker">Your progress</span>
            <h2 class="h4 mb-0">Academic snapshot</h2>
        </div>
    </div>

    <div class="stat-grid student-stat-grid">
        <article class="stat-card stat-blue">
            <span class="stat-icon" aria-hidden="true">MY</span>
            <div><span class="stat-label">Active courses</span><strong class="stat-value"><?= $activeCourses ?></strong></div>
            <a class="stat-link" href="myCourses.php">View courses <span aria-hidden="true">→</span></a>
        </article>
        <article class="stat-card stat-amber">
            <span class="stat-icon" aria-hidden="true">RQ</span>
            <div><span class="stat-label">Pending requests</span><strong class="stat-value"><?= $pendingRequests ?></strong></div>
            <a class="stat-link" href="myCourses.php">Check status <span aria-hidden="true">→</span></a>
        </article>
        <article class="stat-card stat-teal">
            <span class="stat-icon" aria-hidden="true">GR</span>
            <div>
                <span class="stat-label">Cumulative GPA</span>
                <strong class="stat-value"><?= $cgpa === null ? '—' : number_format($cgpa, 2) ?></strong>
            </div>
            <a class="stat-link" href="myGrades.php">View grades <span aria-hidden="true">→</span></a>
        </article>
    </div>

    <div class="dashboard-grid mt-4">
        <section class="surface-card progress-card">
            <span class="section-kicker">Grade points</span>
            <h2 class="h5">Your cumulative GPA</h2>
            <?php if ($cgpa !== null): ?>
                <div class="progress-summary">
                    <strong><?= number_format($cgpa, 2) ?> / 4.00</strong>
                    <span>across <?= $gradedCredits ?> graded credit hours</span>
                </div>
                <div
                    class="progress-track"
                    role="img"
                    aria-label="Cumulative GPA: <?= number_format($cgpa, 2) ?> out of 4.00"
                >
                    <span style="width: <?= $gpaWidth ?>%"></span>
                </div>
                <p class="chart-caption mb-0">
                    Weighted average: <?= number_format($averageScore, 2) ?>%.
                    F counts as 0.00 points and its credits are included.
                </p>
            <?php else: ?>
                <p class="text-muted mb-0">Your progress chart will appear when grades are available.</p>
            <?php endif; ?>
        </section>

        <section class="surface-card quick-actions">
            <span class="section-kicker">Keep moving</span>
            <h2 class="h5 mb-3">Your learning</h2>
            <a href="myCourses.php" class="action-link">
                <span class="action-icon" aria-hidden="true">01</span>
                <span><strong>Explore courses</strong><small>Browse courses and enrollment status</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
            <a href="myGrades.php" class="action-link">
                <span class="action-icon" aria-hidden="true">02</span>
                <span><strong>Review grades</strong><small>See your recorded academic results</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
            <a href="contactTeachers.php" class="action-link">
                <span class="action-icon" aria-hidden="true">03</span>
                <span><strong>Contact your teachers</strong><small>View course instructors and message them by email</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
        </section>
    </div>

<?php elseif ($role === 'teacher'): ?>

    <?php
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM teacher_courses
         WHERE teacher_id = ?'
    );
    $stmt->execute([$user['id']]);
    $totalCourses = (int) $stmt->fetchColumn();
    ?>

    <div class="section-heading">
        <div>
            <span class="section-kicker">Teaching overview</span>
            <h2 class="h4 mb-0">Your course workspace</h2>
        </div>
    </div>

    <div class="dashboard-grid teacher-dashboard">
        <section class="stat-card stat-violet teacher-stat">
            <span class="stat-icon" aria-hidden="true">CR</span>
            <div>
                <span class="stat-label">Assigned courses</span>
                <strong class="stat-value"><?= $totalCourses ?></strong>
                <span class="stat-note">ready to manage</span>
            </div>
        </section>
        <section class="surface-card quick-actions">
            <span class="section-kicker">Teaching tools</span>
            <h2 class="h5 mb-3">Manage your classes</h2>
            <a href="teacherCourses.php" class="action-link">
                <span class="action-icon" aria-hidden="true">01</span>
                <span><strong>View assigned courses</strong><small>Open course rosters and student records</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
            <a href="contactAdmin.php" class="action-link">
                <span class="action-icon" aria-hidden="true">02</span>
                <span><strong>Contact administrator</strong><small>Call, text, or message the university administrator</small></span>
                <span class="action-arrow" aria-hidden="true">→</span>
            </a>
        </section>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
