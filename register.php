<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/guard.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Basic Validation
    if (empty($username) || empty($password)) {
        $error = 'Please fill in both username and password.';
    } elseif (strlen($username) < 3) {
        $error = 'Username must be at least 3 characters long.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        $userFile = __DIR__ . '/users.csv';
        $userExists = false;
        $fileExists = file_exists($userFile);

        // Check if username already exists in users.csv
        if ($fileExists && ($handle = fopen($userFile, 'r')) !== FALSE) {
            fgetcsv($handle); // Skip header row
            while (($row = fgetcsv($handle)) !== FALSE) {
                if (isset($row[0]) && strtolower($row[0]) === strtolower($username)) {
                    $userExists = true;
                    break;
                }
            }
            fclose($handle);
        }

        if ($userExists) {
            $error = 'That username is already taken. Please choose another.';
        } else {
            // Append new user to CSV
            $file = fopen($userFile, 'a+');
            if ($file) {
                // If file is brand new or empty, write the header row first
                if (!$fileExists || filesize($userFile) === 0) {
                    fputcsv($file, ['username', 'password_hash']);
                }

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                fputcsv($file, [$username, $hashedPassword]);
                fclose($file);

                // Auto-login new user and redirect to home feed
                $_SESSION['username'] = $username;
                header('Location: index.php');
                exit;
            } else {
                $error = 'Server error: unable to save user credentials.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Account</title>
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

<h3>Create Account</h3>

<?php if ($error): ?>
    <p style="color:red; font-size: 13px;"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST">
    <div>
        <label>Username (min 3 chars):</label><br>
        <input type="text" name="username" required minlength="3">
    </div>
    <div>
        <label>Password (min 6 chars):</label><br>
        <input type="password" name="password" required minlength="6">
    </div>
    <button type="submit">Create Account</button>
</form>

<div class="links">
    Already have an account? <a href="login.php">Login here</a>
</div>

</body>
</html>