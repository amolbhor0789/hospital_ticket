
<?php
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method not allowed.");
}

verifyCsrf();

$id = (int)($_POST['ticket_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    DELETE FROM tickets
    WHERE id = ?
      AND created_by = ?
      AND status = 'Open'
");

$stmt->execute([$id, $userId]);

if ($stmt->rowCount() === 1) {
    header("Location: tickets.php?deleted=1");
    exit;
}

http_response_code(403);
exit("Ticket cannot be deleted. It may no longer be open or belong to you.");
