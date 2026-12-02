<?php

declare(strict_types=1);

require_once __DIR__ . '/../php/session.php';

if (($_SESSION['logged_in'] ?? false) !== true) {
    header('Location: login.html');
    exit;
}

$firstName = (string) ($_SESSION['first_name'] ?? $_SESSION['username'] ?? 'User');
$role = (string) ($_SESSION['role'] ?? 'Student');
$isTeacher = $role === 'Teacher';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Your RateMyTeacher dashboard for sharing and reviewing teacher feedback.">
    <link rel="stylesheet" href="../styles/styles.css">
    <title>Dashboard | RateMyTeacher</title>
    <style>
        .dashboard-shell{width:min(1200px,92%);margin:2.5rem auto 4rem;color:#111827}
        .dashboard-heading{margin-bottom:1.5rem;color:#fff}
        .dashboard-heading h1{font-size:clamp(2rem,4vw,3rem);margin-bottom:.4rem}
        .dashboard-heading p{color:#eef2ff}
        .dashboard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:1.25rem;align-items:start}
        .dashboard-card{background:rgba(255,255,255,.97);border-radius:18px;padding:1.5rem;box-shadow:0 10px 30px rgba(0,0,0,.15)}
        .dashboard-card h2{color:#1e3a8a;margin-bottom:.5rem;font-size:1.35rem}
        .dashboard-card>p,.muted{color:#5b6472;line-height:1.55}
        .section-label{display:inline-block;margin-bottom:.55rem;color:#2563eb;font-size:.78rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
        .dashboard-form{display:grid;gap:.9rem;margin-top:1.1rem}
        .dashboard-form label{display:grid;gap:.35rem;color:#273449;font-weight:600}
        .dashboard-form input,.dashboard-form select,.dashboard-form textarea{width:100%;padding:.75rem .85rem;border:1px solid #cbd5e1;border-radius:9px;background:#fff;color:#111827;font:inherit}
        .dashboard-form textarea{min-height:120px;resize:vertical}
        .dashboard-form :disabled{opacity:.72;cursor:not-allowed}
        .action-button{border:0;border-radius:999px;padding:.75rem 1.15rem;background:#1d4ed8;color:#fff;font:inherit;font-weight:700}
        .action-button.secondary{background:#475569}
        .action-button.danger{background:#b91c1c}
        .action-row{display:flex;flex-wrap:wrap;gap:.6rem}
        .notice{margin-top:1rem;padding:.8rem 1rem;border-left:4px solid #f59e0b;border-radius:8px;background:#fffbeb;color:#713f12;font-size:.92rem;line-height:1.5}
        .empty-state{margin-top:1rem;padding:1rem;border:1px dashed #94a3b8;border-radius:12px;color:#5b6472;background:#f8fafc}
        .workflow-list{padding-left:1.2rem;margin:.9rem 0;color:#465164;line-height:1.7}
        .top-nav{display:flex;justify-content:space-between;align-items:center;gap:1rem;max-width:1200px;margin:auto;padding:1rem 2rem}
        .brand{color:#1e3a8a;font-size:1.15rem;font-weight:700;text-decoration:none}
        .top-nav ul{display:flex;gap:1.25rem;align-items:center;list-style:none;margin:0;padding:0}
        @media(max-width:600px){.top-nav{padding:1rem;align-items:flex-start;flex-direction:column}.top-nav ul{gap:1rem;flex-wrap:wrap}.dashboard-shell{margin-top:1.5rem}.dashboard-card{padding:1.15rem}}
    </style>
</head>
<body>
<header>
    <nav class="top-nav" aria-label="Main navigation">
        <a class="brand" href="home.php">RateMyTeacher</a>
        <ul>
            <li><a href="home.php" aria-current="page">Dashboard</a></li>
            <li><a href="profile.php">Profile</a></li>
            <li><a href="../php/logout.php">Log out</a></li>
        </ul>
    </nav>
</header>
<main class="dashboard-shell">
    <section class="dashboard-heading" aria-labelledby="welcome-heading">
        <span class="section-label" style="color:#bfdbfe">Your dashboard</span>
        <h1 id="welcome-heading">Welcome back, <?= $escape($firstName) ?>.</h1>
        <p>You’re signed in as a <strong><?= $escape($role) ?></strong>. Use RateMyTeacher to share constructive feedback and support better teaching.</p>
    </section>

    <?php if ($isTeacher): ?>
        <section class="dashboard-grid" aria-label="Teacher dashboard">
            <article class="dashboard-card">
                <span class="section-label">Teacher tools</span>
                <h2>Review feedback</h2>
                <p>Read student reviews and respond when a review needs changes. A returned comment should explain what the student needs to revise.</p>
                <ol class="workflow-list">
                    <li>Read the review and check it follows the community guidelines.</li>
                    <li>Approve it for publication, or reject/return it with a clear comment.</li>
                    <li>The student can see the decision and edit a returned review.</li>
                </ol>
                <div class="notice">Review moderation will become available when the reviews database and moderation endpoint are connected.</div>
            </article>
            <article class="dashboard-card">
                <span class="section-label">Moderation queue</span>
                <h2>Reviews awaiting your attention</h2>
                <p class="muted">The database-backed review queue will appear here.</p>
                <div class="empty-state" role="status">No review records are connected yet.</div>
                <form class="dashboard-form" aria-label="Review moderation controls">
                    <label for="teacher-response">Comment to the student
                        <textarea id="teacher-response" name="teacher_comment" placeholder="Explain what should be changed before resubmission." disabled></textarea>
                    </label>
                    <div class="action-row">
                        <button class="action-button" type="button" disabled>Approve review</button>
                        <button class="action-button danger" type="button" disabled>Reject and return</button>
                    </div>
                </form>
            </article>
        </section>
    <?php else: ?>
        <section class="dashboard-grid" aria-label="Student dashboard">
            <article class="dashboard-card">
                <span class="section-label">Share feedback</span>
                <h2>Write a teacher review</h2>
                <p>Keep feedback specific, respectful, and focused on your learning experience. Your review can be edited if a teacher returns it with a comment.</p>
                <form class="dashboard-form" aria-label="New teacher review">
                    <label for="teacher-id">Teacher
                        <select id="teacher-id" name="teacher_id" required disabled>
                            <option value="">Teacher choices will load from the database</option>
                        </select>
                    </label>
                    <label for="review-rating">Overall rating
                        <select id="review-rating" name="rating" required disabled>
                            <option value="">Choose a rating</option>
                            <option value="5">5 — Excellent</option>
                            <option value="4">4 — Very good</option>
                            <option value="3">3 — Good</option>
                            <option value="2">2 — Needs improvement</option>
                            <option value="1">1 — Poor</option>
                        </select>
                    </label>
                    <label for="review-comment">Your review
                        <textarea id="review-comment" name="comment" minlength="20" maxlength="3000" placeholder="Describe your experience and what helped or could be improved." required disabled></textarea>
                    </label>
                    <button class="action-button" type="button" disabled>Submit review</button>
                </form>
                <div class="notice">This is the review form layout. Submission will be enabled after the database schema and secure review handler are connected.</div>
            </article>
            <article class="dashboard-card">
                <span class="section-label">Your activity</span>
                <h2>Your reviews</h2>
                <p>Track each review’s status. If a teacher returns one for changes, you’ll see their comment and be able to edit and resubmit it.</p>
                <div class="empty-state" role="status">Your submitted reviews will appear here once connected to the database.</div>
                <div class="dashboard-form" aria-label="Review editing placeholder">
                    <label for="edit-review-comment">Edit a returned review
                        <textarea id="edit-review-comment" name="edited_comment" placeholder="Select one of your returned reviews to edit it." disabled></textarea>
                    </label>
                    <div class="action-row">
                        <button class="action-button secondary" type="button" disabled>Save changes</button>
                        <button class="action-button" type="button" disabled>Resubmit for review</button>
                    </div>
                </div>
            </article>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
