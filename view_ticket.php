
<?php
require_once 'includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ?");
$stmt->execute([$id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(404);
    exit("Ticket not found.");
}

$role = $_SESSION['role'];
$userId = (int)$_SESSION['user_id'];

// if (
//     ($role === 'requester' && (int)$ticket['created_by'] !== $userId) ||
//     ($role === 'staff' && ((int)$ticket['assigned_to'] !== $userId)|| $ticket['assigned_to']==Null) ||
//     ($role === 'head' &&
//         (int)$ticket['department_id'] !== (int)$_SESSION['department_id'])
// ) {
//     http_response_code(403);
//     exit("Access denied.");
// }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if (isset($_POST['comment'])) {
        $comment = trim($_POST['comment']);

        if ($comment !== '') {
            $stmt = $pdo->prepare("
                INSERT INTO ticket_comments
                (ticket_id, user_id, comment)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$id, $userId, $comment]);
        }
    }

    if (isset($_POST['status'])) {
        requireRole(['admin', 'head', 'staff']);

        $newStatus = $_POST['status'];
        $allowed = ['Open','Assigned','In Progress','Resolved','Closed'];

        if (!in_array($newStatus, $allowed, true)) {
            exit("Invalid status.");
        }

        if ($role === 'staff' &&
            !in_array($newStatus, ['In Progress','Resolved'], true)) {
            http_response_code(403);
            exit("Not permitted.");
        }

        $oldStatus = $ticket['status'];

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("
                UPDATE tickets SET status = ? WHERE id = ?
            ");
            $stmt->execute([$newStatus, $id]);

            $stmt = $pdo->prepare("
                INSERT INTO ticket_history
                (ticket_id, user_id, action, old_value, new_value)
                VALUES (?, ?, 'Status Updated', ?, ?)
            ");
            $stmt->execute([$id, $userId, $oldStatus, $newStatus]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    header("Location: view_ticket.php?id=" . $id);
    exit;
}

$stmt = $pdo->prepare("
    SELECT c.*, u.name
    FROM ticket_comments c
    JOIN users u ON u.id = c.user_id
    WHERE c.ticket_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT * FROM ticket_history
    WHERE ticket_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$id]);
$history = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT name FROM users WHERE id = ?
");
$stmt->execute([$ticket['created_by']]);
$creator = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ticket Details</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">
    <a href="dashboard.php" class="btn btn-outline-secondary mb-3">
        Back to Dashboard
    </a>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <h4><?= e($ticket['title']) ?></h4>
            <p class="text-muted">
                <?= e($ticket['ticket_no']) ?>
            </p>

            <p><?= nl2br(e($ticket['description'])) ?></p>

            <hr>

            <div class="row">
                <div class="col-md-3">
                    <strong>Category</strong>
                    <p><?= e($ticket['category']) ?></p>
                </div>
                <div class="col-md-3">
                    <strong>Priority</strong>
                    <p><?= e($ticket['priority']) ?></p>
                </div>
                <div class="col-md-3">
                    <strong>Status</strong>
                    <p><?= e($ticket['status']) ?></p>
                </div>
                <div class="col-md-3">
                    <strong>Created By</strong>
                    <p><?= e($creator) ?></p>
                </div>
            </div>
        </div>
    </div>

    <?php if (in_array($role, ['admin','head'], true)): ?>
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <h5>Update Ticket Status</h5>

            <form method="POST" class="d-flex gap-2">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <select name="status" class="form-select">
                    <?php foreach (
                        ['Open','Assigned','In Progress','Resolved','Closed']
                        as $s
                    ): ?>
                        <option value="<?= e($s) ?>"
                            <?= $ticket['status'] === $s ? 'selected' : '' ?>>
                            <?= e($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <h5>Ticket Comments</h5>

            <?php foreach ($comments as $c): ?>
                <div class="border-bottom py-2">
                    <strong><?= e($c['name']) ?></strong>
                    <small class="text-muted">
                        <?= e($c['created_at']) ?>
                    </small>
                    <p class="mb-1"><?= nl2br(e($c['comment'])) ?></p>
                </div>
            <?php endforeach; ?>

            <form method="POST" class="mt-3">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrfToken()) ?>">
                <textarea name="comment" class="form-control mb-2"
                          placeholder="Write a comment..." required></textarea>
                <button class="btn btn-primary">Add Comment</button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <h5>Ticket History</h5>
            <?php foreach ($history as $h): ?>
                <div class="border-bottom py-2">
                    <strong><?= e($h['action']) ?></strong>
                    <span class="text-muted">
                        <?= e($h['created_at']) ?>
                    </span>
                    <p class="mb-0 small">
                        <?= e($h['old_value'] ?? '') ?>
                        →
                        <?= e($h['new_value'] ?? '') ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</body>
</html>
