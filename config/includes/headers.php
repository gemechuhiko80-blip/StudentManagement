
<?php

require_once __DIR__ . '/Auth.php';

$user = current_user();

$pageTitle = $pageTitle ?? 'Student Management System';
$bodyClass = $user && in_array($user['role'], ['admin', 'teacher', 'student'], true)
    ? 'app-role-' . $user['role']
    : '';
if (
    $bodyClass !== '' &&
    is_file(__DIR__ . '/databse/assest/student-campus-background.jpg')
) {
    $bodyClass .= ' app-has-campus-background';
}
$profileImage = null;
$profileInitial = '';

if ($user) {
    $profileInitial = mb_strtoupper(
        mb_substr(trim($user['name']), 0, 1, 'UTF-8'),
        'UTF-8'
    );

    if (
        in_array($user['role'], ['admin', 'student', 'teacher'], true) &&
        is_string($user['profile_image'] ?? null) &&
        preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $user['profile_image'])
    ) {
        if (profile_image_storage_mode() === 'database') {
            $imageStatement = $pdo->prepare(
                'SELECT 1
                 FROM user_profile_images
                 WHERE user_id = ? AND filename = ?'
            );
            $imageStatement->execute([(int)$user['id'], $user['profile_image']]);
            if ($imageStatement->fetchColumn()) {
                $profileImage = 'profileImage.php';
            }
        } else {
            $profileImage = 'databse/assest/profile-uploads/' .
                rawurlencode($user['profile_image']);
        }
    } elseif (
        $user['role'] === 'admin' &&
        is_file(__DIR__ . '/databse/assest/admin-profile.png')
    ) {
        $profileImage = 'databse/assest/admin-profile.png';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <?php if ($user && in_array($user['role'], ['admin', 'teacher'], true)): ?>
        <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
    <?php endif; ?>

    <title>
        <?= h($pageTitle) ?> | Arsi University SMS
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="databse/assest/style.css?v=<?= filemtime(__DIR__ . '/databse/assest/style.css') ?>"
        rel="stylesheet"
    >

</head>

<body class="<?= h($bodyClass) ?>">

<nav class="navbar navbar-expand-lg navbar-dark app-nav">

    <div class="container">

        <a class="navbar-brand fw-bold" href="dashboard.php">

            <?php if (is_file(__DIR__ . '/databse/assest/arsi-university-logo.png')): ?>
                <img
                    src="databse/assest/arsi-university-logo.png"
                    class="brand-logo"
                    alt="Arsi University"
                >
            <?php endif; ?>

            <span>Arsi University</span>

        </a>

        <button
            class="navbar-toggler"
            data-bs-toggle="collapse"
            data-bs-target="#nav">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse" id="nav">

            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                <?php if ($user): ?>

                    <a class="nav-link" href="dashboard.php">
                        Dashboard
                    </a>

                    <?php if ($user['role'] === 'admin'): ?>

                        <a class="nav-link" href="students.php">
                            Students
                        </a>

                        <a class="nav-link" href="teachers.php">
                            Teachers
                        </a>

                        <a class="nav-link" href="courses.php">
                            Courses
                        </a>

                        <a class="nav-link" href="enrollments.php">
                            Enrollments
                        </a>

                        <a class="nav-link" href="passwordResets.php">
                            Password Requests
                        </a>

                        <a class="nav-link" href="profile.php">
                            Profile
                        </a>

                    <?php elseif ($user['role'] === 'teacher'): ?>

                        <a class="nav-link" href="teacherCourses.php">
                            My Courses
                        </a>

                        <a class="nav-link" href="contactAdmin.php">
                            Contact Admin
                        </a>

                        <a class="nav-link" href="profile.php">
                            Profile
                        </a>

                    <?php else: ?>

                        <a class="nav-link" href="myCourses.php">
                            My Courses
                        </a>

                        <a class="nav-link" href="myGrades.php">
                            My Grades
                        </a>

                        <a class="nav-link" href="contactTeachers.php">
                            Contact Teachers
                        </a>

                        <a class="nav-link" href="profile.php">
                            Profile
                        </a>

                    <?php endif; ?>

                    <span class="navbar-text user-profile">
                        <?php if ($profileImage): ?>
                            <img
                                src="<?= h($profileImage) ?>"
                                class="user-avatar"
                                alt="<?= h(ucfirst($user['role'])) ?> profile"
                            >
                        <?php else: ?>
                            <span class="user-avatar user-avatar-initial" aria-hidden="true">
                                <?= h($profileInitial) ?>
                            </span>
                        <?php endif; ?>
                        <span><?= h($user['name']) ?></span>
                    </span>

                    <a class="btn btn-sm btn-outline-light"
                       href="logout.php">

                        Log Out

                    </a>

                <?php else: ?>

                    <a class="nav-link" href="login.php">
                        Login
                    </a>

                    <a class="nav-link" href="register.php">
                        Student Registration
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</nav>

<main class="container py-4">
