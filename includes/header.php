<?php
require_once __DIR__ . "/auth.php";
requireLogin();

$pageTitle = $pageTitle ?? "Hospital Support System";
$role = $_SESSION["role"];
$name = $_SESSION["name"];

$isAdmin = ($role === "admin");
$base = $isAdmin ? "../" : "../";
$dashboard = $isAdmin
    ? "dashboard.php"
    : "../user/dashboard.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link href="/hospital-support/assets/css/style.css"
          rel="stylesheet">
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark hospital-navbar">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold"
           href="<?= htmlspecialchars($dashboard) ?>">
            <i class="bi bi-hospital"></i>
            Hospital Support
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#topNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="topNavbar">
            <div class="ms-auto text-white d-flex align-items-center gap-3">
                <span>
                    <i class="bi bi-person-circle"></i>
                    <?= htmlspecialchars($name) ?>
                </span>

                <form method="POST" action="/hospital-support/logout.php">
                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars(csrfToken()) ?>">
                    <button class="btn btn-light btn-sm">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <aside class="col-lg-2 sidebar p-3">
            <div class="sidebar-title">MAIN MENU</div>

            <?php if ($isAdmin): ?>
                <a href="/hospital-support/admin/dashboard.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>

                <a href="/hospital-support/admin/tickets.php">
                    <i class="bi bi-ticket-perforated"></i> All Tickets
                </a>
            <?php else: ?>
                <a href="/hospital-support/user/dashboard.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>

                <a href="/hospital-support/user/create-ticket.php">
                    <i class="bi bi-plus-circle"></i> Create Ticket
                </a>
            <?php endif; ?>
        </aside>

        <main class="col-lg-10 main-content p-4">