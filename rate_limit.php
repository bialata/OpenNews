<?php
function checkAndLogActivity(string $username, string $type): ?string {
    $cooldownSeconds = 15; // Cooldown between submissions in seconds
    $maxPosts       = 2;  // Max posts per day
    $maxComments    = 3;  // Max comments per day

    $dir = __DIR__ . '/data/activity';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $safeUser = preg_replace('/[^a-zA-Z0-9_-]/', '_', $username);
    $filePath = $dir . '/' . $safeUser . '.csv';

    $today = date('Y-m-d');
    $now   = time();

    $data = [
        'last_post_time'    => 0,
        'last_comment_time' => 0,
        'daily_posts'       => 0,
        'daily_comments'    => 0,
        'last_date'         => $today
    ];

    if (file_exists($filePath) && ($handle = fopen($filePath, 'r')) !== FALSE) {
        fgetcsv($handle); // Skip header
        $row = fgetcsv($handle);
        fclose($handle);

        if ($row && count($row) >= 5) {
            $data = [
                'last_post_time'    => (int)$row[0],
                'last_comment_time' => (int)$row[1],
                'daily_posts'       => (int)$row[2],
                'daily_comments'    => (int)$row[3],
                'last_date'         => $row[4]
            ];
        }
    }

    // Reset counts on a new day
    if ($data['last_date'] !== $today) {
        $data['daily_posts']    = 0;
        $data['daily_comments'] = 0;
        $data['last_date']      = $today;
    }

    // Check Cooldown
    $lastActionTime = ($type === 'post') ? $data['last_post_time'] : $data['last_comment_time'];
    if ($lastActionTime > 0 && ($now - $lastActionTime) < $cooldownSeconds) {
        $remaining = $cooldownSeconds - ($now - $lastActionTime);
        return "Please wait {$remaining} second(s) before trying again.";
    }

    // Check Daily Limits
    if ($type === 'post' && $data['daily_posts'] >= $maxPosts) {
        return "Daily post limit reached ({$maxPosts} posts/day).";
    }

    if ($type === 'comment' && $data['daily_comments'] >= $maxComments) {
        return "Daily comment limit reached ({$maxComments} comments/day).";
    }

    // Log Activity
    if ($type === 'post') {
        $data['last_post_time'] = $now;
        $data['daily_posts']++;
    } else {
        $data['last_comment_time'] = $now;
        $data['daily_comments']++;
    }

    if (($handle = fopen($filePath, 'w')) !== FALSE) {
        if (flock($handle, LOCK_EX)) {
            fputcsv($handle, ['last_post_time', 'last_comment_time', 'daily_posts', 'daily_comments', 'last_date']);
            fputcsv($handle, [
                $data['last_post_time'],
                $data['last_comment_time'],
                $data['daily_posts'],
                $data['daily_comments'],
                $data['last_date']
            ]);
            flock($handle, LOCK_UN);
        }
        fclose($handle);
    }

    return null;
}