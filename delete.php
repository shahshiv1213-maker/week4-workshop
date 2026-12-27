
<?php

require __DIR__ . '/connect.php';

// GET COURSE ID
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

// FETCH COURSE
$stmt = $pdo->prepare(
    'SELECT CourseID, CourseTitle, CourseImage
     FROM Course
     WHERE CourseID = :id'
);

$stmt->execute(['id' => $id]);

$record = $stmt->fetch();

if (!$record) {
    exit('Course not found.');
}

$error = '';

// DELETE COURSE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $stmt = $pdo->prepare(
            'DELETE FROM Course WHERE CourseID = :id'
        );

        $stmt->execute(['id' => $id]);

        // DELETE COURSE IMAGE
        if (!empty($record['CourseImage'])) {

            $path = __DIR__ . '/uploads/'
                . basename($record['CourseImage']);

            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $error = 'This course could not be deleted.';
    }
}

function e($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delete Course | LearnHub</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <h1>Learn<span>Hub.</span></h1>
        <p>Your Gateway to Knowledge</p>
    </header>

    <main>

        <section class="content">

            <h2>Delete Course</h2>

            <?php if ($error): ?>
                <p class="error"><?= e($error) ?></p>
            <?php endif; ?>

            <p>
                Are you sure you want to delete
                <strong><?= e($record['CourseTitle']) ?></strong>?
            </p>

            <form method="post">

                <button type="submit" class="primary-btn">
                    Yes, Delete Course
                </button>

                <a href="index.php">Cancel</a>

            </form>

        </section>

    </main>

</body>
</html>
