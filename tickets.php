
<?php
require_once 'includes/auth.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

// Search and filters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';

$allowedStatuses = [
    'Open', 'Assigned', 'In Progress', 'Resolved', 'Closed'
];

$allowedPriorities = [
    'Low', 'Medium', 'High', 'Critical'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

if (!in_array($priority, $allowedPriorities, true)) {
    $priority = '';
}

// Role-based access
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

// Search by title or ticket number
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

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Pagination
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM tickets t
    $whereSQL
");

$countStmt->execute($params);

$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRecords / $limit));

$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

// Fetch tickets
$sql = "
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
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

function statusColor($status) {
    return [
        'Open' => 'danger',
        'Assigned' => 'info',
        'In Progress' => 'warning',
        'Resolved' => 'success',
        'Closed' => 'secondary'
    ][$status] ?? 'secondary';
}

function priorityColor($priority) {
    return [
        'Low' => 'success',
        'Medium' => 'info',
        'High' => 'warning',
        'Critical' => 'danger'
    ][$priority] ?? 'secondary';
}

function pageUrl($page) {
    $query = $_GET;
    $query['page'] = $page;

    return 'tickets.php?' . http_build_query($query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Manage Hospital Tickets</title>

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

<div class="d-flex justify-content-between align-items-center mb-4">

<div>
<h3>Manage Tickets</h3>
<p class="text-muted mb-0">
Search, filter and manage hospital tickets
</p>
</div>

<a href="create_ticket.php" class="btn btn-primary">
+ Create Ticket
</a>

</div>

<!-- Search and Filter -->

<div class="card border-0 shadow-sm mb-4">

<div class="card-body">

<form method="GET" class="row g-3">

<div class="col-md-4">

<label class="form-label">Search Ticket</label>

<input type="text"
name="search"
class="form-control"
placeholder="Search title or ticket number..."
value="<?= e($search) ?>">

</div>

<div class="col-md-3">

<label class="form-label">Filter by Status</label>

<select name="status" class="form-select">

<option value="">All Status</option>

<?php foreach ($allowedStatuses as $s): ?>

<option value="<?= e($s) ?>"
<?= $status === $s ? 'selected' : '' ?>>
<?= e($s) ?>
</option>

<?php endforeach; ?>

</select>

</div>

<div class="col-md-3">

<label class="form-label">Filter by Priority</label>

<select name="priority" class="form-select">

<option value="">All Priorities</option>

<?php foreach ($allowedPriorities as $p): ?>

<option value="<?= e($p) ?>"
<?= $priority === $p ? 'selected' : '' ?>>
<?= e($p) ?>
</option>

<?php endforeach; ?>

</select>

</div>

<div class="col-md-2 d-flex align-items-end gap-2">

<button type="submit" class="btn btn-primary w-100">
Search
</button>

<a href="tickets.php" class="btn btn-outline-secondary">
Reset
</a>

</div>

</form>

</div>
</div>

<!-- Ticket Table -->

<div class="card border-0 shadow-sm">

<div class="card-header bg-white py-3">

<div class="d-flex justify-content-between">
<h5 class="mb-0">Ticket List</h5>

<span class="text-muted">
Total: <?= $totalRecords ?> tickets
</span>
</div>

</div>

<div class="table-responsive">

<table class="table table-hover align-middle mb-0">

<thead class="table-light">

<tr>
<th>Ticket No.</th>
<th>Title</th>
<th>Department</th>
<th>Created By</th>
<th>Assigned To</th>
<th>Priority</th>
<th>Status</th>
<th>Created Date</th>
<th>Action</th>
</tr>

</thead>

<tbody>

<?php foreach ($tickets as $ticket): ?>

<tr>

<td>
<strong><?= e($ticket['ticket_no']) ?></strong>
</td>

<td>
<?= e($ticket['title']) ?>
</td>

<td>
<?= e($ticket['department_name'] ?? '-') ?>
</td>

<td>
<?= e($ticket['creator_name'] ?? '-') ?>
</td>

<td>
<?= e($ticket['assigned_name'] ?? 'Unassigned') ?>
</td>

<td>
<span class="badge bg-<?= priorityColor($ticket['priority']) ?>">
<?= e($ticket['priority']) ?>
</span>
</td>

<td>
<span class="badge bg-<?= statusColor($ticket['status']) ?>">
<?= e($ticket['status']) ?>
</span>
</td>

<td>
<?= e($ticket['created_at']) ?>
</td>

<td>
<div class="d-flex gap-1">

<a href="view_ticket.php?id=<?= (int)$ticket['id'] ?>"
class="btn btn-sm btn-outline-primary">
View
</a>

<?php if (
    (int)$ticket['created_by'] === $userId &&
    $ticket['status'] === 'Open'
): ?>

<a href="edit_ticket.php?id=<?= (int)$ticket['id'] ?>"
class="btn btn-sm btn-outline-warning">
Edit
</a>

<?php endif; ?>


</div>
</td>
<td>
<?php if ($_SESSION['role'] === 'admin'): ?>

<a href="assign_ticket.php?id=<?= (int)$ticket['id'] ?>"
   class="btn btn-sm btn-outline-success">
    Assign Head
</a>

<?php endif; ?>
</td>
</tr>

<?php endforeach; ?>

<?php if (!$tickets): ?>

<tr>
<td colspan="9" class="text-center py-4">
No tickets found.
</td>
</tr>

<?php endif; ?>

</tbody>

</table>

</div>

<!-- Pagination -->

<div class="card-footer bg-white">

<div class="d-flex justify-content-between align-items-center">

<small class="text-muted">
Page <?= $page ?> of <?= $totalPages ?>
</small>

<nav>
<ul class="pagination pagination-sm mb-0">

<li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
<a class="page-link" href="<?= e(pageUrl(max(1, $page - 1))) ?>">
Previous
</a>
</li>

<li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
<a class="page-link" href="<?= e(pageUrl(min($totalPages, $page + 1))) ?>">
Next
</a>
</li>

</ul>
</nav>

</div>

</div>

</div>

</div>

</body>
</html>
