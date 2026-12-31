
<?php
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

verifyCsrf();

$id = (int)($_POST['ticket_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

$allowedStatuses = [
    'Open',
    'Assigned',
    'In Progress',
    'Resolved',
    'Closed'
];

if (!in_array($newStatus, $allowedStatuses, true)) {
    exit('Invalid ticket status.');
}

$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

$pdo->beginTransaction();

try {

    $stmt = $pdo->prepare("
        SELECT * FROM tickets
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$id]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        throw new RuntimeException('Ticket not found.');
    }

    // Verify permission
    if ($role === 'admin') {
        // Admin can manage all tickets.

    } elseif (
        $role === 'head' &&
        (int)$ticket['department_id'] ===
        (int)$_SESSION['department_id']
    ) {
        // Department head can manage department tickets.

    } elseif (
        $role === 'staff' &&
        (int)$ticket['assigned_to'] === $userId &&
        in_array($newStatus, ['In Progress', 'Resolved'], true)
    ) {
        // Assigned staff can progress or resolve tickets.

    } else {
        throw new RuntimeException('Permission denied.');
    }

    $oldStatus = $ticket['status'];

    if ($oldStatus !== $newStatus) {

        $stmt = $pdo->prepare("
            UPDATE tickets
            SET status = ?
            WHERE id = ?
        ");

        $stmt->execute([$newStatus, $id]);

        $stmt = $pdo->prepare("
            INSERT INTO ticket_history
            (ticket_id, user_id, action, old_value, new_value)
            VALUES (?, ?, 'Status Updated', ?, ?)
        ");

        $stmt->execute([
            $id,
            $userId,
            $oldStatus,
            $newStatus
        ]);
    }

    $pdo->commit();

    header("Location: view_ticket.php?id=" . $id);
    exit;

} catch (Throwable $e) {

    $pdo->rollBack();

    http_response_code(403);
    exit(e($e->getMessage()));
}
