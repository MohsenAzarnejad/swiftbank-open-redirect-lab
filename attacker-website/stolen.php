<?php
/* ============================================================
   ATTACKER SITE - Stolen credentials viewer
   Reads loot.txt and displays everything captured so far.
   FOR SECURITY TRAINING ONLY.
   ============================================================ */
$lootFile = __DIR__ . '/loot.txt';
$entries  = [];

if (file_exists($lootFile)) {
    $lines = file($lootFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $entries = array_reverse($lines); // newest first
}

// Handle "clear loot" button
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear'])) {
    @unlink($lootFile);
    header('Location: stolen.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stolen Credentials</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="evil">
    <div class="wrap">
        <h1><span class="skull">&#128081;</span> Stolen Credentials</h1>
        <p><a href="index.html">&larr; Back to control panel</a></p>

        <div class="panel">
            <?php if (empty($entries)): ?>
                <p>No credentials captured yet. Run the attack, then refresh this page.</p>
            <?php else: ?>
                <p><strong><?php echo count($entries); ?></strong> capture(s):</p>
                <table>
                    <tr><th>Captured (raw log line)</th></tr>
                    <?php foreach ($entries as $e): ?>
                        <tr><td><code><?php echo htmlspecialchars($e); ?></code></td></tr>
                    <?php endforeach; ?>
                </table>
                <form method="POST" style="margin-top:18px;">
                    <button class="btn" name="clear" value="1"
                            style="width:auto;padding:10px 18px;">Clear loot</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
