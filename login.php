<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/guard.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $userFile = __DIR__ . '/users.csv';
    $authenticated = false;

    if (file_exists($userFile) && ($handle = fopen($userFile, 'r')) !== FALSE) {
        fgetcsv($handle); // Skip header
        while (($row = fgetcsv($handle)) !== FALSE) {
            if (count($row) >= 2) {
                if ($row[0] === $username && password_verify($password, $row[1])) {
                    $authenticated = true;
                    break;
                }
            }
        }
        fclose($handle);
    }

    if ($authenticated) {
        $_SESSION['username'] = $username;
        header('Location: index.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <style>
    * {
        box-sizing: border-box;
    }
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        background-color: #121214;
        color: #e1e1e6;
        margin: 0;
        padding: 20px;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }
    h3 {
        margin-top: 0;
        color: #ffffff;
        font-size: 18px;
        margin-bottom: 15px;
    }
    form {
        background-color: #1a1a1e;
        border: 1px solid #2d2d35;
        border-top: 3px solid #ff6600;
        padding: 24px;
        border-radius: 6px;
        width: 100%;
        max-width: 380px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    }
    div {
        margin-bottom: 14px;
    }
    label {
        display: block;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #a8a8b3;
        margin-bottom: 6px;
    }
    input[type="text"], 
    input[type="password"], 
    input[type="url"] {
        width: 100%;
        padding: 10px 12px;
        background-color: #121214;
        border: 1px solid #2d2d35;
        border-radius: 4px;
        color: #ffffff;
        font-size: 14px;
        outline: none;
        transition: border-color 0.2s ease;
    }
    input[type="text"]:focus, 
    input[type="password"]:focus, 
    input[type="url"]:focus {
        border-color: #ff6600;
    }
    button {
        padding: 10px 16px;
        background-color: #ff6600;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: bold;
        font-size: 14px;
        width: 100%;
        transition: background-color 0.2s ease;
    }
    button:hover {
        background-color: #ff8533;
    }
    .links {
        margin-top: 16px;
        font-size: 13px;
        text-align: center;
        color: #7c7c8a;
    }
    .links a {
        color: #ff6600;
        text-decoration: none;
    }
    .links a:hover {
        text-decoration: underline;
    }
    .cancel-btn {
        display: inline-block;
        margin-top: 10px;
        text-align: center;
        width: 100%;
        color: #7c7c8a;
        text-decoration: none;
        font-size: 13px;
    }
    .cancel-btn:hover {
        color: #e1e1e6;
    }
</style>
</head>
<body>

<form method="POST">
    <h3>Login</h3>

    <?php if ($error): ?>
        <p style="color:#ff5555; font-size: 13px; margin-bottom: 15px;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <div>
        <label>Username:</label>
        <input type="text" name="username" required>
    </div>
    <div>
        <label>Password:</label>
        <input type="password" name="password" required>
    </div>
    <button type="submit">Login</button>

    <div class="links">
        If you do not have an account? <a href="register.php">Register here</a>
    </div>
    <a href="index.php" class="cancel-btn">Cancel / Back to Home</a>
</form>

</body>
</html>