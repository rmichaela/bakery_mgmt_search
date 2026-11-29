<?php
require_once "db.php";

if (!empty($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$error = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT user_id, first_name, last_name, username, password_hash
         FROM users WHERE username = :username OR email = :username LIMIT 1"
    );
    $stmt->execute([":username" => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password_hash"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = (int)$user["user_id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["first_name"] = $user["first_name"];
        $_SESSION["last_name"] = $user["last_name"];
        header("Location: index.php");
        exit;
    }
    $error = "Invalid username/email or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sweet Crumbs Bakery</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>Sweet Crumbs Bakery</h1>
    <p>Bakery Management System</p>
</header>
<main class="auth-card">
    <h2>Log In</h2>
    <?php if (isset($_GET["registered"])): ?><p class="success">Registration successful. Please log in.</p><?php endif; ?>
    <?php if ($error !== ""): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <form method="POST">
        <label>Username or Email</label>
        <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" required autofocus>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit">Log In</button>
    </form>
    <p>Don't have an account? <a href="register.php">Register</a></p>
</main>
</body>
</html>
