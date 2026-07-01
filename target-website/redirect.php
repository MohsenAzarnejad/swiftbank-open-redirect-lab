<?php
/* ============================================================
   SwiftBank - "Leaving our site" link redirector (Target site)
   --------------------------------------------------------
   *** SECOND CLIENT-SIDE OPEN REDIRECT EXAMPLE ***
   OWASP WSTG-CLNT-04

   The site's partner/footer links all point here, e.g.
        redirect.php?url=https://www.example.com/insurance
   so this endpoint is easy to DISCOVER during a normal crawl or
   while proxying traffic through Burp.

   IMPORTANT (client-side vs server-side):
   Notice the server does NOT send an HTTP 302 with a Location
   header. It returns a normal 200 HTML page, and the redirect is
   performed by the JavaScript below. That is the tell-tale sign of
   a *client-side* redirect when you inspect the response in Burp.

   Two ways to supply the destination:
     1. ?url=<dest>   (query string)  -> visible in Burp / logs
     2. #<dest>       (URL fragment)   -> NEVER sent to the server,
                                          invisible in the proxy;
                                          you can only find it by
                                          reading this JavaScript.
   Both are vulnerable: neither validates the destination.
   ============================================================ */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaving SwiftBank&hellip;</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="topbar">
        <div class="brand"><span>&#127974;</span> SwiftBank</div>
        <nav><a href="index.php">Home</a></nav>
    </div>

    <div class="wrap center">
        <div class="card">
            <h1>You are leaving SwiftBank</h1>
            <p id="msg" class="muted">Redirecting you to our partner&hellip;</p>
        </div>
    </div>

<script>
/* ================================================================
   *** VULNERABLE CODE (client-side / DOM-based open redirect) ***
   The destination is read from the URL and used directly, with no
   validation, so any external URL is accepted.
   ================================================================ */
(function () {
    // Prefer the ?url= query parameter; fall back to the #fragment.
    var params = new URLSearchParams(window.location.search);
    var dest   = params.get('url');
    if (!dest && window.location.hash) {
        dest = decodeURIComponent(window.location.hash.substring(1));
    }

    if (dest) {
        // Vulnerable sink: attacker fully controls "dest".
        window.location = dest;
    } else {
        document.getElementById('msg').textContent =
            'No destination supplied. Returning home.';
        setTimeout(function () { window.location = 'index.php'; }, 1500);
    }
})();
</script>
</body>
</html>
