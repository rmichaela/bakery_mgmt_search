
<?php
require_once "auth.php";
require_login();

$message = "";
$userId = (int)$_SESSION["user_id"];
$search = trim($_GET["search"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["add_customer"])) {
        $stmt = $pdo->prepare(
            "INSERT INTO customers (customer_name, contact_number, email, added_by, updated_by)
             VALUES (:name, :contact, :email, :added_by, :updated_by)"
        );

        $stmt->execute([
            ":name" => trim($_POST["customer_name"]),
            ":contact" => trim($_POST["contact_number"] ?? ""),
            ":email" => trim($_POST["email"] ?? ""),
            ":added_by" => $userId,
            ":updated_by" => $userId
        ]);

        $message = "Customer added successfully!";
    } elseif (isset($_POST["update_customer"])) {
        $stmt = $pdo->prepare(
            "UPDATE customers
             SET customer_name = :name,
                 contact_number = :contact,
                 email = :email,
                 updated_by = :updated_by,
                 last_updated_by = :last_updated_by,
                 last_updated = NOW()
             WHERE customer_id = :id"
        );

        $stmt->execute([
            ":name" => trim($_POST["customer_name"]),
            ":contact" => trim($_POST["contact_number"] ?? ""),
            ":email" => trim($_POST["email"] ?? ""),
            ":updated_by" => $userId,
            ":last_updated_by" => $userId,
            ":id" => (int)$_POST["customer_id"]
        ]);

        $message = "Customer updated successfully!";
    } elseif (isset($_POST["delete_customer"])) {
        $stmt = $pdo->prepare(
            "DELETE FROM customers WHERE customer_id = :id"
        );

        $stmt->execute([
            ":id" => (int)$_POST["customer_id"]
        ]);

        $message = "Customer deleted successfully!";
    }
}

$sql = "SELECT c.*,
               creator.username AS added_by_name,
               editor.username AS updated_by_name
        FROM customers c
        LEFT JOIN users creator ON c.added_by = creator.user_id
        LEFT JOIN users editor ON c.last_updated_by = editor.user_id";

if ($search !== "") {
    $sql .= " WHERE c.customer_name LIKE :search
              OR c.contact_number LIKE :search
              OR c.email LIKE :search";
}

$sql .= " ORDER BY c.customer_id DESC";

$stmt = $pdo->prepare($sql);

if ($search !== "") {
    $stmt->bindValue(":search", "%" . $search . "%");
}

$stmt->execute();
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers | Bakery Management</title>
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
    <h2>Customer Management</h2>

    <?php if ($message !== ""): ?>
        <p class="success"><?= h($message) ?></p>
    <?php endif; ?>

    <h3>Add Customer</h3>

    <form method="POST" class="inline-form">
        <input type="text" name="customer_name" placeholder="Customer name" required>
        <input type="text" name="contact_number" placeholder="Contact number">
        <input type="email" name="email" placeholder="Email address">
        <button type="submit" name="add_customer">Add Customer</button>
    </form>

    <h3>Search Customers</h3>

    <form method="GET" class="inline-form">
        <input
            type="text"
            name="search"
            placeholder="Search by name, contact number, or email"
            value="<?= h($search) ?>"
        >
        <button type="submit">Search</button>
        <a href="customers.php">Clear</a>
    </form>

    <h3>Customer Records</h3>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Contact</th>
                <th>Email</th>
                <th>Date Added</th>
                <th>Added By</th>
                <th>Last Updated By</th>
                <th>Last Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($customers as $customer): ?>
                <tr>
                    <td><?= (int)$customer["customer_id"] ?></td>
                    <td colspan="3">
                        <form method="POST" class="record-form">
                            <input type="hidden" name="customer_id" value="<?= (int)$customer["customer_id"] ?>">
                            <input type="text" name="customer_name" value="<?= h($customer["customer_name"]) ?>" required>
                            <input type="text" name="contact_number" value="<?= h($customer["contact_number"]) ?>">
                            <input type="email" name="email" value="<?= h($customer["email"]) ?>">
                            <button type="submit" name="update_customer">Update</button>
                        </form>
                    </td>
                    <td><?= h($customer["date_added"]) ?></td>
                    <td><?= h($customer["added_by_name"] ?? "Unknown") ?></td>
                    <td><?= h($customer["updated_by_name"] ?? "Not updated") ?></td>
                    <td><?= h($customer["last_updated"] ?? "Not updated") ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this customer?');">
                            <input type="hidden" name="customer_id" value="<?= (int)$customer["customer_id"] ?>">
                            <button type="submit" name="delete_customer">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($customers) === 0): ?>
                <tr>
                    <td colspan="9">No customer records found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</main>

</body>
</html>
