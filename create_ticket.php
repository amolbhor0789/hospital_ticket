
<?php
require_once 'includes/auth.php';
requireLogin();

$heads = [];


    $stmt = $pdo->prepare("
        SELECT id, name, email
        FROM users
        WHERE role = 'head'
          AND account_status = 'Active'
        ORDER BY name
    ");

    $stmt->execute();
    $heads = $stmt->fetchAll();


$departments = $pdo->query(
    "SELECT * FROM departments ORDER BY department_name"
)->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $department = (int)($_POST['department_id'] ?? 0);
    $assigned_to = (int)($_POST['assigned_to'] ?? 0);

    $allowedPriorities = ['Low','Medium','High','Critical'];

    if (
        $title === '' || $description === '' || $category === '' ||
        !in_array($priority, $allowedPriorities, true) ||
        !in_array($department, array_column($departments, 'id'))
    ) {
        $error = "Please provide valid ticket information.";
    } else {
        $ticketNo = 'HSP-' . date('Ymd') . '-' .
                    strtoupper(bin2hex(random_bytes(4)));

        $stmt = $pdo->prepare("
            INSERT INTO tickets
            (ticket_no, title, description, category, priority,
             department_id, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $ticketNo,
            $title,
            $description,
            $category,
            $priority,
            $department,
            $userId = $_SESSION['user_id'],
            
        ]);

        $ticketId = $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO ticket_history
            (ticket_id, user_id, action, new_value)
            VALUES (?, ?, 'Ticket Created', ?)
        ");
        $stmt->execute([$ticketId, $userId, $ticketNo]);

        header("Location: view_ticket.php?id=" . $ticketId);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Ticket</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Create New Hospital Ticket</h4>
        </div>

        <div class="card-body p-4">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <div class="mb-3">
                    <label class="form-label">Ticket Title</label>
                    <input type="text" name="title"
                           class="form-control" maxlength="200" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control"
                              rows="4" required></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select" required>
                            <option value="">Select Category</option>
                            <option>IT Support</option>
                            <option>Equipment</option>
                            <option>Maintenance</option>
                            <option>Housekeeping</option>
                            <option>Pharmacy</option>
                            <option>Electrical</option>
                            <option>Other</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int)$d['id'] ?>">
                                    <?= e($d['department_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
   

    
</div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            <option>Low</option>
                            <option selected>Medium</option>
                            <option>High</option>
                            <option>Critical</option>
                        </select>
                    </div>
                </div>

                <button class="btn btn-primary">Submit Ticket</button>
                <a href="dashboard.php" class="btn btn-secondary">
                    Cancel
                </a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
