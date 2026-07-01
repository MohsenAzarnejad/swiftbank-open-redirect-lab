<?php
/* ============================================================
   SwiftBank - Account dashboard (Target site)
   Requires a logged-in session.
   ============================================================ */
session_start();
if (empty($_SESSION['authenticated'])) {
    // Send unauthenticated users to the login page, asking it to
    // return them here afterwards (this is the legitimate, intended
    // use of returnUrl -- which the attacker abuses).
    header('Location: login.php?returnUrl=dashboard.php');
    exit;
}
$user = htmlspecialchars($_SESSION['user'] ?? 'customer');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account &middot; SwiftBank</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="topbar">
        <div class="brand"><span>&#127974;</span> SwiftBank</div>
        <nav>
            <a href="index.php">Home</a>
            <a href="dashboard.php">My Account</a>
            <a href="logout.php">Log out</a>
        </nav>
    </div>

    <div class="wrap">
        <div class="card">
            <h1>Hello, <?php echo $user; ?> &#128075;</h1>
            <p class="muted">Here is a summary of your accounts.</p>
        </div>

        <div class="card">
            <h2>Everyday Checking &middot; ****4821</h2>
            <div class="balance">$ 8,420.55</div>
            <span class="muted">Available balance</span>
        </div>

        <div class="card">
            <h2>Recent activity</h2>
            <table>
                <tr><th>Date</th><th>Description</th><th>Amount</th></tr>
                <tr><td>Jun 28</td><td>Grocery Mart</td><td>-$54.20</td></tr>
                <tr><td>Jun 27</td><td>Salary deposit</td><td>+$3,200.00</td></tr>
                <tr><td>Jun 25</td><td>Electric Utility</td><td>-$96.10</td></tr>
                <tr><td>Jun 24</td><td>Coffee House</td><td>-$5.75</td></tr>
            </table>
        </div>
    </div>

    <footer>SwiftBank Demo &middot; Training environment &middot; Not a real bank</footer>
</body>
</html>
