
<?php
require_once 'includes/auth.php';
requireRole(['admin']);

$message = '';
$error = '';
$roles  = [
    1    => 'Admin',
    2    => 'Depatment Head',
    3     => 'Staff',
    4     => 'Requester'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    echo "<pre>";
print_r($_POST);
echo "</pre>";

    $userId = (int)($_POST['user_id'] ?? 0);
$Id = (int)($_POST['id'] ?? 0);

    $role_id = $_POST['roleSelect'] ?? '';
    $action = $_POST['action'] ?? [];

// if ($role_id !== '' ) {
//         echo "User ID: " . $userId;
//         echo "Action: " . $action;
//         echo "<br>Role ID: " . $role_id;
//     } else {
//         echo "Please select a role.";
//         echo "Action: " . $action;
//         echo "<br>Role ID: " . $role_id;
//     }

    

    echo "<h3>Submitted Details</h3>";

    

    $selectedStatus = $status[$action] ?? '';

 // Outputs: Alex

//     if (!in_array($_POST['role'], $allowed_roles, true)) {
//     die("Invalid role");
// }



    if ($userId === (int)$_SESSION['user_id']) {
        $error = "You cannot change your own account status.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "User not found.";
        } else {
            $statusMap = [
                'Approve' => 'Active',
                'Reject' => 'Blocked',
                'Block' => 'Blocked',
                'Activate' => 'Active'
            ];
            
  $statusRoles  = [
    1    => 'requester',
    2    => 'head',
    3     => 'staff',
    4     => 'admin'];


 
            {
                $newStatus = $statusMap[$action];
                
                $newRole = $statusRoles[$role_id];
              
                
//  echo "User ID: " . $newStatus;
//         echo "<br>Role ID: " . $newRole;
//         echo "<br>Role ID: " . $role;


                $stmt = $pdo->prepare("
                    UPDATE users
                    SET role = ?, account_status = ?
                    WHERE id = ?
                ");
                $stmt->execute([$newRole, $newStatus ,$userId]);

                $message = "User account updated successfully.";
      
            }
        }
    }
}

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';


$sql = "
    SELECT u.*, d.department_name
    FROM users u
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (in_array($status, ['Pending','Active','Blocked'], true)) {
    $sql .= " AND u.account_status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY
    CASE u.account_status
        WHEN 'Pending' THEN 1
        WHEN 'Active' THEN 2
        ELSE 3
    END,
    u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$counts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(account_status = 'Pending') AS pending,
        SUM(account_status = 'Active') AS active,
        SUM(account_status = 'Blocked') AS blocked
    FROM users
")->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Admin User Approval</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary px-3">
    <a class="navbar-brand" href="dashboard.php">
        Hospital Ticket System
    </a>

    <div class="text-white">
        Admin Panel
        <a href="logout.php" class="btn btn-light btn-sm ms-2">
            Logout
        </a>
    </div>
</nav>

<div class="container-fluid p-4">

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3>User Approval Management</h3>
        <p class="text-muted">Manage hospital staff registrations</p>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary">
        Dashboard
    </a>
</div>




<?php if ($message): ?>
<div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">

<?php
$cards = [
    ['Total Users', $counts['total'], 'primary'],
    ['Pending', $counts['pending'], 'warning'],
    ['Active', $counts['active'], 'success'],
    ['Blocked', $counts['blocked'], 'danger']
];
?>

<?php foreach ($cards as $card): ?>
<div class="col-6 col-md-3">
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h6 class="text-muted"><?= e($card[0]) ?></h6>
            <h2 class="text-<?= $card[2] ?>">
                <?= (int)$card[1] ?>
            </h2>
        </div>
    </div>
</div>
<?php endforeach; ?>

</div>

<div class="card border-0 shadow-sm">

<div class="card-header bg-white p-3">
    <form method="GET" class="row g-2">

        <div class="col-md-6">
            <input type="text" name="search"
            class="form-control"
            placeholder="Search name or email..."
            value="<?= e($search) ?>">
        </div>

        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <?php foreach (['Pending','Active','Blocked'] as $s): ?>
                    <option value="<?= e($s) ?>"
                    <?= $status === $s ? 'selected' : '' ?>>
                        <?= e($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <button class="btn btn-primary w-100">Search</button>
        </div>

    </form>
</div>

<div class="table-responsive">

<table class="table table-hover align-middle mb-0">

<thead class="table-light">
<tr>
    <th>#</th>
    <th>Name</th>
    <th>Email</th>
    <th>Mobile</th>
    <th>Department</th>
    <th>Role</th>
    <th>Status</th>
    
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php foreach ($users as $index => $u): ?>

<tr>
    <td><?= $index + 1 ?></td>

    <td><?= e($u['name']) ?></td>

    <td><?= e($u['email']) ?></td>

    <td><?= e($u['mobile'] ?? '-') ?></td>

    <td><?= e($u['department_name'] ?? '-') ?></td>

    

    <td>
        <?php
        $badge = [
            'Pending' => 'warning',
            'Active' => 'success',
            'Blocked' => 'danger'
        ][$u['account_status']] ?? 'secondary';
        ?>

        <span class="badge bg-<?= $badge ?>">
            <?= e($u['account_status']) ?>
        </span>
    </td>
    
    
    
    <td>
        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>

        <div class="d-flex gap-1">

            <?php if ($u['account_status'] !== 'Active'): ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token"
                    value="<?= e(csrfToken()) ?>">

                    <input type="hidden" name="user_id"
                    value="<?= (int)$u['id'] ?>">

                    <select type="hidden" name="roleSelect" 
                    onchange="document.getElementById('roleInput').value=this.value">
    <option value="1">requester</option>
    <option value="2">head</option>
    <option value="3">staff</option>
</select>

<input type="hidden" id="roleInput" name="role">



                    

                    <input type="hidden" name="action" 
                    value="Approve">

                    

                    <button class="btn btn-success btn-sm">
                        <?= $u['account_status'] === 'Blocked' ? 'Activate' : 'Approve' ?>
                    </button>
                </form>
            <?php endif; ?>

            

            <?php if ($u['account_status'] !== 'Blocked'): ?>
                <form method="POST"
                      onsubmit="return confirm('Block this user?')">

                    <input type="hidden" name="csrf_token"
                    value="<?= e(csrfToken()) ?>">

                    <input type="hidden" name="user_id"
                    value="<?= (int)$u['id'] ?>">

                    <input type="hidden" name="action" value="Block">

                    <button class="btn btn-danger btn-sm">
                        Block
                    </button>
                </form>
            <?php endif; ?>

        </div>

        <?php else: ?>
            <span class="text-muted">Current Admin</span>
        <?php endif; ?>
    </td>

</tr>

<?php endforeach; ?>

<?php if (!$users): ?>
<tr>
    <td colspan="8" class="text-center p-4">
        No users found.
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
