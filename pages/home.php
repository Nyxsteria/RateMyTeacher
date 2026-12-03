<?php

declare(strict_types=1);

require_once __DIR__ . '/../php/session.php';

if (($_SESSION['logged_in'] ?? false) !== true) {
    header('Location: login.html');
    exit;
}

$role = (string) ($_SESSION['role'] ?? '');
if (!in_array($role, ['Student', 'Teacher'], true)) {
    http_response_code(403);
    exit('This account cannot access the review dashboard.');
}

$firstName = (string) ($_SESSION['first_name'] ?? $_SESSION['username'] ?? 'User');
$isTeacher = $role === 'Teacher';
$userId = (int) ($_SESSION['user_id'] ?? 0);
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$teachers = [];
$ownReviews = [];
$searchResults = [];
$searchFirst = trim((string) ($_GET['first_name'] ?? ''));
$searchLast = trim((string) ($_GET['last_name'] ?? ''));
$searchPerformed = $searchFirst !== '' || $searchLast !== '';
$pageError = '';
$nameLength = static fn (string $value): int => function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);

try {
    require __DIR__ . '/../php/db.php';

    if (!$isTeacher) {
        $teacherQuery = $pdo->query(
            "SELECT id, first_name, last_name
             FROM users
             WHERE role = 'Teacher' AND account_status = 'Active'
             ORDER BY first_name, last_name"
        );
        $teachers = $teacherQuery->fetchAll();

        $ownReviewQuery = $pdo->prepare(
            'SELECT r.rating, r.comment, r.status, r.created_at, u.first_name, u.last_name
             FROM teacher_reviews AS r
             JOIN users AS u ON u.id = r.teacher_user_id
             WHERE r.student_user_id = ?
             ORDER BY r.created_at DESC'
        );
        $ownReviewQuery->execute([$userId]);
        $ownReviews = $ownReviewQuery->fetchAll();
    } else {
        $ownReviewQuery = $pdo->prepare(
            'SELECT r.rating, r.comment, r.status, r.created_at
             FROM teacher_reviews AS r
             WHERE r.teacher_user_id = ?
             ORDER BY r.created_at DESC'
        );
        $ownReviewQuery->execute([$userId]);
        $ownReviews = $ownReviewQuery->fetchAll();
    }

    if ($searchPerformed && $searchFirst !== '' && $nameLength($searchFirst) <= 100 && $nameLength($searchLast) <= 100) {
        $searchQuery = $pdo->prepare(
            "SELECT r.id, r.rating, r.comment, r.created_at,
                    u.first_name AS teacher_first_name, u.last_name AS teacher_last_name
             FROM teacher_reviews AS r
             JOIN users AS u ON u.id = r.teacher_user_id
             WHERE u.role = 'Teacher'
               AND u.account_status = 'Active'
               AND r.status = 'accepted'
               AND u.first_name LIKE ?
               AND (? = '' OR u.last_name LIKE ?)
             ORDER BY u.first_name, u.last_name, r.created_at DESC
             LIMIT 100"
        );
        $firstPattern = '%' . $searchFirst . '%';
        $lastPattern = '%' . $searchLast . '%';
        $searchQuery->execute([$firstPattern, $searchLast, $lastPattern]);
        $searchResults = $searchQuery->fetchAll();
    } elseif ($searchPerformed) {
        $pageError = $searchFirst === ''
            ? 'Enter a teacher’s first name to search.'
            : 'Name fields must be 100 characters or fewer.';
    }
} catch (Throwable $e) {
    error_log('Review dashboard load failed: ' . $e->getMessage());
    $pageError = 'Review data could not be loaded. Check the database connection and try again.';
}

$reviewsPerPage = 3;
$reviewCount = count($ownReviews);
$reviewPageCount = max(1, (int) ceil($reviewCount / $reviewsPerPage));
$requestedReviewPage = filter_var($_GET['review_page'] ?? 1, FILTER_VALIDATE_INT);
$reviewPage = $requestedReviewPage !== false && $requestedReviewPage > 0
    ? min($requestedReviewPage, $reviewPageCount)
    : 1;

if (!$isTeacher) {
    $ownReviews = array_slice($ownReviews, ($reviewPage - 1) * $reviewsPerPage, $reviewsPerPage);
}

$reviewQuery = $_GET;
$reviewQuery['review_page'] = max(1, $reviewPage - 1);
$previousReviewUrl = 'home.php?' . http_build_query($reviewQuery);
$reviewQuery['review_page'] = min($reviewPageCount, $reviewPage + 1);
$nextReviewUrl = 'home.php?' . http_build_query($reviewQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Write and search thoughtful teacher reviews on RateMyTeacher.">
    <link rel="stylesheet" href="../styles/styles.css">
    <link rel="stylesheet" href="../styles/role-page.css">
    <link rel="stylesheet" href="../styles/reviews.css">
    <script src="../scripts/reviews.js" defer></script>
    <title>Reviews | RateMyTeacher</title>
</head>
<body>
<header class="site-header">
    <nav class="top-nav" aria-label="Main navigation">
        <a class="brand" href="home.php">RateMyTeacher</a>
        <ul>
            <li><a href="home.php" aria-current="page">Dashboard</a></li>
            <li><a href="profile.php">Profile</a></li>
            <li>
                <form action="../php/logout.php" method="post" class="logout-form">
                    <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
                    <button type="submit" class="logout-button">Log out</button>
                </form>
            </li>
        </ul>
    </nav>
</header>

<main class="dashboard-shell">
    <section class="dashboard-heading" aria-labelledby="welcome-heading">
        <span class="section-label">Your dashboard</span>
        <h1 id="welcome-heading">Welcome back, <?= $escape($firstName) ?>.</h1>
        <p>You’re signed in as a <strong><?= $escape($role) ?></strong>. Share constructive feedback or search published reviews.</p>
    </section>

    <?php if ($pageError !== ''): ?>
        <p class="notice" role="alert"><?= $escape($pageError) ?></p>
    <?php endif; ?>

    <section class="dashboard-card search-card" aria-labelledby="search-heading">
        <div class="card-heading">
            <span class="section-label">Explore feedback</span>
            <h2 id="search-heading">Search teacher reviews</h2>
            <p>Search by first name, and add a last name to narrow the results. Only published reviews appear here.</p>
        </div>
        <form class="dashboard-form search-form" action="home.php" method="get">
            <label for="search-first-name">Teacher first name
                <input id="search-first-name" name="first_name" type="search" maxlength="100" value="<?= $escape($searchFirst) ?>" placeholder="e.g. Alex" required>
            </label>
            <label for="search-last-name">Last name <span class="field-hint">(optional)</span>
                <input id="search-last-name" name="last_name" type="search" maxlength="100" value="<?= $escape($searchLast) ?>" placeholder="e.g. Taylor">
            </label>
            <button class="action-button" type="submit">Search reviews</button>
        </form>

        <?php if ($searchPerformed && $pageError === ''): ?>
            <div class="search-results" aria-live="polite">
                <h3>Search results</h3>
                <?php if ($searchResults === []): ?>
                    <p class="empty-state" role="status">No published reviews matched that teacher name.</p>
                <?php else: ?>
                    <ul class="review-list">
                        <?php foreach ($searchResults as $review): ?>
                            <li>
                                <article class="review-item">
                                    <header class="review-item-heading">
                                        <h4><?= $escape(trim((string) $review['teacher_first_name'] . ' ' . (string) $review['teacher_last_name'])) ?></h4>
                                        <span class="rating-badge"><?= (int) $review['rating'] ?>/5</span>
                                    </header>
                                    <p><?= nl2br($escape((string) $review['comment'])) ?></p>
                                    <time datetime="<?= $escape((string) $review['created_at']) ?>">Published <?= $escape(date('F j, Y', strtotime((string) $review['created_at']))) ?></time>
                                </article>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($isTeacher): ?>
        <section class="dashboard-card activity-card" aria-labelledby="teacher-reviews-heading">
            <div class="card-heading">
                <span class="section-label">Your feedback</span>
                <h2 id="teacher-reviews-heading">Reviews about you</h2>
                <p>Reviews are held as pending until they are accepted for publication.</p>
            </div>
            <?php if ($ownReviews === []): ?>
                <p class="empty-state" role="status">You don’t have any reviews yet.</p>
            <?php else: ?>
                <ul class="review-list">
                    <?php foreach ($ownReviews as $review): ?>
                        <li>
                            <article class="review-item">
                                <header class="review-item-heading">
                                    <span class="rating-badge"><?= (int) $review['rating'] ?>/5</span>
                                    <span class="status-badge status-<?= $escape((string) $review['status']) ?>"><?= $escape(ucfirst((string) $review['status'])) ?></span>
                                </header>
                                <p><?= nl2br($escape((string) $review['comment'])) ?></p>
                                <time datetime="<?= $escape((string) $review['created_at']) ?>">Submitted <?= $escape(date('F j, Y', strtotime((string) $review['created_at']))) ?></time>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="dashboard-grid student-grid" aria-label="Student dashboard">
            <article class="dashboard-card review-form-card">
                <div class="card-heading">
                    <span class="section-label">Share feedback</span>
                    <h2>Write a teacher review</h2>
                    <p>Keep feedback specific, respectful, and focused on your learning experience. New submissions are pending until accepted.</p>
                </div>
                <form id="review-form" class="dashboard-form" action="../php/submit-review.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
                    <label for="teacher-id">Teacher
                        <select id="teacher-id" name="teacher_id" required <?= $teachers === [] ? 'disabled' : '' ?>>
                            <option value="">Choose a teacher</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?= (int) $teacher['id'] ?>"><?= $escape(trim((string) $teacher['first_name'] . ' ' . (string) $teacher['last_name'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label for="review-rating">Overall rating
                        <select id="review-rating" name="rating" required>
                            <option value="">Choose a rating</option>
                            <option value="5">5 — Excellent</option>
                            <option value="4">4 — Very good</option>
                            <option value="3">3 — Good</option>
                            <option value="2">2 — Needs improvement</option>
                            <option value="1">1 — Poor</option>
                        </select>
                    </label>
                    <label for="review-comment">Your review
                        <textarea id="review-comment" name="comment" minlength="20" maxlength="3000" placeholder="Describe your experience and what helped or could be improved." required></textarea>
                    </label>
                    <button id="submit-review" class="action-button" type="submit" <?= $teachers === [] ? 'disabled' : '' ?>>Submit review</button>
                    <p id="review-message" class="form-message" role="status" aria-live="polite"></p>
                </form>
                <?php if ($teachers === []): ?>
                    <p class="notice">No active teacher accounts are available to review yet.</p>
                <?php endif; ?>
            </article>

            <article class="dashboard-card activity-card">
                <div class="card-heading">
                    <span class="section-label">Your activity</span>
                    <h2>Your reviews</h2>
                    <p>Pending reviews are visible only to you and the reviewed teacher; accepted reviews can appear in search.</p>
                </div>
                <?php if ($reviewCount === 0): ?>
                    <p id="student-empty-state" class="empty-state" role="status">Your submitted reviews will appear here.</p>
                <?php else: ?>
                    <ul id="student-review-list" class="review-list">
                        <?php foreach ($ownReviews as $review): ?>
                            <li>
                                <article class="review-item">
                                    <header class="review-item-heading">
                                        <h3><?= $escape(trim((string) $review['first_name'] . ' ' . (string) $review['last_name'])) ?></h3>
                                        <span class="rating-badge"><?= (int) $review['rating'] ?>/5</span>
                                    </header>
                                    <p><?= nl2br($escape((string) $review['comment'])) ?></p>
                                    <div class="review-meta">
                                        <span class="status-badge status-<?= $escape((string) $review['status']) ?>"><?= $escape(ucfirst((string) $review['status'])) ?></span>
                                        <time datetime="<?= $escape((string) $review['created_at']) ?>">Submitted <?= $escape(date('F j, Y', strtotime((string) $review['created_at']))) ?></time>
                                    </div>
                                </article>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($reviewPageCount > 1): ?>
                        <nav class="review-pagination" aria-label="Your review pages">
                            <?php if ($reviewPage > 1): ?>
                                <a class="pagination-button" href="<?= $escape($previousReviewUrl) ?>">Previous</a>
                            <?php else: ?>
                                <span class="pagination-button" aria-disabled="true">Previous</span>
                            <?php endif; ?>
                            <span class="pagination-status" aria-live="polite">
                                <?= (($reviewPage - 1) * $reviewsPerPage) + 1 ?>–<?= min($reviewPage * $reviewsPerPage, $reviewCount) ?> of <?= $reviewCount ?>
                            </span>
                            <?php if ($reviewPage < $reviewPageCount): ?>
                                <a class="pagination-button" href="<?= $escape($nextReviewUrl) ?>">Next 3</a>
                            <?php else: ?>
                                <span class="pagination-button" aria-disabled="true">Next 3</span>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
