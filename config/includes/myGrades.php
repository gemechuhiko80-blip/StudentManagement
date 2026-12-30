
<?php

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/GradeScale.php';

require_role('student');

$user = current_user();

// Retrieve student's grades
$stmt = $pdo->prepare(
    'SELECT
        c.code,
        c.title,
        c.credit_hours,
        g.score,
        g.letter,
        g.semester

     FROM grades g

     INNER JOIN enrollments e
        ON g.enrollment_id = e.id

     INNER JOIN courses c
        ON e.course_id = c.id

     WHERE e.student_id = ?
     AND e.status = "active"

     ORDER BY g.semester, c.code'
);

$stmt->execute([$user['id']]);

$grades = $stmt->fetchAll();

$totalCredits = 0;
$totalWeightedScore = 0;
$totalGradePoints = 0;
$semesterSummaries = [];

foreach ($grades as $grade) {
    $credits = (int)$grade['credit_hours'];
    if ($credits <= 0) {
        continue;
    }

    $weightedScore = $credits * (float)$grade['score'];
    $weightedGradePoints = $credits * GradeScale::pointsForLetter($grade['letter']);
    $semester = trim((string)($grade['semester'] ?? ''));
    $summaryKey = $semester === '' ? '__unassigned__' : $semester;

    if (!isset($semesterSummaries[$summaryKey])) {
        $semesterSummaries[$summaryKey] = [
            'label' => $semester === '' ? 'Semester not recorded' : $semester,
            'credits' => 0,
            'weighted_score' => 0,
            'weighted_grade_points' => 0,
            'course_count' => 0,
        ];
    }

    $semesterSummaries[$summaryKey]['credits'] += $credits;
    $semesterSummaries[$summaryKey]['weighted_score'] += $weightedScore;
    $semesterSummaries[$summaryKey]['weighted_grade_points'] += $weightedGradePoints;
    $semesterSummaries[$summaryKey]['course_count']++;
    $totalCredits += $credits;
    $totalWeightedScore += $weightedScore;
    $totalGradePoints += $weightedGradePoints;
}

$pageTitle = 'My Grades';

require __DIR__ . '/headers.php';

?>

<h1 class="h3 fw-bold mb-2">My Academic Results</h1>

<p class="text-muted mb-4">
    View course results, semester GPA, and cumulative GPA using the university grading scale.
</p>

<?php if ($semesterSummaries): ?>
    <div class="section-heading">
        <div>
            <span class="section-kicker">Semester results</span>
            <h2 class="h4 mb-0">Your weighted totals</h2>
        </div>
    </div>

    <div class="semester-summary-grid mb-4">
        <?php foreach ($semesterSummaries as $summary): ?>
            <?php
            $semesterAverage = $summary['weighted_score'] / $summary['credits'];
            $semesterGpa = $summary['weighted_grade_points'] / $summary['credits'];
            $semesterProgress = max(
                0,
                min(100, $semesterGpa / GradeScale::MAX_GRADE_POINTS * 100)
            );
            ?>
            <section class="surface-card semester-summary">
                <span class="section-kicker">Semester total</span>
                <h3 class="h5"><?= h($summary['label']) ?></h3>
                <div class="semester-score">
                    <div>
                        <strong><?= number_format($semesterGpa, 2) ?></strong>
                        <span>GPA / 4.00</span>
                    </div>
                    <div>
                        <strong><?= number_format($semesterAverage, 2) ?>%</strong>
                        <span>weighted average</span>
                    </div>
                </div>
                <div
                    class="progress-track"
                    role="img"
                    aria-label="<?= h($summary['label']) ?> GPA: <?= number_format($semesterGpa, 2) ?> out of 4.00"
                >
                    <span style="width: <?= $semesterProgress ?>%"></span>
                </div>
                <div class="semester-summary-meta">
                    <span><?= (int)$summary['course_count'] ?> courses graded</span>
                    <span><?= (int)$summary['credits'] ?> credits</span>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card p-3">

    <input
        type="search"
        class="form-control mb-3"
        placeholder="Search grades..."
        aria-label="Search grades"
        data-table-filter="grades-table"
    >

    <div class="table-responsive">

        <table class="table table-hover" id="grades-table">

            <thead>

                <tr>
                    <th>Course Code</th>
                    <th>Course Title</th>
                    <th>Credit Hours</th>
                    <th>Score</th>
                    <th>Letter Grade</th>
                    <th>Grade Points</th>
                    <th>Semester</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($grades as $grade): ?>

                    <tr>

                        <td><?= h($grade['code']) ?></td>

                        <td><?= h($grade['title']) ?></td>

                        <td><?= h((string)$grade['credit_hours']) ?></td>

                        <td><?= h((string)$grade['score']) ?></td>

                        <td>

                            <span class="badge <?= $grade['letter'] === 'F' ? 'bg-danger' : 'bg-success' ?>">
                                <?= h($grade['letter']) ?><?= $grade['letter'] === 'F' ? ' (Fail)' : '' ?>
                            </span>

                        </td>

                        <td><?= number_format(GradeScale::pointsForLetter($grade['letter']), 2) ?></td>

                        <td>
                            <?= h(trim((string)($grade['semester'] ?? '')) ?: 'Not recorded') ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$grades): ?>

                    <tr>

                        <td colspan="7" class="text-center" data-filter-empty>

                            No academic results are available yet.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php if ($totalCredits > 0): ?>

    <div class="card p-4 mt-4">

        <h4 class="h5">Academic Summary</h4>

        <p>

            Total Credit Hours:

            <strong><?= $totalCredits ?></strong>

        </p>

        <p>

            Weighted Average Score:

            <strong>
                <?= number_format($totalWeightedScore / $totalCredits, 2) ?>%
            </strong>

        </p>

        <p>
            Cumulative GPA:
            <strong><?= number_format($totalGradePoints / $totalCredits, 2) ?> / 4.00</strong>
        </p>

        <small class="text-muted">
            Course grades are weighted by credits. F contributes 0.00 points and its credits count toward GPA.
        </small>

    </div>

<?php endif; ?>


<?php require __DIR__ . '/footer.php'; ?>
