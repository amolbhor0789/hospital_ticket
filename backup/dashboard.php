
<?php
require_once 'includes/auth.php';
requireLogin();

$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];

$where = "";
$params = [];

if ($role === 'requester') {
    $where = "WHERE created_by = ?";
    $params[] = $userId;
} elseif ($role === 'staff') {
    $where = "WHERE assigned_to = ?";
    $params[] = $userId;
}

$stats = [];

foreach (['Total','Open','Assigned','In Progress','Resolved','Closed'] as $status) {
    if ($status === 'Total') {
        $sql = "SELECT COUNT(*) FROM tickets $where";
    } else {
        $sql = "SELECT COUNT(*) FROM tickets " .
               ($where ? $where . " AND" : "WHERE") .
               " status = ?";
    }

    $stmt = $pdo->prepare($sql);
    $values = $params;

    if ($status !== 'Total') {
        $values[] = $status;
    }

    $stmt->execute($values);
    $stats[$status] = $stmt->fetchColumn();
}

$stmt = $pdo->prepare("
    SELECT t.*, d.department_name, u.name AS creator
    FROM tickets t
    LEFT JOIN departments d ON d.id = t.department_id
    JOIN users u ON u.id = t.created_by
    $where
    ORDER BY t.created_at DESC
    LIMIT 10
");
$stmt->execute($params);
$tickets = $stmt->fetchAll();
?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hospital Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-3">
    <a class="navbar-brand" href="dashboard.php">
        Hospital Ticket System
    </a>
    <div class="text-white">
        <?= e($_SESSION['name']) ?>
        <a href="logout.php" class="btn btn-sm btn-light ms-3">
            Logout
        </a>
    </div>

</nav>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between mb-4">
        <div>
            <h3>Dashboard</h3>
            <p class="text-muted">Ticket overview</p>
        </div>
        <a href="create_ticket.php" class="btn btn-primary">
            + Create Ticket
        </a>
        
    <?php if ($_SESSION['role'] === 'admin'): ?>
<a href="admin_users.php" class="btn btn-primary">
    User Approval Management
</a>
<?php endif; ?>
    
    </div>

    <div class="row g-3 mb-4">
        <?php
        $colors = [
            'Total' => 'primary',
            'Open' => 'danger',
            'Assigned' => 'info',
            'In Progress' => 'warning',
            'Resolved' => 'success',
            'Closed' => 'secondary'
        ];
        ?>

        <?php foreach ($stats as $name => $count): ?>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h6 class="text-muted"><?= e($name) ?></h6>
                        <h2 class="text-<?= $colors[$name] ?>">
                            <?= (int)$count ?>
                        </h2>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Recent Tickets</h5>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ticket No.</th>
                        <th>Title</th>
                        <th>Department</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tickets as $ticket): ?>
                    <tr>
                        <td><?= e($ticket['ticket_no']) ?></td>
                        <td><?= e($ticket['title']) ?></td>
                        <td><?= e($ticket['department_name'] ?? '-') ?></td>
                        <td><?= e($ticket['priority']) ?></td>
                        <td><?= e($ticket['status']) ?></td>
                        <td>
                            <a href="view_ticket.php?id=<?= (int)$ticket['id'] ?>"
                               class="btn btn-sm btn-outline-primary">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$tickets): ?>
                    <tr>
                        <td colspan="6" class="text-center p-4">
                            No tickets found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
