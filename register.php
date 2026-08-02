<?php
// Include our Database and Auth files
require_once 'includes/db.php';
require_once 'includes/auth.php';

// If user is already logged in, redirect them away
if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$error = "";
$success = "";

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize user inputs to prevent XSS
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $password = $_POST['password']; // Do not sanitize passwords, hashing takes care of it
    $confirm_password = $_POST['confirm_password'];

    // Validation checks
    if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Phone number must be exactly 10 digits.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if email already exists using BINARY for exact case sensitivity
        $stmt = $pdo->prepare("SELECT id FROM users WHERE BINARY email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = "Email is already registered.";
        } else {
            // Hash the password securely using bcrypt
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert into Database
            try {
                $insert = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)");
                $insert->execute([$full_name, $email, $phone, $hashed_password]);
                $success = "Registration successful! You can now login.";
            } catch (PDOException $e) {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | NexBus</title>
    <!-- Free Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body class="auth-body">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="glass-card text-center">
                <div class="brand-text">NexBus.</div>
                <h4 class="mb-4 text-dark">Create an Account</h4>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <input type="text" name="full_name" class="form-control form-control-custom" placeholder="Full Name" required>
                    </div>
                    <div class="mb-3">
                        <input type="email" name="email" class="form-control form-control-custom" placeholder="Email Address" required>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="phone" class="form-control form-control-custom" placeholder="Phone Number" required>
                    </div>
                    <div class="mb-3">
                        <input type="password" name="password" class="form-control form-control-custom" placeholder="Password" required>
                    </div>
                    <div class="mb-4">
                        <input type="password" name="confirm_password" class="form-control form-control-custom" placeholder="Confirm Password" required>
                    </div>
                    <button type="submit" class="btn btn-primary-custom w-100">Sign Up</button>
                </form>
                
                <p class="mt-3 text-muted">Already have an account? <a href="login.php" style="color: var(--primary-color); font-weight: 600; text-decoration: none;">Login here</a></p>
            </div>
        </div>
    </div>
</div>

</body>
</html>
