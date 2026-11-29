<?php
require_once "db.php";

function require_login(): void {
    if (empty($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }
}

function current_user_name(): string {
    return trim(($_SESSION["first_name"] ?? "") . " " . ($_SESSION["last_name"] ?? ""));
}

function h($value): string {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>
