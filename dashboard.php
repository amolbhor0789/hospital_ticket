
<?php
require_once 'includes/auth.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

// Filter inputs
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';
$department = $_GET['department'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$statuses = [
    'Open', 'Assigned', 'In Progress', 'Resolved', 'Closed'
];

$priorities = [
    'Low', 'Medium', 'High', 'Critical'
];

// Validate filters
if (!in_array($status, $statuses, true)) {
    $status = '';
}

if (!in_array($priority, $priorities, true)) {
    $priority = '';
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $dateFrom = '';
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $dateTo = '';
}

if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
    $dateFrom = '';
    $dateTo = '';
}

// Base permission filters
$where = [];
$params = [];

if ($role === 'requester') {
    $where[] = "t.created_by = ?";
    $params[] = $userId;
} elseif ($role === 'staff') {
    $where[] = "t.assigned_to = ?";
    $params[] = $userId;
} elseif ($role === 'head') {
    $where[] = "t.department_id = ?";
    $params[] = (int)$_SESSION['department_id'];
}

// Search
if ($search !== '') {
    $where[] = "(t.title LIKE ? OR t.ticket_no LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Status filter
if ($status !== '') {
    $where[] = "t.status = ?";
    $params[] = $status;
}

// Priority filter
if ($priority !== '') {
    $where[] = "t.priority = ?";
    $params[] = $priority;
}

// Department filter
if ($department !== '' && ctype_digit($department)) {
    $where[] = "t.department_id = ?";
    $params[] = (int)$department;
}

// Date filters
if ($dateFrom !== '') {
    $where[] = "t.created_at >= ?";
    $params[] = $dateFrom . ' 00:00:00';
}

if ($dateTo !== '') {
    $where[] = "t.created_at < DATE_ADD(?, INTERVAL 1 DAY)";
    $params[] = $dateTo;
}

$whereSQL = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

// Departments
$departments = $pdo->query("
    SELECT * FROM departments ORDER BY department_name
")->fetchAll();

// Dashboard statistics using selected filters
$stats = [];

foreach ([
    'Total',
    'Open',
    'Assigned',
    'In Progress',
    'Resolved',
    'Closed'
] as $s) {

    $sql = "SELECT COUNT(*) FROM tickets t $whereSQL";
    $values = $params;

    if ($s !== 'Total') {
        $sql .= $whereSQL ? " AND t.status = ?" : " WHERE t.status = ?";
        $values[] = $s;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);

    $stats[$s] = (int)$stmt->fetchColumn();
}

// Recent filtered tickets
$stmt = $pdo->prepare("
    SELECT
        t.*,
        d.department_name,
        creator.name AS creator_name,
        assigned.name AS assigned_name
    FROM tickets t
    LEFT JOIN departments d ON d.id = t.department_id
    LEFT JOIN users creator ON creator.id = t.created_by
    LEFT JOIN users assigned ON assigned.id = t.assigned_to
    $whereSQL
    ORDER BY t.created_at DESC
    LIMIT 10
");

$stmt->execute($params);
$tickets = $stmt->fetchAll();

function badgeColor($value) {
    $colors = [
        'Open' => 'danger',
        'Assigned' => 'info',
        'In Progress' => 'warning',
        'Resolved' => 'success',
        'Closed' => 'secondary',
        'Low' => 'success',
        'Medium' => 'info',
        'High' => 'warning',
        'Critical' => 'danger'
    ];

    return $colors[$value] ?? 'secondary';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Hospital Ticket Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-3">

<a href="dashboard.php" class="navbar-brand">
Hospital Ticket Management
</a>

<div class="text-white">
<?= e($_SESSION['name']) ?>

<a href="logout.php" class="btn btn-light btn-sm ms-2">
Logout
</a>
</div>

</nav>

<div class="container-fluid p-4">

<!-- Dashboard Header -->

<div class="d-flex justify-content-between align-items-center mb-4">

<div>
<h3>Dashboard</h3>
<p class="text-muted mb-0">
Hospital Ticket Overview
</p>
<?php if ($_SESSION['role'] === 'admin'): ?>
<a href="admin_users.php" class="btn btn-outline-primary">
    User Approval Management
</a>
<?php endif; ?>
</div>

<div class="d-flex gap-2">

<a href="tickets.php" class="btn btn-outline-primary">
All Tickets
</a>

<a href="create_ticket.php" class="btn btn-primary">
+ Create Ticket
</a>


</div>



</div>

<!-- Filters -->

<div class="card shadow-sm border-0 mb-4">

<div class="card-header bg-white">
<h5 class="mb-0">Filter Tickets</h5>
</div>

<div class="card-body">

<form method="GET">

<div class="row g-3">

<div class="col-md-4">
<label class="form-label">Search</label>

<input type="text"
name="search"
class="form-control"
placeholder="Ticket title or ticket number"
value="<?= e($search) ?>">

</div>

<div class="col-md-2">
<label class="form-label">Status</label>

<select name="status" class="form-select">
<option value="">All Status</option>

<?php foreach ($statuses as $s): ?>
<option value="<?= e($s) ?>"
<?= $status === $s ? 'selected' : '' ?>>
<?= e($s) ?>
</option>
<?php endforeach; ?>

</select>
</div>

<div class="col-md-2">
<label class="form-label">Priority</label>

<select name="priority" class="form-select">
<option value="">All Priorities</option>

<?php foreach ($priorities as $p): ?>
<option value="<?= e($p) ?>"
<?= $priority === $p ? 'selected' : '' ?>>
<?= e($p) ?>
</option>
<?php endforeach; ?>

</select>
</div>

<div class="col-md-4">
<label class="form-label">Department</label>

<select name="department" class="form-select">
<option value="">All Departments</option>

<?php foreach ($departments as $d): ?>
<option value="<?= (int)$d['id'] ?>"
<?= $department === (string)$d['id'] ? 'selected' : '' ?>>
<?= e($d['department_name']) ?>
</option>
<?php endforeach; ?>

</select>
</div>

<div class="col-md-3">
<label class="form-label">Date From</label>
<input type="date" name="date_from"
class="form-control"
value="<?= e($dateFrom) ?>">
</div>

<div class="col-md-3">
<label class="form-label">Date To</label>
<input type="date" name="date_to"
class="form-control"
value="<?= e($dateTo) ?>">
</div>

<div class="col-md-6 d-flex align-items-end gap-2">

<button type="submit" class="btn btn-primary">
Apply Filters
</button>

<a href="dashboard.php" class="btn btn-outline-secondary">
Reset Filters
</a>

</div>

</div>

</form>

</div>
</div>

<!-- Statistics -->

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

<div class="card shadow-sm border-0 h-100">

<div class="card-body">

<h6 class="text-muted"><?= e($name) ?></h6>

<h2 class="text-<?= $colors[$name] ?>">
<?= $count ?>
</h2>

</div>
</div>
</div>

<?php endforeach; ?>

</div>

<!-- Ticket Table -->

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
<th>Created By</th>

<th>Priority</th>
<th>Status</th>
<th>Date</th>
<th>Action</th>
</tr>

</thead>

<tbody>

<?php foreach ($tickets as $ticket): ?>

<tr>

<td>
<strong><?= e($ticket['ticket_no']) ?></strong>
</td>

<td><?= e($ticket['title']) ?></td>

<td><?= e($ticket['department_name'] ?? '-') ?></td>

<td><?= e($ticket['creator_name'] ?? '-') ?></td>

<!-- <td><?= e($ticket['assigned_name'] ?? 'Unassigned') ?></td> -->



<td>
<span class="badge bg-<?= badgeColor($ticket['priority']) ?>">
<?= e($ticket['priority']) ?>
</span>
</td>

<td>
<span class="badge bg-<?= badgeColor($ticket['status']) ?>">
<?= e($ticket['status']) ?>
</span>
</td>

<td><?= e($ticket['created_at']) ?></td>

<td>
<a href="view_ticket.php?id=<?= (int)$ticket['id'] ?>"
class="btn btn-sm btn-outline-primary">
View
</a>
</td>
<td>

<?php if (
    (int)$ticket['created_by'] === $userId &&
    $ticket['status'] === 'Open'
): ?>

<a href="edit_ticket.php?id=<?= (int)$ticket['id'] ?>"
class="btn btn-sm btn-outline-warning">
Edit
</a>

<?php endif; ?>
</td>
<td>
    <?php if  (in_array($_SESSION['role'], ['admin','head'], true)):?>

<form action="assign_ticket.php" method="POST"
      class="d-inline">

    <input type="hidden" name="csrf_token"
           value="<?= e(csrfToken()) ?>">

    <input type="hidden" name="id"
           value="<?= (int)$ticket['id'] ?>">

    <button type="submit"
            class="btn btn-sm btn-outline-success">
        Assign Head
    </button>

</form>

<?php endif; ?>
    </td>


</tr>

<?php endforeach; ?>

<?php if (!$tickets): ?>

<tr>
<td colspan="9" class="text-center py-4">
No tickets found for selected filters.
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
