<?php
/* ============================================================
   SwiftBank - Home page (Target / Vulnerable site)
   FOR SECURITY TRAINING ONLY
   ============================================================ */
session_start();
$loggedIn = !empty($_SESSION['authenticated']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SwiftBank - Online Banking</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="topbar">
        <div class="brand"><span>&#127974;</span> SwiftBank</div>
        <nav>
            <a href="index.php">Home</a>
            <!-- "My Account" is always shown. If you are not logged in,
                 dashboard.php bounces you to login.php?returnUrl=dashboard.php
                 -- this is how the returnUrl parameter shows up in normal traffic. -->
            <a href="dashboard.php">My Account</a>
            <?php if ($loggedIn): ?>
                <a href="logout.php">Log out</a>
            <?php else: ?>
                <a href="login.php?returnUrl=dashboard.php">Log in</a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="wrap">
        <div class="hero">
            <h1>Banking that moves at your speed.</h1>
            <p>Welcome to SwiftBank online. Manage your accounts, move money,
               and pay bills securely from anywhere.</p>
        </div>

        <div class="card">
            <h2>Why customers choose SwiftBank</h2>
            <p>&#9989; 24/7 secure access to your accounts.</p>
            <p>&#9989; Instant transfers between SwiftBank customers.</p>
            <p>&#9989; Bank-grade encryption on every session.</p>
            <p style="margin-top:18px;">
                <!-- Login link carries returnUrl so users come back to their account. -->
                <a class="btn" style="width:auto;display:inline-block;text-decoration:none;"
                   href="login.php?returnUrl=dashboard.php">Log in to online banking</a>
            </p>
        </div>

        <div class="card">
            <h2>Our partners &amp; useful links</h2>
            <p>Explore offers from our trusted partners. These open through our
               secure "leaving SwiftBank" link tracker.</p>
            <!-- These legitimate outbound links all route through redirect.php,
                 which is how that endpoint shows up during a normal crawl. -->
            <p>&#128279; <a href="redirect.php?url=https://www.example.com/insurance">SwiftInsure &mdash; home &amp; auto insurance</a></p>
            <p>&#128279; <a href="redirect.php?url=https://www.example.org/invest">SwiftInvest &mdash; grow your savings</a></p>
            <p>&#128279; <a href="redirect.php?url=https://www.example.net/help">Help Center &amp; FAQs</a></p>
        </div>

        <div class="note">
            &#9888;&#65039; This is a deliberately vulnerable application built for security
            training (OWASP WSTG-CLNT-04, Client-Side URL Redirect). Do not deploy on the public internet.
        </div>
    </div>

    <footer>
        SwiftBank Demo &middot; Training environment &middot; Not a real bank<br>
        <a href="redirect.php?url=https://www.example.com/privacy">Privacy</a> &middot;
        <a href="redirect.php?url=https://www.example.com/terms">Terms</a> &middot;
        <a href="redirect.php?url=https://www.example.com/contact">Contact us</a>
    </footer>
</body>
</html>
