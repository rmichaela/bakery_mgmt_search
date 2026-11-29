
<?php
require_once "auth.php";
require_login();

$message = "";
$userId = (int)$_SESSION["user_id"];
$search = trim($_GET["search"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["add_order"])) {
        $stmt = $pdo->prepare(
            "INSERT INTO orders
            (customer_id, product_name, quantity, order_date, total_amount, added_by, updated_by)
            VALUES
            (:customer_id, :product_name, :quantity, :order_date, :total_amount, :added_by, :updated_by)"
        );

        $stmt->execute([
            ":customer_id" => (int)$_POST["customer_id"],
            ":product_name" => trim($_POST["product_name"]),
            ":quantity" => (int)$_POST["quantity"],
            ":order_date" => $_POST["order_date"],
            ":total_amount" => $_POST["total_amount"],
            ":added_by" => $userId,
            ":updated_by" => $userId
        ]);

        $message = "Order added successfully!";
    }

    if (isset($_POST["update_order"])) {
        $stmt = $pdo->prepare(
            "UPDATE orders
             SET customer_id = :customer_id,
                 product_name = :product_name,
                 quantity = :quantity,
                 order_date = :order_date,
                 total_amount = :total_amount,
                 updated_by = :updated_by,
                 last_updated_by = :last_updated_by,
                 last_updated = NOW()
             WHERE order_id = :order_id"
        );

        $stmt->execute([
            ":customer_id" => (int)$_POST["customer_id"],
            ":product_name" => trim($_POST["product_name"]),
            ":quantity" => (int)$_POST["quantity"],
            ":order_date" => $_POST["order_date"],
            ":total_amount" => $_POST["total_amount"],
            ":updated_by" => $userId,
            ":last_updated_by" => $userId,
            ":order_id" => (int)$_POST["order_id"]
        ]);

        $message = "Order updated successfully!";
    }

    if (isset($_POST["delete_order"])) {
        $stmt = $pdo->prepare(
            "DELETE FROM orders WHERE order_id = :order_id"
        );

        $stmt->execute([
            ":order_id" => (int)$_POST["order_id"]
        ]);

        $message = "Order deleted successfully!";
    }
}

$customers = $pdo->query(
    "SELECT customer_id, customer_name
     FROM customers
     ORDER BY customer_name"
)->fetchAll(PDO::FETCH_ASSOC);

$sql = "
    SELECT
        o.*,
        c.customer_name,
        creator.username AS added_by_name,
        editor.username AS last_updated_by_name
    FROM orders o
    INNER JOIN customers c
        ON o.customer_id = c.customer_id
    LEFT JOIN users creator
        ON o.added_by = creator.user_id
    LEFT JOIN users editor
        ON o.last_updated_by = editor.user_id
";

if ($search !== "") {
    $sql .= "
        WHERE CAST(o.order_id AS CHAR) LIKE :search_id
        OR c.customer_name LIKE :search_customer
        OR o.product_name LIKE :search_product
        OR CAST(o.order_date AS CHAR) LIKE :search_date
    ";
}

$sql .= " ORDER BY o.order_id DESC";

$stmt = $pdo->prepare($sql);

if ($search !== "") {
    $searchValue = "%" . $search . "%";

    $stmt->execute([
        ":search_id" => $searchValue,
        ":search_customer" => $searchValue,
        ":search_product" => $searchValue,
        ":search_date" => $searchValue
    ]);
} else {
    $stmt->execute();
}

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | Bakery Management</title>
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
    <h2>Bakery Order Management</h2>

    <?php if ($message !== ""): ?>
        <p class="success"><?= h($message) ?></p>
    <?php endif; ?>

    <h3>Add Order</h3>

    <?php if (count($customers) === 0): ?>
        <p>Please add a customer before creating an order.</p>
    <?php else: ?>
        <form method="POST" class="inline-form">
            <select name="customer_id" required>
                <?php foreach ($customers as $customer): ?>
                    <option value="<?= (int)$customer["customer_id"] ?>">
                        <?= h($customer["customer_name"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="product_name" placeholder="Product name" required>
            <input type="number" name="quantity" placeholder="Quantity" min="1" required>
            <input type="date" name="order_date" required>
            <input type="number" name="total_amount" placeholder="Total amount" min="0" step="0.01" required>

            <button type="submit" name="add_order">Add Order</button>
        </form>
    <?php endif; ?>

    <h3>Search Order</h3>

    <form method="GET" class="inline-form">
        <input
            type="text"
            name="search"
            placeholder="Search by ID, customer, product, or date"
            value="<?= h($search) ?>"
        >
        <button type="submit">Search</button>
        <a href="orders.php">Clear</a>
    </form>

    <h3>Order Records</h3>

    <div class="table-wrapper">
        <table class="orders-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                    <th>Date Added</th>
                    <th>Added By</th>
                    <th>Last Updated By</th>
                    <th>Last Updated</th>
                    <th>Update</th>
                    <th>Delete</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($orders) > 0): ?>
                    <?php foreach ($orders as $order): ?>
                        <?php $formId = "update-order-" . (int)$order["order_id"]; ?>

                        <tr>
                            <td><?= (int)$order["order_id"] ?></td>

                            <td>
                                <select form="<?= h($formId) ?>" name="customer_id" required>
                                    <?php foreach ($customers as $customer): ?>
                                        <option
                                            value="<?= (int)$customer["customer_id"] ?>"
                                            <?= $customer["customer_id"] == $order["customer_id"] ? "selected" : "" ?>
                                        >
                                            <?= h($customer["customer_name"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>

                            <td>
                                <input
                                    form="<?= h($formId) ?>"
                                    type="text"
                                    name="product_name"
                                    value="<?= h($order["product_name"]) ?>"
                                    required
                                >
                            </td>

                            <td>
                                <input
                                    form="<?= h($formId) ?>"
                                    type="number"
                                    name="quantity"
                                    value="<?= (int)$order["quantity"] ?>"
                                    min="1"
                                    required
                                >
                            </td>

                            <td>
                                <input
                                    form="<?= h($formId) ?>"
                                    type="date"
                                    name="order_date"
                                    value="<?= h($order["order_date"]) ?>"
                                    required
                                >
                            </td>

                            <td>
                                <input
                                    form="<?= h($formId) ?>"
                                    type="number"
                                    name="total_amount"
                                    value="<?= h($order["total_amount"]) ?>"
                                    min="0"
                                    step="0.01"
                                    required
                                >
                            </td>

                            <td><?= h($order["date_added"] ?? "—") ?></td>

                            <td><?= h($order["added_by_name"] ?? "—") ?></td>

                            <td><?= h($order["last_updated_by_name"] ?? "—") ?></td>

                            <td><?= h($order["last_updated"] ?? "—") ?></td>

                            <td>
                                <form method="POST" id="<?= h($formId) ?>">
                                    <input
                                        type="hidden"
                                        name="order_id"
                                        value="<?= (int)$order["order_id"] ?>"
                                    >
                                    <button type="submit" name="update_order">Update</button>
                                </form>
                            </td>

                            <td>
                                <form method="POST" onsubmit="return confirm('Delete this order?');">
                                    <input
                                        type="hidden"
                                        name="order_id"
                                        value="<?= (int)$order["order_id"] ?>"
                                    >
                                    <button type="submit" name="delete_order">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="12">No order records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>
