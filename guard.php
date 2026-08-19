<?php
require_once __DIR__ . '/session.php';

// Bypass check if the user has already passed verification in this session
if (isset($_SESSION['human_verified']) && $_SESSION['human_verified'] === true) {
    return;
}

$month = (int)date('n'); // Current month number (1 - 12)
$day = (int)date('j');   // Current day of month (1 - 31)
$expectedAnswer = $month + $day;

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userAnswer = isset($_POST['captcha_answer']) ? (int)$_POST['captcha_answer'] : null;

    if ($userAnswer === $expectedAnswer) {
        $_SESSION['human_verified'] = true;
        // Reload the current URL to render the requested page
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    } else {
        $error = 'Incorrect answer. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Check - Indie Dev News</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #121214;
            color: #e1e1e6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .guard-card {
            background-color: #1a1a1e;
            border: 1px solid #2d2d35;
            border-top: 4px solid #ff6600;
            padding: 30px;
            border-radius: 6px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
        }
        h2 {
            margin-top: 0;
            font-size: 18px;
            color: #ffffff;
        }
        p {
            font-size: 14px;
            color: #a8a8b3;
            margin-bottom: 20px;
            line-height: 1.4;
        }
        .math-question {
            background-color: #121214;
            border: 1px solid #2d2d35;
            padding: 12px;
            border-radius: 4px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            color: #ff6600;
            margin-bottom: 20px;
        }
        input[type="number"] {
            width: 100%;
            padding: 10px 12px;
            background-color: #121214;
            border: 1px solid #2d2d35;
            border-radius: 4px;
            color: #ffffff;
            font-size: 15px;
            margin-bottom: 15px;
            outline: none;
        }
        input[type="number"]:focus {
            border-color: #ff6600;
        }
        button {
            width: 100%;
            padding: 10px;
            background-color: #ff6600;
            border: none;
            border-radius: 4px;
            color: #ffffff;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        button:hover {
            background-color: #e55c00;
        }
        .error {
            color: #ff4d4d;
            font-size: 13px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="guard-card">
    <h2>Security Verification</h2>
    <p>To enter, enter the sum of today's month number and day number:</p>
    
    <div class="math-question">
        Month + Day  = ?
    </div>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="number" name="captcha_answer" placeholder="Enter total sum" required autofocus autocomplete="off">
        <button type="submit">Verify & Enter</button>
    </form>
</div>

</body>
</html>
<?php
// Prevent the rest of the target page from executing until verified
exit;