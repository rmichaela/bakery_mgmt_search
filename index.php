<?php
require_once "auth.php";
require_login();

$totalCustomers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bakery Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>Sweet Crumbs Bakery</h1>
    <p>Bakery Management System</p>
</header>
<nav>
    <a href="index.php">Home</a>
    <a href="customers.php">Customers</a>
    <a href="orders.php">Orders</a>
    <a href="logout.php">Logout (<?= h(current_user_name()) ?>)</a>
</nav>
<main>
    <h2>Welcome, <?= h(current_user_name()) ?>!</h2>
    <p>Manage your customers and bakery orders in one place.</p>
    <section class="dashboard">
        <div class="dashboard-card"><h3>Total Customers</h3><p><?= (int)$totalCustomers ?></p></div>
        <div class="dashboard-card"><h3>Total Orders</h3><p><?= (int)$totalOrders ?></p></div>
    </section>
    <section class="quick-links">
        <h2>Management</h2>
        <a class="action-link" href="customers.php">Manage Customers</a>
        <a class="action-link" href="orders.php">Manage Orders</a>
    </section>
</main>
<footer><p>Sweet Crumbs Bakery Management System</p></footer>
</body>
</html>
