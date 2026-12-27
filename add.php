
<?php

require __DIR__ . '/connect.php';

$errors = [];

$title = '';
$description = '';
$alt = '';
$level = 'Beginner';
$length = '';
$label = '';
$link = '';


// HANDLE FORM SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $alt = trim($_POST['alt'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $length = trim($_POST['length'] ?? '');
    $label = trim($_POST['label'] ?? '');
    $link = trim($_POST['link'] ?? '');


    // VALIDATION
    if ($title === '' || strlen($title) > 150) {
    $errors[] = 'Course title is required (maximum 150 characters).';
    }

    if ($description === '') {
        $errors[] = 'Course description is required.';
    }

    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Please select a valid course level.';
    }

    if ($length === '') {
        $errors[] = 'Course length is required.';
    }

    if ($label === '') {
        $errors[] = 'Course label is required.';
    }

    if ($link !== '') {
        if (
            !filter_var($link, FILTER_VALIDATE_URL) ||
            !in_array(parse_url($link, PHP_URL_SCHEME), ['http', 'https'], true)
        ) {
            $errors[] = 'Please enter a valid HTTP or HTTPS course link.';
        }
    }


    // IMAGE UPLOAD VALIDATION
    $maxSize = 2 * 1024 * 1024;

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $imageFile = null;
    $imagePath = null;

    $file = $_FILES['file'] ?? null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $errors[] = 'Image upload failed. Please try again.';

        } elseif ($file['size'] > $maxSize) {

            $errors[] = 'Image is too large. Maximum size is 2 MB.';

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!isset($allowed[$mime])) {

                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';

            } else {

                $imageFile = bin2hex(random_bytes(16))
                    . '.' . $allowed[$mime];

                $imagePath = __DIR__ . '/uploads/' . $imageFile;

                if (!move_uploaded_file($file['tmp_name'], $imagePath)) {

                    $errors[] = 'Could not save the uploaded image.';

                    $imageFile = null;
                    $imagePath = null;

                }

            }
        }
    }


    // INSERT COURSE INTO DATABASE
    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                'INSERT INTO Course
                (CourseTitle, CourseDescription, CourseImage,
                 CourseAlt, CourseLevel, CourseLength,
                 CourseLabel, CourseLink)

                VALUES
                (:title, :description, :image,
                 :alt, :level, :length,
                 :label, :link)'
            );

            $stmt->execute([

                'title' => $title,
                'description' => $description,
                'image' => $imageFile,
                'alt' => $alt,
                'level' => $level,
                'length' => $length,
                'label' => $label,
                'link' => $link

            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {

            // Remove uploaded image if database insert fails
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());

            $errors[] = 'Course could not be saved. Please try again.';

        }
    }
}


// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Course | LearnHub</title>

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

</head>

<body>

    <!-- HEADER -->
    <header>

        <h1>Learn<span>Hub.</span></h1>

        <p>Your Gateway to Knowledge</p>

    </header>


    <!-- NAVIGATION -->
    <nav>

        <a href="index.php">Home</a>
        <a href="index.php#courses">Courses</a>
        <a href="add.php">Add Courses</a>
        <a href="index.php#resources">Resources</a>
        <a href="index.php#tutorials">Tutorials</a>
        <a href="index.php#contact">Contact</a>

    </nav>


    <!-- ADD COURSE FORM -->
<main class="form-container">

    <span class="section-tag">LEARNHUB ADMIN</span>

    <h2>Add a New Course</h2>

    <p class="form-description">
        Add course information and upload a course image.
    </p>

    <form method="POST" enctype="multipart/form-data"
          class="course-form">

        <div class="form-group">
            <label>Course Title</label>
            <input type="text" name="title" required>
        </div>

        <div class="form-group">
            <label>Course Description</label>
            <textarea name="description" required></textarea>
        </div>

        <div class="form-group">
            <label>Image Alt Text</label>
            <input type="text" name="alt">
        </div>

        <div class="form-group">
            <label>Course Level</label>
            <select name="level">
                <option>Beginner</option>
                <option>Intermediate</option>
                <option>Advanced</option>
            </select>
        </div>

        <div class="form-group">
            <label>Course Length</label>
            <input type="text" name="length"
                   placeholder="Example: 6 weeks">
        </div>

        <div class="form-group">
            <label>Course Label</label>
            <input type="text" name="label"
                   placeholder="Example: WEB DEVELOPMENT">
        </div>

        <div class="form-group">
            <label>Course Link</label>
            <input type="url" name="link"
                   placeholder="https://example.com">
        </div>

        <div class="form-group">
            <label>Course Image</label>
            <input type="file" name="image"
                   accept=".jpg,.jpeg,.png,.webp">
        </div>

        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">
                Add Course
            </button>

            <a href="index.php" class="btn btn-secondary">
                Cancel
            </a>
        </div>

    </form>

</main>


    <!-- FOOTER -->
    <footer>

        <h2>Learn<span>Hub.</span></h2>

        <p>Learn Today, Lead Tomorrow.</p>

    </footer>

</body>

</html>
