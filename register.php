
<?php
require_once 'config/database.php';
session_start();

$error = '';
$success = '';

$departments = $pdo->query(
    "SELECT * FROM departments ORDER BY department_name"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $department = (int)($_POST['department_id'] ?? 0);
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
    ) {
        $error = "Invalid security token.";
    } elseif (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[0-9+\-\s]{7,20}$/', $mobile) ||
        strlen($password) < 10 ||
        $password !== $confirm
    ) {
        $error = "Please check your registration details and password.";
    } elseif (!in_array($department, array_column($departments, 'id'))) {
        $error = "Please select a valid department.";
    } else {

        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE email = ?"
        );
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Email address already registered.";
        } else {

            $hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare("
                INSERT INTO users
                (name, email, mobile, password, role,
                 department_id, account_status)
                VALUES (?, ?, ?, ?, 'requester', ?, 'Pending')
            ");

            $stmt->execute([
                $name,
                $email,
                $mobile,
                $hash,
                $department
            ]);

            $success = "Registration successful! Please wait for administrator approval.";
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Hospital Registration</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-5">

<div class="row justify-content-center">

<div class="col-md-7 col-lg-6">

<div class="card shadow border-0">

<div class="card-header bg-primary text-white text-center p-3">
    <h3>Hospital Registration</h3>
    <p class="mb-0">Create your hospital support account</p>
</div>

<div class="card-body p-4">

<?php if ($error): ?>
<div class="alert alert-danger">
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success">
    <?= htmlspecialchars($success) ?>
</div>
<?php endif; ?>

<form method="POST">

<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

<div class="mb-3">
<label class="form-label">Full Name</label>
<input type="text" name="name"
class="form-control" maxlength="100" required>
</div>

<div class="mb-3">
<label class="form-label">Email Address</label>
<input type="email" name="email"
class="form-control" maxlength="150" required>
</div>

<div class="mb-3">
<label class="form-label">Mobile Number</label>
<input type="tel" name="mobile"
class="form-control" maxlength="20" required>
</div>

<div class="mb-3">
<label class="form-label">Department</label>

<select name="department_id" class="form-select" required>
<option value="">Select Department</option>

<?php foreach ($departments as $d): ?>
<option value="<?= (int)$d['id'] ?>">
<?= htmlspecialchars($d['department_name']) ?>
</option>
<?php endforeach; ?>

</select>
</div>

<div class="mb-3">
    <label class="form-label">Select Role</label>

    <select name="role" class="form-select" required>
        <option value="">Select Role</option>
        <option value="requester">Requester</option>
        <!-- <option value="staff">Support Staff</option>
        <option value="head">Department Head</option> -->
    </select>
</div>

<div class="mb-3">
<label class="form-label">Password</label>
<input type="password" name="password"
class="form-control" minlength="10" required>
<small class="text-muted">Minimum 10 characters.</small>
</div>

<div class="mb-3">
<label class="form-label">Confirm Password</label>
<input type="password" name="confirm_password"
class="form-control" minlength="10" required>
</div>

<button type="submit" class="btn btn-primary w-100">
Register Now
</button>

</form>

<hr>

<p class="text-center mb-0">
Already have an account?
<a href="login.php">Login Here</a>
</p>

</div>
</div>
</div>
</div>
</div>

</body>
</html>
