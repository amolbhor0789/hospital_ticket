
<?php
require_once 'includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT * FROM tickets
    WHERE id = ? AND created_by = ? AND status = 'Open'
");
$stmt->execute([$id, $userId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    http_response_code(403);
    exit("You cannot edit this ticket.");
}

$departments = $pdo->query("
    SELECT * FROM departments ORDER BY department_name
")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $priority = $_POST['priority'] ?? '';

    $departmentId = (int)($_POST['department_id'] ?? 0);

    $allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];

    $validDepartment = in_array(
        $departmentId,
        array_map('intval', array_column($departments, 'id')),
        true
    );

    if (
        $title === '' ||
        $description === '' ||
        $category === '' ||
        !in_array($priority, $allowedPriorities, true) ||
        !$validDepartment
    ) {
        $error = "Please enter valid ticket details.";
    } else {
        $pdo->beginTransaction();

        try {
            // Recheck ownership and status before updating.
            $stmt = $pdo->prepare("
                SELECT * FROM tickets
                WHERE id = ? AND created_by = ?
                  AND status = 'Open'
                FOR UPDATE
            ");
            $stmt->execute([$id, $userId]);

            $current = $stmt->fetch();

            if (!$current) {
                throw new RuntimeException(
                    "Ticket is no longer editable."
                );
            }

            $stmt = $pdo->prepare("
                UPDATE tickets
                SET title = ?,
                    description = ?,
                    category = ?,
                    priority = ?,
                    department_id = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $title,
                $description,
                $category,
                $priority,
                $departmentId,
                $id
            ]);

            $stmt = $pdo->prepare("
                INSERT INTO ticket_history
                (ticket_id, user_id, action, old_value, new_value)
                VALUES (?, ?, 'Ticket Edited', ?, ?)
            ");

            $stmt->execute([
                $id,
                $userId,
                'Previous ticket details',
                'Ticket details updated'
            ]);

            $pdo->commit();

            header("Location: view_ticket.php?id=" . $id);
            exit;

        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Ticket</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-4">

    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Edit Ticket</h4>
        </div>

        <div class="card-body p-4">

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <div class="mb-3">
                    <label class="form-label">Ticket Title</label>
                    <input type="text" name="title"
                           class="form-control" maxlength="200"
                           value="<?= e($ticket['title']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description"
                              class="form-control"
                              rows="4" required><?= e($ticket['description']) ?></textarea>
                </div>

                <div class="row">

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Category</label>
                        <input type="text" name="category"
                               class="form-control" maxlength="100"
                               value="<?= e($ticket['category']) ?>" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Department</label>
                        <select name="department_id"
                                class="form-select" required>

                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int)$d['id'] ?>"
                                    <?= (int)$ticket['department_id'] === (int)$d['id'] ? 'selected' : '' ?>>
                                    <?= e($d['department_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">

                            <?php foreach (
                                ['Low','Medium','High','Critical'] as $p
                            ): ?>
                                <option value="<?= e($p) ?>"
                                    <?= $ticket['priority'] === $p ? 'selected' : '' ?>>
                                    <?= e($p) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

                <button class="btn btn-primary">Update Ticket</button>

                <a href="view_ticket.php?id=<?= $id ?>"
                   class="btn btn-secondary">
                    Cancel
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>
