
<?php
require_once 'includes/auth.php';
requireRole(['admin','head']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verifyCsrf();

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    exit('Invalid ticket ID.');
}

// Fetch ticket
$stmt = $pdo->prepare("
    SELECT t.*, d.department_name
    FROM tickets t
    LEFT JOIN departments d ON d.id = t.department_id
    WHERE t.id = ?
");

$stmt->execute([$id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    exit('Ticket not found.');
}

// Fetch department heads
$stmt = $pdo->prepare("
    SELECT id, name, email
    FROM users
    WHERE role = 'head'
      AND account_status = 'Active'
      AND department_id = ?
    ORDER BY name
");

$stmt->execute([$ticket['department_id']]);
$heads = $stmt->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['head_id'])) {

    $headId = (int)$_POST['head_id'];

    $stmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE id = ?
          AND role = 'head'
          AND account_status = 'Active'
          AND department_id = ?
    ");

    $stmt->execute([
        $headId,
        $ticket['department_id']
    ]);

    if (!$stmt->fetch()) {
        $error = 'Invalid department head.';
    } else {

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("
                SELECT assigned_to, status
                FROM tickets
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$id]);
            $current = $stmt->fetch();

            if (!$current) {
                throw new RuntimeException('Ticket not found.');
            }

            $oldHead = $current['assigned_to'];

            $newStatus = in_array(
                $current['status'],
                ['Open', 'Assigned'],
                true
            ) ? 'Assigned' : $current['status'];

            $stmt = $pdo->prepare("
                UPDATE tickets
                SET assigned_to = ?,
                    assigned_by = ?,
                    status = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $headId,
                $_SESSION['user_id'],
                $newStatus,
                $id
            ]);

            $stmt = $pdo->prepare("
                INSERT INTO ticket_history
                (ticket_id, user_id, action, old_value, new_value)
                VALUES (?, ?, 'Department Head Assigned', ?, ?)
            ");

            $stmt->execute([
                $id,
                $_SESSION['user_id'],
                $oldHead ? "Previous head ID: $oldHead" : 'Unassigned',
                "New head ID: $headId"
            ]);

            $pdo->commit();

            header("Location: view_ticket.php?id=" . $id);
            exit;

        } catch (Throwable $e) {
            
            echo "error: " . $e;
            $pdo->rollBack();
            $error = 'Unable to assign ticket.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Assign Ticket</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

<div class="card shadow border-0">

<div class="card-header bg-primary text-white">
<h4 class="mb-0">Assign Department Head</h4>
</div>

<div class="card-body p-4">

<?php if ($error): ?>
<div class="alert alert-danger">
<?= e($error) ?>
</div>
<?php endif; ?>

<h5><?= e($ticket['ticket_no']) ?></h5>

<p><strong>Title:</strong> <?= e($ticket['title']) ?></p>

<p><strong>Department:</strong>
<?= e($ticket['department_name'] ?? '-') ?></p>

<form method="POST">

<input type="hidden" name="csrf_token"
value="<?= e(csrfToken()) ?>">

<input type="hidden" name="id"
value="<?= (int)$ticket['id'] ?>">

<div class="mb-3">

<label class="form-label">Select Department Head</label>

<select name="head_id" class="form-select" required>

<option value="">Select Head</option>

<?php foreach ($heads as $head): ?>

<option value="<?= (int)$head['id'] ?>"
<?= (int)$ticket['assigned_to'] === (int)$head['id'] ? 'selected' : '' ?>>

<?= e($head['name']) ?> -
<?= e($head['email']) ?>

</option>

<?php endforeach; ?>

</select>

</div>

<button type="submit" class="btn btn-primary"
<?= !$heads ? 'disabled' : '' ?>>
Assign Ticket
</button>

<a href="dashboard.php" class="btn btn-secondary">
Cancel
</a>

</form>

</div>
</div>
</div>

</body>
</html>
