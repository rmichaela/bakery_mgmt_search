<?php
require_once "db.php";

$errors = [];
$firstName = "";
$lastName = "";
$email = "";
$username = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $firstName = trim($_POST["first_name"] ?? "");
    $lastName = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($firstName === "" || $lastName === "" || $email === "" || $username === "" || $password === "") {
        $errors[] = "Please complete all required fields.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match.";
    }

    if (!$errors) {
        $check = $pdo->prepare("SELECT user_id FROM users WHERE username = :username OR email = :email");
        $check->execute([":username" => $username, ":email" => $email]);
        if ($check->fetch()) {
            $errors[] = "That username or email is already registered.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (first_name, last_name, email, username, password_hash)
                 VALUES (:first_name, :last_name, :email, :username, :password_hash)"
            );
            $stmt->execute([
                ":first_name" => $firstName,
                ":last_name" => $lastName,
                ":email" => $email,
                ":username" => $username,
                ":password_hash" => $passwordHash,
            ]);
            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Sweet Crumbs Bakery</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>Sweet Crumbs Bakery</h1>
    <p>Create your account</p>
</header>
<main class="auth-card">
    <h2>User Registration</h2>
    <?php foreach ($errors as $error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endforeach; ?>
    <form method="POST">
        <label>First Name *</label>
        <input type="text" name="first_name" value="<?= htmlspecialchars($firstName) ?>" required>
        <label>Last Name *</label>
        <input type="text" name="last_name" value="<?= htmlspecialchars($lastName) ?>" required>
        <label>Email *</label>
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        <label>Username *</label>
        <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" required>
        <label>Password * (minimum 8 characters)</label>
        <input type="password" name="password" minlength="8" required>
        <label>Confirm Password *</label>
        <input type="password" name="confirm_password" minlength="8" required>
        <button type="submit">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Log in</a></p>
</main>
</body>
</html>
