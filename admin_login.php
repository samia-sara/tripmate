<?php
session_start();
require_once 'DBconnect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $statement = $conn->prepare('SELECT admin_id, name, password FROM admin WHERE email = ?');
    $statement->bind_param('s', $email);
    $statement->execute();
    $admin = $statement->get_result()->fetch_assoc();
    $statement->close();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['name'];
        header('Location: admin_dashboard.php');
        exit();
    }

    $message = 'Invalid administrator email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Login | TripMate</title>
    <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body class="auth-page">
    <main class="auth-container admin-auth">
        <section class="auth-info">
            <div class="logo">Trip<span>Mate</span></div>
            <h1>Admin access</h1>
            <p>Sign in to manage TripMate requests.</p>
        </section>
        <section class="auth-form-container">
            <form class="auth-form" method="post">
                <h2>Admin Login</h2>
                <p class="subtitle">Sign in to continue</p>
                <?php if ($message): ?><div class="message error"><?= htmlspecialchars($message) ?></div><?php endif; ?>
                <div class="form-group"><label for="email">Email</label><input id="email" name="email" type="email" required></div>
                <div class="form-group"><label for="password">Password</label><input id="password" name="password" type="password" required></div>
                <button class="auth-button" type="submit">Login</button>
                <p class="login-link"><a href="login.php">Student login</a></p>
            </form>
        </section>
    </main>
</body>
</html>
