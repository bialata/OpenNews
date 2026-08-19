<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/rate_limit.php';

$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$post = null;
$dataDir = __DIR__ . '/data';
$error = '';

// 1. Locate the requested post in the CSV files
if ($postId > 0 && is_dir($dataDir)) {
    $files = glob($dataDir . '/*.csv');
    foreach ($files as $file) {
        if (($handle = fopen($file, 'r')) !== FALSE) {
            fgetcsv($handle); // Skip header row
            while (($row = fgetcsv($handle)) !== FALSE) {
                if (count($row) >= 5 && (int)$row[0] === $postId) {
                    $post = [
                        'id'     => (int)$row[0],
                        'date'   => $row[1],
                        'author' => $row[2],
                        'text'   => $row[3],
                        'url'    => $row[4]
                    ];
                    break 2; // Found post, stop searching files
                }
            }
            fclose($handle);
        }
    }
}

// Redirect if post ID is invalid or not found
if (!$post) {
    header('Location: index.php');
    exit;
}

// 2. Handle new comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'])) {
    if (isset($_SESSION['username'])) {
        $commentText = trim($_POST['comment_text']);

        if (mb_strlen($commentText) > 1000) {
            $error = 'Comment exceeds the 1000 character limit.';
        } elseif ($commentText !== '') {
            // Enforce rate limiting & update user's activity CSV for 'comment'
            $limitError = checkAndLogActivity($_SESSION['username'], 'comment');

            if ($limitError) {
                $error = $limitError;
            } else {
                // Enforce hard cap server-side
                $commentText = mb_substr($commentText, 0, 1000);

                $commentsDir = __DIR__ . '/data/comments';
                if (!is_dir($commentsDir)) {
                    mkdir($commentsDir, 0755, true);
                }

                $commentFile = $commentsDir . '/' . $postId . '.csv';

                // Append new comment: author, date, text
                if (($handle = fopen($commentFile, 'a')) !== FALSE) {
                    if (flock($handle, LOCK_EX)) {
                        fputcsv($handle, [
                            $_SESSION['username'],
                            date('Y-m-d H:i'),
                            $commentText
                        ]);
                        flock($handle, LOCK_UN);
                    }
                    fclose($handle);
                }

                // Redirect to refresh page and avoid double POST submissions
                header('Location: comments.php?id=' . $postId);
                exit;
            }
        }
    }
}

// 3. Load existing comments
$comments = [];
$commentFile = __DIR__ . '/data/comments/' . $postId . '.csv';

if (file_exists($commentFile)) {
    if (($handle = fopen($commentFile, 'r')) !== FALSE) {
        while (($row = fgetcsv($handle)) !== FALSE) {
            if (count($row) >= 3) {
                $comments[] = [
                    'author' => $row[0],
                    'date'   => $row[1],
                    'text'   => $row[2]
                ];
            }
        }
        fclose($handle);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Comments - <?= htmlspecialchars($post['text']) ?></title>
    <style>
    * {
        box-sizing: border-box;
    }
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        background-color: #121214;
        color: #e1e1e6;
        margin: 0 auto;
        padding: 20px;
        width: 100%;
        max-width: 1300px;
    }
    header {
        background-color: #1a1a1e;
        border: 1px solid #2d2d35;
        border-left: 4px solid #ff6600;
        padding: 12px 16px;
        font-weight: 600;
        font-size: 15px;
        color: #ffffff;
        border-radius: 4px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    header .brand {
        color: #ff6600;
        text-decoration: none;
        font-weight: bold;
    }
    header nav a {
        color: #a8a8b3;
        text-decoration: none;
        margin-left: 12px;
        font-weight: normal;
        font-size: 13px;
        transition: color 0.2s ease;
    }
    header nav a:hover {
        color: #ff6600;
    }
    .user-tag {
        font-size: 13px;
        color: #e1e1e6;
        font-weight: normal;
    }
    .post-card {
        background-color: #1a1a1e;
        border: 1px solid #2d2d35;
        padding: 20px;
        border-radius: 4px;
        margin-bottom: 25px;
    }
    .post-title {
        font-size: 18px;
        font-weight: 600;
        color: #ffffff;
        margin-bottom: 8px;
    }
    .post-meta {
        font-size: 13px;
        color: #7c7c8a;
        margin-bottom: 15px;
    }
    .learn-more {
        display: inline-block;
        color: #ff6600;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
    }
    .learn-more:hover {
        text-decoration: underline;
    }
    .comments-section {
        margin-top: 30px;
    }
    .section-title {
        font-size: 16px;
        color: #ffffff;
        border-bottom: 1px solid #2d2d35;
        padding-bottom: 8px;
        margin-bottom: 15px;
    }
    .comment-list {
        list-style: none;
        padding: 0;
        margin: 0 0 30px 0;
    }
    .comment-item {
        background-color: #1a1a1e;
        border: 1px solid #2d2d35;
        padding: 12px 16px;
        border-radius: 4px;
        margin-bottom: 10px;
    }
    .comment-meta {
        font-size: 12px;
        color: #7c7c8a;
        margin-bottom: 6px;
    }
    .comment-text {
        font-size: 14px;
        line-height: 1.4;
        color: #e1e1e6;
        white-space: pre-wrap;
    }
    .comment-form {
        background-color: #1a1a1e;
        border: 1px solid #2d2d35;
        padding: 16px;
        border-radius: 4px;
    }
    .comment-form textarea {
        width: 100%;
        min-height: 90px;
        background-color: #121214;
        border: 1px solid #2d2d35;
        border-radius: 4px;
        color: #ffffff;
        padding: 10px;
        font-family: inherit;
        font-size: 14px;
        resize: vertical;
        margin-bottom: 6px;
        outline: none;
    }
    .comment-form textarea:focus {
        border-color: #ff6600;
    }
    .form-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 6px;
    }
    .char-counter {
        font-size: 12px;
        color: #7c7c8a;
    }
    .comment-form button {
        background-color: #ff6600;
        color: #ffffff;
        border: none;
        padding: 8px 16px;
        border-radius: 4px;
        font-size: 13px;
        font-weight: bold;
        cursor: pointer;
        transition: background 0.2s ease;
    }
    .comment-form button:hover {
        background-color: #e55c00;
    }
    .error-msg {
        background-color: #2a1215;
        border: 1px solid #5c1d24;
        color: #ff6b6b;
        padding: 10px 14px;
        border-radius: 4px;
        font-size: 13px;
        margin-bottom: 15px;
    }
    .login-prompt {
        font-size: 14px;
        color: #7c7c8a;
        background-color: #1a1a1e;
        border: 1px solid #2d2d35;
        padding: 14px;
        border-radius: 4px;
    }
    .login-prompt a {
        color: #ff6600;
        text-decoration: none;
    }
    .login-prompt a:hover {
        text-decoration: underline;
    }
</style>
</head>
<body>

<header>
    <div>
        <a href="index.php" class="brand">Indie Dev News</a>
    </div>
    <nav>
        <?php if (isset($_SESSION['username'])): ?>
            <a href="post.php">+ Submit Link</a>
            <span class="user-tag">| <?= htmlspecialchars($_SESSION['username']) ?></span>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>

<!-- MAIN POST DISPLAY -->
<div class="post-card">
    <div class="post-title"><?= htmlspecialchars($post['text']) ?></div>
    <div class="post-meta">
        Submitted by <?= htmlspecialchars($post['author']) ?> on <?= htmlspecialchars($post['date']) ?>
    </div>
    <a href="<?= htmlspecialchars($post['url']) ?>" class="learn-more" target="_blank" rel="noopener">
        Learn More &rarr;
    </a>
</div>

<!-- COMMENTS SECTION -->
<div class="comments-section">
    <div class="section-title">Comments (<?= count($comments) ?>)</div>

    <?php if ($error): ?>
        <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($comments)): ?>
        <ul class="comment-list">
            <?php foreach ($comments as $comment): ?>
                <li class="comment-item">
                    <div class="comment-meta">
                        <?= htmlspecialchars($comment['author']) ?> &bull; <?= htmlspecialchars($comment['date']) ?>
                    </div>
                    <div class="comment-text"><?= htmlspecialchars($comment['text']) ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p style="color: #7c7c8a; font-size: 14px; margin-bottom: 20px;">No comments yet. Be the first to share your thoughts!</p>
    <?php endif; ?>

    <!-- ADD COMMENT FORM -->
    <?php if (isset($_SESSION['username'])): ?>
        <form class="comment-form" method="POST" action="comments.php?id=<?= $postId ?>">
            <textarea id="commentText" name="comment_text" maxlength="1000" placeholder="Write a comment (max 1000 chars)..." required><?= htmlspecialchars($_POST['comment_text'] ?? '') ?></textarea>
            <div class="form-footer">
                <span id="charCounter" class="char-counter">0 / 1000</span>
                <button type="submit">Add Comment</button>
            </div>
        </form>

        <script>
            const textarea = document.getElementById('commentText');
            const counter = document.getElementById('charCounter');

            const updateCount = () => {
                counter.textContent = `${textarea.value.length} / 1000`;
            };

            textarea.addEventListener('input', updateCount);
            updateCount();
        </script>
    <?php else: ?>
        <div class="login-prompt">
            Please <a href="login.php">log in</a> or <a href="register.php">register</a> to participate in the discussion.
        </div>
    <?php endif; ?>
</div>

</body>
</html>