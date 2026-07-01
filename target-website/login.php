<?php
/* ============================================================
   SwiftBank - Login page  (Target / Vulnerable site)
   --------------------------------------------------------
   *** THIS PAGE CONTAINS THE CLIENT-SIDE OPEN REDIRECT ***
   OWASP WSTG-CLNT-04 (Testing for Client-Side URL Redirect)

   Demo credentials:   username: john    password: password123

   The vulnerability is NOT in the PHP. The PHP just authenticates.
   The flaw lives in the JavaScript at the bottom of this file,
   which reads the "returnUrl" parameter from the URL and assigns
   it directly to window.location.href WITHOUT validation.
   ============================================================ */
session_start();

$error = '';
$loginSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Hard-coded "user database" - training only, no real DB needed.
    if ($username === 'john' && $password === 'password123') {
        $_SESSION['authenticated'] = true;
        $_SESSION['user'] = $username;
        $loginSuccess = true;          // triggers the client-side redirect below
    } else {
        $error = 'Invalid username or password. (Hint: john / password123)';
    }
}

// Preserve the query string (which carries ?returnUrl=...) across the POST,
// so the form submits back to the same URL the victim arrived on.
$queryString = $_SERVER['QUERY_STRING'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in &middot; SwiftBank</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="topbar">
        <div class="brand"><span>&#127974;</span> SwiftBank</div>
        <nav><a href="index.php">Home</a></nav>
    </div>

    <div class="wrap center">
        <div class="card">
            <h1>Welcome back</h1>
            <p class="muted">Log in to access your accounts.</p>

            <?php if ($error): ?>
                <div class="alert"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!$loginSuccess): ?>
            <form method="POST" action="login.php<?php echo $queryString ? '?' . htmlspecialchars($queryString) : ''; ?>">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" autofocus required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <button class="btn" type="submit">Log in</button>
            </form>
            <?php else: ?>
                <div class="note">&#9989; Login successful. Redirecting you&hellip;</div>
            <?php endif; ?>
        </div>

        <p class="muted" style="text-align:center;">Demo account &mdash; john / password123</p>
    </div>

    <footer>SwiftBank Demo &middot; Training environment &middot; Not a real bank</footer>

<?php if ($loginSuccess): ?>
<script>
/* ================================================================
   *** VULNERABLE CODE  (Client-Side Open Redirect) ***

   After a successful login, the app tries to send the user back to
   the page they originally requested, passed in the "returnUrl"
   query parameter, e.g.:
        login.php?returnUrl=/dashboard.php

   PROBLEM: the value is taken straight from the URL and assigned to
   window.location.href with NO validation. An attacker can therefore
   set returnUrl to ANY external site:
        login.php?returnUrl=https://evil.example/login.php

   Because the link points at the REAL SwiftBank domain, the victim
   trusts it, logs in for real, and is then bounced to the attacker.
   ================================================================ */
(function () {
    var params    = new URLSearchParams(window.location.search);
    var returnUrl = params.get('returnUrl') || 'dashboard.php';

    // <-- The vulnerable sink. No allow-list, no same-origin check.
    window.location.href = returnUrl;
})();
</script>
<?php endif; ?>
</body>
</html>
