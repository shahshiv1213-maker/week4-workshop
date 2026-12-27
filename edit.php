
<?php

require __DIR__ . '/connect.php';


// GET COURSE ID
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}


// FETCH EXISTING COURSE
$stmt = $pdo->prepare(
    'SELECT * FROM Course WHERE CourseID = :id'
);

$stmt->execute(['id' => $id]);

$record = $stmt->fetch();

if (!$record) {
    exit('Course not found.');
}


// EXISTING VALUES
$title = $record['CourseTitle'];
$description = $record['CourseDescription'];
$alt = $record['CourseAlt'];
$level = $record['CourseLevel'];
$length = $record['CourseLength'];
$label = $record['CourseLabel'];
$link = $record['CourseLink'];

$errors = [];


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
    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Course title is required (maximum 150 characters).';
    }

    if ($description === '') {
        $errors[] = 'Course description is required.';
    }

    if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Invalid course level.';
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
            $errors[] = 'Please enter a valid HTTP or HTTPS link.';
        }

    }


    // IMAGE UPLOAD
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

            $errors[] = 'Image upload failed.';

        } elseif ($file['size'] > $maxSize) {

            $errors[] = 'Image must be smaller than 2 MB.';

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


    // UPDATE DATABASE
    if (!$errors) {

        try {

            $stmt = $pdo->prepare(
                'UPDATE Course SET
                    CourseTitle = :title,
                    CourseDescription = :description,
                    CourseImage = COALESCE(:image, CourseImage),
                    CourseAlt = :alt,
                    CourseLevel = :level,
                    CourseLength = :length,
                    CourseLabel = :label,
                    CourseLink = :link
                 WHERE CourseID = :id'
            );

            $stmt->execute([

                'title' => $title,
                'description' => $description,
                'image' => $imageFile,
                'alt' => $alt,
                'level' => $level,
                'length' => $length,
                'label' => $label,
                'link' => $link,
                'id' => $id

            ]);


            // REMOVE OLD IMAGE AFTER SUCCESSFUL UPDATE
            if ($imageFile !== null && !empty($record['CourseImage'])) {

                $oldPath = __DIR__ . '/uploads/'
                    . basename($record['CourseImage']);

                if (is_file($oldPath)) {
                    unlink($oldPath);
                }

            }


            header('Location: index.php');
            exit;


        } catch (PDOException $e) {

            // Remove newly uploaded image if database update fails
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }

            error_log($e->getMessage());

            $errors[] = 'Course could not be updated. Please try again.';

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

    <title>Edit Course | LearnHub</title>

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


    <!-- EDIT FORM -->
    <main>

        <section class="content">

            <span class="section-tag">LEARNHUB ADMIN</span>

            <h2>Edit Course</h2>

            <p>Update your course information and image.</p>


            <!-- ERRORS -->
            <?php if ($errors): ?>

                <ul class="errors">

                    <?php foreach ($errors as $error): ?>

                        <li><?= e($error) ?></li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>


            <form method="post" enctype="multipart/form-data">


                <p>

                    <label for="title">Course Title</label><br>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?= e($title) ?>"
                        required
                    >

                </p>


                <p>

                    <label for="description">Course Description</label><br>

                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        required
                    ><?= e($description) ?></textarea>

                </p>


                <p>

                    <label for="alt">Image Alt Text</label><br>

                    <input
                        type="text"
                        id="alt"
                        name="alt"
                        value="<?= e($alt) ?>"
                    >

                </p>


                <p>

                    <label for="level">Course Level</label><br>

                    <select id="level" name="level">

                        <option value="Beginner" <?= $level === 'Beginner' ? 'selected' : '' ?>>
                            Beginner
                        </option>

                        <option value="Intermediate" <?= $level === 'Intermediate' ? 'selected' : '' ?>>
                            Intermediate
                        </option>

                        <option value="Advanced" <?= $level === 'Advanced' ? 'selected' : '' ?>>
                            Advanced
                        </option>

                    </select>

                </p>


                <p>

                    <label for="length">Course Length</label><br>

                    <input
                        type="text"
                        id="length"
                        name="length"
                        value="<?= e($length) ?>"
                        required
                    >

                </p>


                <p>

                    <label for="label">Course Label</label><br>

                    <input
                        type="text"
                        id="label"
                        name="label"
                        value="<?= e($label) ?>"
                        required
                    >

                </p>


                <p>

                    <label for="link">Course Link</label><br>

                    <input
                        type="url"
                        id="link"
                        name="link"
                        value="<?= e($link) ?>"
                    >

                </p>


                <!-- CURRENT IMAGE -->
                <p><strong>Current Course Image:</strong></p>

                <?php if (!empty($record['CourseImage'])): ?>

                    <img
                        src="uploads/<?= rawurlencode(basename($record['CourseImage'])) ?>"
                        alt="<?= e($record['CourseAlt']) ?>"
                        width="200"
                    >

                <?php else: ?>

                    <p>No image uploaded yet.</p>

                <?php endif; ?>


                <!-- NEW IMAGE -->
                <p>

                    <label for="file">
                        Upload New Image (JPG, PNG or WEBP, maximum 2 MB)
                    </label><br>

                    <input
                        type="file"
                        id="file"
                        name="file"
                        accept="image/jpeg,image/png,image/webp"
                    >

                </p>


                <button type="submit" class="primary-btn">
                    Save Changes
                </button>

                <a href="index.php">Cancel</a>


            </form>

        </section>

    </main>


    <!-- FOOTER -->
    <footer>

        <h2>Learn<span>Hub.</span></h2>

        <p>Learn Today, Lead Tomorrow.</p>

    </footer>

</body>

</html>
