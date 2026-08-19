<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/rate_limit.php';

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = trim($_POST['text'] ?? '');
    $url  = trim($_POST['url'] ?? '');
    
    // Extract and normalize protocol scheme to lowercase
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));

    if ($text === '' || !filter_var($url, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
        $error = 'Please provide a valid title and URL starting with http:// or https://.';
    } elseif (mb_strlen($text) > 250) {
        $error = 'Title / Text must not exceed 250 characters.';
    } elseif (mb_strlen($url) > 1000) {
        $error = 'URL must not exceed 1000 characters.';
    } else {
        // Enforce rate limiting & update user's activity CSV
        $limitError = checkAndLogActivity($_SESSION['username'], 'post');

        if ($limitError) {
            $error = $limitError;
        } else {
            // Enforce hard cap server-side
            $text = mb_substr($text, 0, 250);
            $url  = mb_substr($url, 0, 1000);

            $dataDir = __DIR__ . '/data';
            if (!is_dir($dataDir)) {
                mkdir($dataDir, 0755, true);
            }

            // CSV file named YYYY_MM.csv
            $fileName = $dataDir . '/' . date('Y_m') . '.csv';

            $file = fopen($fileName, 'a+');
            if ($file) {
                // Acquire an exclusive lock before doing any writing
                if (flock($file, LOCK_EX)) {
                    // Check actual file size while locked to determine if header is needed
                    if (filesize($fileName) === 0) {
                        fputcsv($file, ['ID', 'date', 'author', 'text', 'URL']);
                    }

                    // Create incremental ID using current timestamp + random digits
                    $id = time() . rand(10, 99);
                    $date = date('Y-m-d H:i:s');
                    $author = $_SESSION['username'];

                    fputcsv($file, [$id, $date, $author, $text, $url]);

                    // Flush buffer and release lock
                    fflush($file);
                    flock($file, LOCK_UN);
                }

                fclose($file);

                header('Location: index.php');
                exit;
            } else {
                $error = 'Failed to write to data storage.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Link</title>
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
    .error-msg {
        background-color: #2a1215;
        border: 1px solid #5c1d24;
        color: #ff6b6b;
        padding: 10px 14px;
        border-radius: 4px;
        font-size: 13px;
        margin-bottom: 15px;
        width: 100%;
        max-width: 380px;
    }
</style>
</head>
<body>

<h3>Submit a New Link</h3>

<?php if ($error): ?>
    <div class="error-msg"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST">
    <div>
        <label>Title / Text (Max 250 chars):</label>
        <input type="text" name="text" maxlength="250" value="<?= htmlspecialchars($_POST['text'] ?? '') ?>" required>
    </div>
    <div>
        <label>URL (Max 1000 chars):</label>
        <input type="url" name="url" placeholder="https://example.com" maxlength="1000" value="<?= htmlspecialchars($_POST['url'] ?? '') ?>" required>
    </div>
    <button type="submit">Submit</button>
    <a href="index.php" class="cancel-btn">Cancel</a>
</form>

</body>
</html>