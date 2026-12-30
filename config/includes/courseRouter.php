
<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/GradeScale.php';

require_role('teacher');

$user = current_user();

$courseId = (int)($_GET['id'] ?? 0);

$message = '';
$error = '';
$semesterLabel = isset($_POST['semester']) && is_string($_POST['semester'])
    ? trim($_POST['semester'])
    : '';

// Verify that this course belongs to the logged-in teacher
$stmt = $pdo->prepare(
    'SELECT c.*
     FROM courses c
     INNER JOIN teacher_courses tc
        ON tc.course_id = c.id
     WHERE c.id = ?
     AND tc.teacher_id = ?'
);

$stmt->execute([$courseId, $user['id']]);

$course = $stmt->fetch();

if (!$course) {

    http_response_code(403);

    exit('Course not found or access denied.');

}


// Process attendance and grade submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);

    // Confirm that the enrollment belongs to this course
    $stmt = $pdo->prepare(
        'SELECT id
         FROM enrollments
         WHERE id = ?
         AND course_id = ?
         AND status = "active"'
    );

    $stmt->execute([$enrollmentId, $courseId]);

    $validEnrollment = $stmt->fetch();

    if (!$validEnrollment) {

        $error = 'Invalid student enrollment.';

    } elseif ($action === 'attendance') {

        $attendance = $_POST['attendance'] ?? '';

        $allowedAttendance = [
            'present',
            'absent',
            'late'
        ];

        if (in_array($attendance, $allowedAttendance, true)) {

            try {

                $stmt = $pdo->prepare(
                    'INSERT INTO attendance
                     (enrollment_id, attendance_date,
                      status, recorded_by)
                     VALUES (?, CURDATE(), ?, ?)

                     ON DUPLICATE KEY UPDATE
                     status = VALUES(status),
                     recorded_by = VALUES(recorded_by)'
                );

                $stmt->execute([
                    $enrollmentId,
                    $attendance,
                    $user['id']
                ]);

                $message = 'Attendance recorded successfully.';

            } catch (PDOException $e) {

                $error = 'Unable to save attendance.';

            }

        } else {

            $error = 'Invalid attendance selection.';

        }

    } elseif ($action === 'grade') {

        if ($semesterLabel === '' || mb_strlen($semesterLabel) > 80) {
            $error = 'Enter the semester or academic term (up to 80 characters) before saving grades.';
        }

        $score = filter_var(
            $_POST['score'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if (
            $error === '' &&
            $score !== false &&
            $score >= 0 &&
            $score <= 100
        ) {

            $letter = GradeScale::letterForScore((float)$score);

            try {

                $stmt = $pdo->prepare(
                    'INSERT INTO grades
                     (enrollment_id, score, letter, semester)
                     VALUES (?, ?, ?, ?)

                     ON DUPLICATE KEY UPDATE
                     score = VALUES(score),
                     letter = VALUES(letter),
                     semester = VALUES(semester)'
                );

                $stmt->execute([
                    $enrollmentId,
                    $score,
                    $letter,
                    $semesterLabel
                ]);

                $message = 'Student grade saved successfully.';

            } catch (PDOException $e) {

                $error = 'Unable to save student grade.';

            }

        } elseif ($error === '') {

            $error = 'Enter a valid score between 0 and 100.';

        }

    }

}


// Retrieve enrolled students, grades and today's attendance
$stmt = $pdo->prepare(
    'SELECT
        e.id AS enrollment_id,
        s.student_number,
        s.name,
        s.email,
        g.score,
        g.letter,
        g.semester,
        a.status AS attendance_status

     FROM enrollments e

     INNER JOIN students s
        ON e.student_id = s.user_id

     LEFT JOIN grades g
        ON g.enrollment_id = e.id

     LEFT JOIN attendance a
        ON a.enrollment_id = e.id
        AND a.attendance_date = CURDATE()

     WHERE e.course_id = ?
     AND e.status = "active"

     ORDER BY s.name'
);

$stmt->execute([$courseId]);

$students = $stmt->fetchAll();

$pageTitle = 'Course Roster';

require __DIR__ . '/headers.php';

?>

<h1 class="h3 fw-bold">

    <?= h($course['code']) ?> - <?= h($course['title']) ?>

</h1>

<p class="text-muted mb-4">

    Manage attendance and academic results for this course.

</p>

<div class="surface-card mb-4">
    <label for="semester-label" class="form-label">Semester / academic term</label>
    <input
        id="semester-label"
        type="text"
        class="form-control"
        maxlength="80"
        placeholder="For example, 2026/27 Semester 1"
        value="<?= h($semesterLabel) ?>"
        data-semester-source
        aria-describedby="semester-help"
    >
    <div id="semester-help" class="form-text">
        Use the same label for every grade entered in this semester.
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


<div class="card p-3">

    <h4 class="h5 mb-3">Enrolled Students</h4>

    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead>

                <tr>

                    <th>Student ID</th>
                    <th>Student Name</th>
                    <th>Attendance Today</th>
                    <th>Grade</th>
                    <th>Letter</th>
                    <th>Semester</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($students as $student): ?>

                    <tr>

                        <td>

                            <?= h($student['student_number']) ?>

                        </td>

                        <td>

                            <strong>

                                <?= h($student['name']) ?>

                            </strong>

                            <div class="small text-muted">

                                <?= h($student['email']) ?>

                            </div>

                        </td>


                        <!-- Attendance form -->

                        <td>

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="csrf"
                                    value="<?= h(csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="attendance"
                                >

                                <input
                                    type="hidden"
                                    name="semester"
                                    value="<?= h($semesterLabel) ?>"
                                    data-semester-target
                                >

                                <input
                                    type="hidden"
                                    name="enrollment_id"
                                    value="<?= (int)$student['enrollment_id'] ?>"
                                >

                                <select
                                    name="attendance"
                                    class="form-select form-select-sm mb-2"
                                    required
                                >

                                    <option value="present"
                                        <?= $student['attendance_status'] === 'present'
                                            ? 'selected' : '' ?>>

                                        Present

                                    </option>

                                    <option value="absent"
                                        <?= $student['attendance_status'] === 'absent'
                                            ? 'selected' : '' ?>>

                                        Absent

                                    </option>

                                    <option value="late"
                                        <?= $student['attendance_status'] === 'late'
                                            ? 'selected' : '' ?>>

                                        Late

                                    </option>

                                </select>

                                <button class="btn btn-sm btn-outline-primary">

                                    Save Attendance

                                </button>

                            </form>

                        </td>


                        <!-- Grade form -->

                        <td>

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="csrf"
                                    value="<?= h(csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="grade"
                                >

                                <input
                                    type="hidden"
                                    name="semester"
                                    value="<?= h($semesterLabel) ?>"
                                    data-semester-target
                                >

                                <input
                                    type="hidden"
                                    name="enrollment_id"
                                    value="<?= (int)$student['enrollment_id'] ?>"
                                >

                                <input
                                    type="number"
                                    name="score"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="form-control form-control-sm mb-2"
                                    value="<?= h((string)($student['score'] ?? '')) ?>"
                                    placeholder="Score"
                                    required
                                >

                                <button class="btn btn-sm btn-primary">

                                    Save Grade

                                </button>

                            </form>

                        </td>

                        <td>

                            <?php if ($student['letter'] === 'F'): ?>
                                <span class="badge bg-danger">F (Fail)</span>
                            <?php else: ?>
                                <?= h($student['letter'] ?? 'Not graded') ?>
                            <?php endif; ?>

                        </td>

                        <td>
                            <?= h($student['semester'] ?? 'Not recorded') ?>
                        </td>

                    </tr>

                <?php endforeach; ?>


                <?php if (!$students): ?>

                    <tr>

                        <td colspan="6" class="text-center">

                            No active enrolled students found.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<a href="teacherCourses.php"
   class="btn btn-outline-secondary mt-3">

    Back to My Courses

</a>


<?php require __DIR__ . '/footer.php'; ?>
