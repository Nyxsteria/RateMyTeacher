<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/../php/admin-guard.php';
$pdo = requireAdmin();
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$notice = trim((string) ($_GET['notice'] ?? ''));
$users = [];
$reviews = [];
$teachers = [];
$stats = ['users' => 0, 'teachers' => 0, 'reviews' => 0, 'pending' => 0];
$error = '';

try {
    $stats['users'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('Student', 'Teacher')")->fetchColumn();
    $stats['teachers'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Teacher'")->fetchColumn();
    $stats['reviews'] = (int) $pdo->query('SELECT COUNT(*) FROM teacher_reviews')->fetchColumn();
    $stats['pending'] = (int) $pdo->query("SELECT COUNT(*) FROM teacher_reviews WHERE status = 'pending'")->fetchColumn();

    $users = $pdo->query(
        "SELECT id, first_name, last_name, email, role, account_status
         FROM users WHERE role IN ('Student', 'Teacher')
         ORDER BY id DESC LIMIT 100"
    )->fetchAll();
    $reviews = $pdo->query(
        'SELECT r.id, r.rating, r.comment, r.status, r.created_at,
                t.first_name AS teacher_first_name, t.last_name AS teacher_last_name,
                s.first_name AS student_first_name, s.last_name AS student_last_name
         FROM teacher_reviews AS r
         JOIN users AS t ON t.id = r.teacher_user_id
         JOIN users AS s ON s.id = r.student_user_id
         ORDER BY CASE WHEN r.status = \'pending\' THEN 0 ELSE 1 END, r.created_at DESC
         LIMIT 100'
    )->fetchAll();
    $teachers = $pdo->query(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.account_status, t.verified
         FROM users AS u LEFT JOIN teachers AS t ON t.user_id = u.id
         WHERE u.role = 'Teacher'
         ORDER BY u.last_name, u.first_name LIMIT 100"
    )->fetchAll();
} catch (Throwable $e) {
    error_log('Administrator dashboard load failed: ' . $e->getMessage());
    $error = 'Some dashboard data could not be loaded. Check the database configuration and try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Administrator tools for RateMyTeacher.">
    <link rel="stylesheet" href="../styles/styles.css">
    <link rel="stylesheet" href="../styles/role-page.css">
    <style>
        .admin-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:1.25rem}
        .admin-stat{padding:1rem;background:#fff;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.12)}
        .admin-stat strong{display:block;color:#173b68;font-size:1.6rem}
        .admin-stat span{color:#617286;font-size:.9rem}
        .admin-table-wrap{overflow-x:auto;margin-top:1rem}
        .admin-table{width:100%;border-collapse:collapse;background:#fff;font-size:.9rem}
        .admin-table th,.admin-table td{padding:.75rem;text-align:left;vertical-align:top;border-bottom:1px solid #e2eaf2}
        .admin-table th{color:#173b68;background:#f3f7fb;white-space:nowrap}
        .admin-table td p{max-width:380px;white-space:pre-wrap;overflow-wrap:anywhere}
        .admin-table form{display:grid;gap:.45rem;min-width:150px}
        .admin-table input,.admin-table select{max-width:220px;padding:.5rem;border:1px solid #cbd5e1;border-radius:7px;font:inherit}
        .admin-table .action-button{padding:.45rem .8rem;font-size:.82rem}
        .admin-section{margin-top:1.25rem;scroll-margin-top:1rem}
        .admin-section h2{margin-bottom:.4rem}
        .admin-intro{margin:.5rem 0 1rem;color:#5b6472}
        @media(max-width:600px){.admin-table{min-width:780px}}
    </style>
    <title>Admin dashboard | RateMyTeacher</title>
</head>
<body>
<header class="site-header">
    <nav class="top-nav" aria-label="Main navigation">
        <a class="brand" href="admin.php">RateMyTeacher Admin</a>
        <ul>
            <li><a href="#users">Users</a></li>
            <li><a href="#reviews">Reviews</a></li>
            <li><a href="#teachers">Teachers</a></li>
            <li><a href="#reports">Reports</a></li>
            <li><form action="../php/logout.php" method="post"><input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>"><button class="action-button secondary" type="submit">Log out</button></form></li>
        </ul>
    </nav>
</header>
<main class="dashboard-shell">
    <section class="dashboard-heading">
        <span class="section-label">Administration</span>
        <h1>Admin dashboard</h1>
        <p>Manage user access, moderate reviews, maintain teacher profiles and export reports.</p>
    </section>
    <?php if ($notice !== ''): ?><p class="notice" role="status"><?= $escape($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="notice" role="alert"><?= $escape($error) ?></p><?php endif; ?>
    <section class="admin-stats" aria-label="Platform summary">
        <article class="admin-stat"><strong><?= $stats['users'] ?></strong><span>Student and teacher accounts</span></article>
        <article class="admin-stat"><strong><?= $stats['teachers'] ?></strong><span>Teacher accounts</span></article>
        <article class="admin-stat"><strong><?= $stats['reviews'] ?></strong><span>Total reviews</span></article>
        <article class="admin-stat"><strong><?= $stats['pending'] ?></strong><span>Reviews awaiting moderation</span></article>
    </section>

    <section class="dashboard-card admin-section" id="users" aria-labelledby="users-heading">
        <span class="section-label">Access management</span><h2 id="users-heading">Manage users</h2>
        <p class="admin-intro">The latest 100 student and teacher accounts are shown. Suspend an account to block sign-in.</p>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($users as $user): ?><tr>
            <td><?= $escape(trim((string) $user['first_name'] . ' ' . (string) $user['last_name'])) ?></td><td><?= $escape((string) $user['email']) ?></td><td><?= $escape((string) $user['role']) ?></td><td><?= $escape((string) $user['account_status']) ?></td>
            <td><form action="../php/admin-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="user_status"><input type="hidden" name="target_id" value="<?= (int) $user['id'] ?>"><select name="status" aria-label="Status for <?= $escape((string) $user['email']) ?>"><option value="Active" <?= $user['account_status'] === 'Active' ? 'selected' : '' ?>>Active</option><option value="Suspended" <?= $user['account_status'] === 'Suspended' ? 'selected' : '' ?>>Suspended</option></select><button class="action-button" type="submit">Save</button></form></td>
        </tr><?php endforeach; ?>
        <?php if ($users === []): ?><tr><td colspan="5">No user accounts found.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>

    <section class="dashboard-card admin-section" id="reviews" aria-labelledby="reviews-heading">
        <span class="section-label">Content moderation</span><h2 id="reviews-heading">Moderate reviews</h2>
        <p class="admin-intro">Pending reviews are listed first. Only accepted reviews are visible in public search.</p>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Review</th><th>Teacher</th><th>Student</th><th>Rating</th><th>Submitted</th><th>Moderation</th></tr></thead><tbody>
        <?php foreach ($reviews as $review): ?><tr>
            <td><strong>#<?= (int) $review['id'] ?></strong><p><?= $escape((string) $review['comment']) ?></p></td>
            <td><?= $escape(trim((string) $review['teacher_first_name'] . ' ' . (string) $review['teacher_last_name'])) ?></td>
            <td><?= $escape(trim((string) $review['student_first_name'] . ' ' . (string) $review['student_last_name'])) ?></td>
            <td><?= (int) $review['rating'] ?>/5</td><td><?= $escape((string) $review['created_at']) ?></td>
            <td><form action="../php/admin-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="review_status"><input type="hidden" name="target_id" value="<?= (int) $review['id'] ?>"><select name="status" aria-label="Moderation status for review <?= (int) $review['id'] ?>"><?php foreach (['pending' => 'Pending', 'accepted' => 'Accepted', 'rejected' => 'Rejected'] as $value => $label): ?><option value="<?= $value ?>" <?= $review['status'] === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select><button class="action-button" type="submit">Save</button></form></td>
        </tr><?php endforeach; ?>
        <?php if ($reviews === []): ?><tr><td colspan="6">No reviews found.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>

    <section class="dashboard-card admin-section" id="teachers" aria-labelledby="teachers-heading">
        <span class="section-label">Teacher records</span><h2 id="teachers-heading">Manage teacher records</h2>
        <p class="admin-intro">Edit the teacher name shown throughout the site and update verification status.</p>
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Account</th><th>Teacher profile</th><th>Account status</th><th>Verification</th></tr></thead><tbody>
        <?php foreach ($teachers as $teacher): ?><tr>
            <td><?= $escape((string) $teacher['email']) ?><br><?= $escape((string) $teacher['account_status']) ?></td>
            <td><form action="../php/admin-action.php" method="post"><input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="teacher_update"><input type="hidden" name="target_id" value="<?= (int) $teacher['id'] ?>"><label>First name<input name="first_name" maxlength="100" required value="<?= $escape((string) $teacher['first_name']) ?>"></label><label>Last name<input name="last_name" maxlength="100" required value="<?= $escape((string) $teacher['last_name']) ?>"></label><label>Verified<select name="verified"><option value="0" <?= (int) $teacher['verified'] === 0 ? 'selected' : '' ?>>Not verified</option><option value="1" <?= (int) $teacher['verified'] === 1 ? 'selected' : '' ?>>Verified</option></select></label><button class="action-button" type="submit">Save teacher</button></form></td>
            <td><?= $escape((string) $teacher['account_status']) ?></td><td><?= (int) $teacher['verified'] === 1 ? 'Verified' : 'Not verified' ?></td>
        </tr><?php endforeach; ?>
        <?php if ($teachers === []): ?><tr><td colspan="4">No teacher records found.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>

    <section class="dashboard-card admin-section" id="reports" aria-labelledby="reports-heading">
        <span class="section-label">Reporting</span><h2 id="reports-heading">Export review report</h2>
        <p class="admin-intro">Download a CSV of reviews for the selected date range. The export includes review status, rating, teacher, student and comment.</p>
        <form class="dashboard-form" action="../php/admin-report.php" method="get">
            <label for="report-from">From<input id="report-from" type="date" name="from" value="<?= date('Y-m-d', strtotime('-30 days')) ?>" required></label>
            <label for="report-to">To<input id="report-to" type="date" name="to" value="<?= date('Y-m-d') ?>" required></label>
            <button class="action-button" type="submit">Download CSV report</button>
        </form>
    </section>
</main>
</body>
</html>
