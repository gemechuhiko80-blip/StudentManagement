<?php
declare(strict_types=1);

require_once __DIR__ . '/../Database.php';
require_once __DIR__ . '/Auth.php';

require_role('student', 'teacher', 'admin');

$user = current_user();
$pageTitle = 'My Profile';
$message = '';
$error = '';
$maxUploadBytes = 2 * 1024 * 1024;
$uploadDirectory = __DIR__ . '/databse/assest/profile-uploads';
$imageStorageMode = profile_image_storage_mode();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $file = $_FILES['profile_image'] ?? null;
    $uploadError = is_array($file) ? ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;

    if (!is_array($file) || $uploadError === UPLOAD_ERR_NO_FILE) {
        $error = 'Choose a photo to upload.';
    } elseif (!is_int($uploadError) || $uploadError !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'The image exceeds the server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'The image exceeds the allowed upload limit.',
            UPLOAD_ERR_PARTIAL => 'The image upload was incomplete. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server is missing a temporary upload folder.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded image.',
            UPLOAD_ERR_EXTENSION => 'The server blocked this image upload.',
        ];
        $error = $uploadErrors[$uploadError] ?? 'The image upload failed. Please try again.';
    } elseif (
        !isset($file['tmp_name'], $file['size']) ||
        !is_string($file['tmp_name']) ||
        !is_int($file['size']) ||
        $file['size'] < 1 ||
        $file['size'] > $maxUploadBytes ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        $error = 'Choose a valid image smaller than 2 MB.';
    } else {
        $allowedTypes = [
            IMAGETYPE_JPEG => ['mime' => 'image/jpeg', 'extension' => 'jpg'],
            IMAGETYPE_PNG => ['mime' => 'image/png', 'extension' => 'png'],
            IMAGETYPE_WEBP => ['mime' => 'image/webp', 'extension' => 'webp'],
        ];
        $imageInfo = @getimagesize($file['tmp_name']);
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        if (
            !$imageInfo ||
            !isset($allowedTypes[$imageInfo[2]]) ||
            $mimeType !== $allowedTypes[$imageInfo[2]]['mime']
        ) {
            $error = 'Use a valid JPG, PNG, or WebP image.';
        } elseif (
            $imageInfo[0] > 4096 ||
            $imageInfo[1] > 4096 ||
            $imageInfo[0] * $imageInfo[1] > 16000000
        ) {
            $error = 'The image dimensions are too large. Choose an image up to 4096 × 4096 pixels.';
        } elseif (
            $imageStorageMode === 'local' &&
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true) &&
            !is_dir($uploadDirectory)
        ) {
            error_log('Unable to create the profile image upload directory.');
            $error = 'The server could not prepare profile photo storage.';
        } elseif (
            $imageStorageMode === 'local' &&
            !is_writable($uploadDirectory)
        ) {
            error_log('The profile image upload directory is not writable.');
            $error = 'The server cannot save profile photos right now.';
        } else {
            $extension = $allowedTypes[$imageInfo[2]]['extension'];
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            $destination = null;
            $stored = false;

            if ($imageStorageMode === 'database') {
                $imageData = file_get_contents($file['tmp_name']);

                if ($imageData === false) {
                    $error = 'The server could not read your uploaded profile photo.';
                } else {
                    try {
                        $pdo->beginTransaction();

                        $imageStatement = $pdo->prepare(
                            'INSERT INTO user_profile_images
                                (user_id, filename, mime_type, image_data)
                             VALUES (?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE
                                filename = VALUES(filename),
                                mime_type = VALUES(mime_type),
                                image_data = VALUES(image_data)'
                        );
                        $imageStatement->bindValue(1, (int)$user['id'], PDO::PARAM_INT);
                        $imageStatement->bindValue(2, $filename, PDO::PARAM_STR);
                        $imageStatement->bindValue(
                            3,
                            $allowedTypes[$imageInfo[2]]['mime'],
                            PDO::PARAM_STR
                        );
                        $imageStatement->bindValue(4, $imageData, PDO::PARAM_LOB);
                        $imageStatement->execute();

                        $userStatement = $pdo->prepare(
                            "UPDATE users
                             SET profile_image = ?
                             WHERE id = ? AND role IN ('student', 'teacher', 'admin')"
                        );
                        $userStatement->execute([$filename, $user['id']]);

                        if ($userStatement->rowCount() !== 1) {
                            $pdo->rollBack();
                            $error = 'Your profile could not be updated. Please sign in again.';
                        } else {
                            $pdo->commit();
                            $stored = true;
                        }
                    } catch (PDOException $exception) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log('Profile image update failed: ' . $exception->getMessage());
                        $error = 'Your profile photo could not be saved. Please try again.';
                    }
                }
            } else {
                $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    error_log('Unable to store a profile image for user ID ' . (int)$user['id'] . '.');
                    $error = 'The server could not save your profile photo.';
                } else {
                    try {
                        $stmt = $pdo->prepare(
                            "UPDATE users
                             SET profile_image = ?
                             WHERE id = ? AND role IN ('student', 'teacher', 'admin')"
                        );
                        $stmt->execute([$filename, $user['id']]);
                        $stored = $stmt->rowCount() === 1;

                        if (!$stored) {
                            if (is_file($destination) && !unlink($destination)) {
                                error_log('Unable to remove an unused profile image.');
                            }
                            $error = 'Your profile could not be updated. Please sign in again.';
                        }
                    } catch (PDOException $exception) {
                        if (is_file($destination) && !unlink($destination)) {
                            error_log('Unable to remove an uncommitted profile image.');
                        }
                        error_log('Profile image update failed: ' . $exception->getMessage());
                        $error = 'Your profile photo could not be saved. Please try again.';
                    }
                }
            }

            if ($stored && $error === '') {
                $previousFilename = $user['profile_image'] ?? null;
                $_SESSION['user']['profile_image'] = $filename;
                $user['profile_image'] = $filename;
                $message = 'Your profile photo has been updated.';

                if (
                    is_string($previousFilename) &&
                    preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $previousFilename)
                ) {
                    $previousPath = $uploadDirectory . DIRECTORY_SEPARATOR . $previousFilename;
                    if (is_file($previousPath) && !unlink($previousPath)) {
                        error_log('Unable to remove an old profile image for user ID ' . (int)$user['id'] . '.');
                    }
                }
            }
        }
    }
}

$profileFilename = $user['profile_image'] ?? null;
$profileImageUrl = null;
if (
    is_string($profileFilename) &&
    preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $profileFilename)
) {
    if ($imageStorageMode === 'database') {
        $imageStatement = $pdo->prepare(
            'SELECT 1
             FROM user_profile_images
             WHERE user_id = ? AND filename = ?'
        );
        $imageStatement->execute([(int)$user['id'], $profileFilename]);
        if ($imageStatement->fetchColumn()) {
            $profileImageUrl = 'profileImage.php';
        }
    } else {
        $profileImageUrl = 'databse/assest/profile-uploads/' .
            rawurlencode($profileFilename);
    }
}
$profileInitial = mb_strtoupper(mb_substr(trim($user['name']), 0, 1, 'UTF-8'), 'UTF-8');

require __DIR__ . '/headers.php';
?>

<div class="page-heading">
    <div>
        <h1 class="h3 fw-bold">My Profile</h1>
        <p class="text-muted">Choose a profile photo from your device.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success"><?= h($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <section class="card profile-card p-4 p-md-5 text-center">
            <div class="profile-photo-preview">
                <?php if ($profileImageUrl): ?>
                    <img
                        src="<?= h($profileImageUrl) ?>"
                        alt="Profile photo for <?= h($user['name']) ?>"
                    >
                <?php else: ?>
                    <span aria-hidden="true"><?= h($profileInitial) ?></span>
                <?php endif; ?>
            </div>

            <h2 class="h5 mb-1"><?= h($user['name']) ?></h2>
            <p class="text-muted mb-4"><?= h(ucfirst($user['role'])) ?></p>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <div class="text-start mb-3">
                    <label for="profile_image" class="form-label">Profile photo</label>
                    <input
                        id="profile_image"
                        type="file"
                        name="profile_image"
                        class="form-control"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >
                    <div class="form-text">JPG, PNG, or WebP. Maximum size: 2 MB.</div>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Upload profile photo
                </button>
            </form>
        </section>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
