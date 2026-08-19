<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/guard.php';

// --- PAGINATION PARAMETERS ---
$limit = 50;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// We need (offset + limit + 1) posts to display the page AND check if a "Next" page exists
$neededPosts = $offset + $limit + 1;

$allPosts = [];
$dataDir = __DIR__ . '/data';

if (is_dir($dataDir)) {
    $files = glob($dataDir . '/*.csv');
    
    // Sort files descending (e.g., 2026_08.csv comes before 2026_07.csv)
    rsort($files);

    foreach ($files as $file) {
        if (($handle = fopen($file, 'r')) !== FALSE) {
            fgetcsv($handle); // Skip header row
            
            $filePosts = [];
            while (($row = fgetcsv($handle)) !== FALSE) {
                if (count($row) >= 5) {
                    $filePosts[] = [
                        'id'     => (int)$row[0],
                        'date'   => $row[1],
                        'author' => $row[2],
                        'text'   => $row[3],
                        'url'    => $row[4]
                    ];
                }
            }
            fclose($handle);

            // Reversing file posts puts the newest entries (bottom of CSV) first
            $filePosts = array_reverse($filePosts);

            // Add to master list and stop as soon as we have enough items
            foreach ($filePosts as $post) {
                $allPosts[] = $post;
                if (count($allPosts) >= $neededPosts) {
                    break 2; // Stop reading further CSV files entirely
                }
            }
        }
    }
}

// Slice out only the 50 items for the current page
$pagedPosts = array_slice($allPosts, $offset, $limit);
$hasNext = count($allPosts) > ($offset + $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Indie Dev News</title>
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
    .post-list {
        list-style: decimal;
        padding-left: 25px;
        margin: 0;
    }
    .post-item {
        margin-bottom: 12px;
        font-size: 15px;
        line-height: 1.4;
        background-color: #1a1a1e;
        border: 1px solid #2d2d35;
        padding: 12px 16px;
        border-radius: 4px;
    }
    .post-url {
        text-decoration: none;
        color: #ffffff;
        font-weight: 500;
        transition: color 0.2s ease;
    }
    .post-url:hover {
        color: #ff6600;
    }
    .post-meta {
        font-size: 12px;
        color: #7c7c8a;
        margin-top: 6px;
    }
    .discuss-link {
        color: #a8a8b3;
        text-decoration: none;
        margin-left: 4px;
        font-weight: 500;
        transition: color 0.2s ease;
    }
    .discuss-link:hover {
        color: #ff6600;
        text-decoration: underline;
    }
    .pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        margin-top: 25px;
        margin-bottom: 20px;
    }
    .pagination a, .pagination span {
        padding: 8px 14px;
        background-color: #1a1a1e;
        border: 1px solid #2d2d35;
        color: #e1e1e6;
        text-decoration: none;
        border-radius: 4px;
        font-size: 13px;
        transition: border-color 0.2s ease, color 0.2s ease;
    }
    .pagination a:hover {
        border-color: #ff6600;
        color: #ff6600;
    }
    .pagination .disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }
    .pagination .page-info {
        border: none;
        background: transparent;
        color: #7c7c8a;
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

<?php if (!empty($pagedPosts)): ?>
    <ol class="post-list" start="<?= $offset + 1 ?>">
        <?php foreach ($pagedPosts as $post): ?>
            <li class="post-item">
                <a class="post-url" href="<?= htmlspecialchars($post['url']) ?>" target="_blank" rel="noopener">
                    <?= htmlspecialchars($post['text']) ?>
                </a>
                <div class="post-meta">
                    by <?= htmlspecialchars($post['author']) ?> on <?= htmlspecialchars($post['date']) ?>
                    | <a class="discuss-link" href="comments.php?id=<?= $post['id'] ?>">Discuss</a>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>

    <!-- PAGINATION CONTROLS -->
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="index.php?page=<?= $page - 1 ?>">&laquo; Previous</a>
        <?php else: ?>
            <span class="disabled">&laquo; Previous</span>
        <?php endif; ?>

        <span class="page-info">Page <?= $page ?></span>

        <?php if ($hasNext): ?>
            <a href="index.php?page=<?= $page + 1 ?>">Next &raquo;</a>
        <?php else: ?>
            <span class="disabled">Next &raquo;</span>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p style="text-align: center; color: #7c7c8a; margin-top: 40px;">No posts found.</p>
<?php endif; ?>

</body>
</html>