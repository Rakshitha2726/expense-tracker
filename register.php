<?php
session_start();
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $xmlFile = 'xml/users.xml';
        if (!file_exists($xmlFile)) {
            if (!is_dir('xml')) mkdir('xml', 0777, true);
            $xml = new DOMDocument('1.0', 'UTF-8');
            $xml->formatOutput = true;
            $root = $xml->createElement('users');
            $xml->appendChild($root);
            $xml->save($xmlFile);
        }

        $users = simplexml_load_file($xmlFile);
        $userExists = false;
        foreach ($users->user as $user) {
            if ((string)$user->username === $username) {
                $userExists = true;
                break;
            }
        }

        if ($userExists) {
            $error = "Username already exists.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $newUser = $users->addChild('user');
            $newUser->addChild('username', htmlspecialchars($username));
            $newUser->addChild('password', htmlspecialchars($hashedPassword));
            $users->asXML($xmlFile);
            $success = "Registration successful! You can now <a href='index.php'>login</a>.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Smart Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="card auth-card">
            <h2 class="text-center">Register</h2>
            <?php if ($error): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php else: ?>
            <form method="POST" action="register.php">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Register</button>
                <p class="text-center mt-3">Already have an account? <a href="index.php">Login here</a></p>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
