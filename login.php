<?php
require_once __DIR__ . "/includes/init.php";

if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please fill in all fields.";
    } else {

        // (اختياري لكن جيد)
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } else {
            $stmt = db()->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {

                // هنا التعديل المهم:
                // استبدلنا $_SESSION['user_id'] بـ login($user['id'])
                login($user['id']);

                header("Location: index.php?u=" . $user['id']);
                exit;

            } else {
                $error = "Invalid email or password";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-body">

<div class="auth-container auth-container--narrow">
    <h2>Login</h2>

    <?php if ($error): ?>
        <p style="color:red"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" placeholder="Email" required>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Password" required>
        </div>

        <button class="btn btn-primary btn-full" type="submit">Login</button>

    </form>

    <p class="auth-switch">
        Don't have an account? <a href="register.php">Create one</a>
    </p>

</div>

</body>
</html>