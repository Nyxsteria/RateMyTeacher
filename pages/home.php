<?php

declare(strict_types=1);

require_once '../php/session.php';

/*
|--------------------------------------------------------------------------
| REQUIRE LOGIN
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['logged_in'] !== true
) {
    header('Location: login.html');
    exit;
}

/*
|--------------------------------------------------------------------------
| USER DATA
|--------------------------------------------------------------------------
*/

$first_name = $_SESSION['first_name'] ?? 'User';
$role = $_SESSION['role'] ?? 'Student';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../styles/styles.css">

    <title>Rate My Teacher | Home</title>

</head>

<header>

    <nav>

        <ul>

            <li><a href="home.php">Home</a></li>

            <li><a href="profile.php">Profile</a></li>

            <li><a href="logout.php">Logout</a></li>

        </ul>

    </nav>

</header>
<body>

    <div class="site-title">

        <h1>
            Welcome back,
            <span id="first_name">
                <?php echo htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </h1>

        <p>
            Logged in as:
            <strong>
                <?php echo htmlspecialchars($role, ENT_QUOTES, 'UTF-8'); ?>
            </strong>
        </p>

    </div>

</body>

</html>
