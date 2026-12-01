<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <div class="site-title">
            <h1>Welcome back,
                <span id="username"><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
            </h1>
        </div>
</body>
</html>