<?php
require __DIR__ . '/connect.php';

// Escape output safely
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
// SEARCH AND FILTER
$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');

// Only allow valid course levels
$allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

if (!in_array($filter, $allowedLevels, true)) {
    $filter = '';
}

// PAGINATION
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;

// BUILD SQL CONDITIONS
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(CourseTitle LIKE :searchTitle
                 OR CourseDescription LIKE :searchDescription)';

    $params['searchTitle'] = '%' . $search . '%';
    $params['searchDescription'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'CourseLevel = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// COUNT COURSES
$count = $pdo->prepare(
    'SELECT COUNT(*) FROM Course' . $whereSql
);

$count->execute($params);

$totalCourses = (int)$count->fetchColumn();

$totalPages = max(1, (int)ceil($totalCourses / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// FETCH COURSES
$sql = 'SELECT * FROM Course'
     . $whereSql
     . ' ORDER BY CourseID DESC
        LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// PAGINATION URL
function pageUrl($page) {
    $query = $_GET;
    $query['page'] = $page;

    return 'index.php?' . http_build_query($query) . '#courses';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>LearnHub | Student Learning Platform</title>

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
        <a href="#courses">Courses</a>
        <a href="add.php">Add Courses</a>
        <a href="#resources">Resources</a>
        <a href="#tutorials">Tutorials</a>
        <a href="#contact">Contact</a>
    </nav>

    <!-- WELCOME SECTION -->
    <section class="welcome">

        <div class="welcome-content">

            <span class="welcome-tag">WELCOME TO LEARNHUB</span>

            <h2>
                Learn New Skills.
                <span>Build Your Future.</span>
            </h2>

            <p>
                Explore different courses, improve your knowledge
                and develop the skills you need for tomorrow.
            </p>

            <a href="#courses" class="primary-btn">
                Explore Courses
            </a>

        </div>

    </section>

    <!-- MAIN CONTENT -->
    <main class="layout">

        <div class="content">

            <!-- COURSES SECTION -->
            <section id="courses">

                <span class="section-tag">OUR LEARNING PROGRAMS</span>

                <h2>Explore Our Courses</h2>

                <p class="section-description">
                    Find the right course and start learning today.
                </p>

                <!-- SEARCH AND FILTER -->
                <div class="course-search">

                    <form method="GET" action="index.php">

                        <input
                            type="search"
                            name="q"
                            placeholder="Search courses..."
                            value="<?= e($search) ?>"
                        >

                        <select name="filter">

                            <option value="">All Levels</option>

                            <option value="Beginner"
                                <?= $filter === 'Beginner' ? 'selected' : '' ?>>
                                Beginner
                            </option>

                            <option value="Intermediate"
                                <?= $filter === 'Intermediate' ? 'selected' : '' ?>>
                                Intermediate
                            </option>

                            <option value="Advanced"
                                <?= $filter === 'Advanced' ? 'selected' : '' ?>>
                                Advanced
                            </option>

                        </select>

                        <button type="submit">
                            Search
                        </button>

                        <a href="index.php">
                            Reset
                        </a>

                    </form>

                </div>

                <!-- COURSE COUNT -->
                <p class="results-count">
                    Showing <?= count($courses) ?>
                    of <?= $totalCourses ?> courses
                </p>

                <!-- COURSE CARDS -->
                <?php if ($courses): ?>

                    <div class="course-container">

                        <?php foreach ($courses as $course): ?>

                            <article class="course">

                                <?php if (!empty($course['CourseImage'])): ?>

                                    <img
                                        src="uploads/<?= e(basename($course['CourseImage'])) ?>"
                                        alt="<?= e($course['CourseAlt']) ?>"
                                    >

                                <?php else: ?>

                                    <div class="course-placeholder">
                                        LearnHub
                                    </div>

                                <?php endif; ?>

                                <div class="course-info">

                                    <span class="course-category">
                                        <?= e($course['CourseLabel']) ?>
                                    </span>

                                    <h3>
                                        <?= e($course['CourseTitle']) ?>
                                    </h3>

                                    <p>
                                        <?= e($course['CourseDescription']) ?>
                                    </p>

                                    <div class="course-details">

                                        <span>
                                            <?= e($course['CourseLevel']) ?>
                                        </span>

                                        <span>
                                            <?= e($course['CourseLength']) ?>
                                        </span>

                                    </div>

                                    <?php if (!empty($course['CourseLink'])): ?>

                                        <a
                                            href="<?= e($course['CourseLink']) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Start Learning →
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="no-courses">

                        <h3>No courses found!</h3>

                        <p>
                            Try another search or select a different course level.
                        </p>

                        <a href="index.php">View All Courses</a>

                    </div>

                <?php endif; ?>


                <!-- PAGINATION -->
                <?php if ($totalPages > 1): ?>

                    <div class="pagination">

                        <?php if ($page > 1): ?>

                            <a href="<?= e(pageUrl($page - 1)) ?>">
                                ← Previous
                            </a>

                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                            <a
                                href="<?= e(pageUrl($i)) ?>"
                                class="<?= $page === $i ? 'active' : '' ?>"
                                <?= $page === $i ? 'aria-current="page"' : '' ?>
                            >
                                <?= $i ?>
                            </a>

                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>

                            <a href="<?= e(pageUrl($page + 1)) ?>">
                                Next →
                            </a>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </section>


            <!-- RESOURCES SECTION -->
            <section id="resources">

                <span class="section-tag">LEARNING MATERIALS</span>

                <h2>Learning Resources</h2>

                <p class="section-description">
                    Helpful resources to support your learning journey.
                </p>

                <div class="resource-list">

                    <a href="https://developer.mozilla.org/en-US/docs/Web/HTML"
                       target="_blank" rel="noopener noreferrer"
                       class="resource-item">

                        <div class="resource-icon html-icon">H</div>

                        <div>
                            <h3>HTML Documentation</h3>
                            <p>Learn the structure of web pages.</p>
                        </div>

                        <span class="resource-arrow">→</span>

                    </a>

                    <a href="https://developer.mozilla.org/en-US/docs/Web/CSS"
                       target="_blank" rel="noopener noreferrer"
                       class="resource-item">

                        <div class="resource-icon css-icon">C</div>

                        <div>
                            <h3>CSS Documentation</h3>
                            <p>Learn how to style websites.</p>
                        </div>

                        <span class="resource-arrow">→</span>

                    </a>

                    <a href="https://docs.python.org/3/"
                       target="_blank" rel="noopener noreferrer"
                       class="resource-item">

                        <div class="resource-icon python-icon">P</div>

                        <div>
                            <h3>Python Documentation</h3>
                            <p>Explore Python programming.</p>
                        </div>

                        <span class="resource-arrow">→</span>

                    </a>

                </div>

            </section>


            <!-- TUTORIALS SECTION -->
            <section id="tutorials">

                <span class="section-tag">WATCH AND LEARN</span>

                <h2>Video Tutorials</h2>

                <p class="section-description">
                    Improve your understanding through video lessons.
                </p>

                <p>
                    Video tutorials will be available here soon.
                </p>

            </section>

        </div>


        <!-- SIDEBAR -->
        <aside>

            <div class="sidebar-section">

                <h2>Announcements</h2>

                <ul class="announcement-list">

                    <li>
                        <span class="announcement-dot"></span>
                        New courses are being added regularly.
                    </li>

                    <li>
                        <span class="announcement-dot"></span>
                        Explore our learning resources.
                    </li>

                    <li>
                        <span class="announcement-dot"></span>
                        Keep practising and improving your skills.
                    </li>

                </ul>

            </div>

            <div class="sidebar-divider"></div>

            <div class="sidebar-section">

                <h2>Study Tips</h2>

                <ol class="tips-list">

                    <li>Set a daily learning goal.</li>
                    <li>Practise coding regularly.</li>
                    <li>Take notes while studying.</li>
                    <li>Build small projects.</li>
                    <li>Stay consistent.</li>

                </ol>

            </div>

            <div class="sidebar-divider"></div>

            <div class="motivation-box">

                <h3>Keep Learning!</h3>

                <p>
                    Every expert was once a beginner.
                    Start today and keep improving.
                </p>

            </div>

        </aside>

    </main>


    <!-- FOOTER -->
    <footer id="contact">

        <h2>Learn<span>Hub.</span></h2>

        <p>Your Gateway to Knowledge</p>

        <div class="footer-links">

            <a href="index.php">Home</a>
            <a href="#courses">Courses</a>
            <a href="#resources">Resources</a>
            <a href="#tutorials">Tutorials</a>
            <a href="add.php">Add Courses</a>

        </div>

        <p class="copyright">
            © <?= date('Y') ?> LearnHub. All Rights Reserved.
        </p>

    </footer>

</body>
</html>