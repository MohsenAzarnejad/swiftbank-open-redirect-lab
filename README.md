# Client-Side URL Redirect — Hands-On Lab

A small, self-contained training lab that demonstrates a **Client-Side
(DOM-based) Open Redirect** vulnerability and how an attacker can weaponize it
to **phish credentials** — even though the link the victim clicks points at the
*real*, trusted website.

> Maps to **OWASP WSTG-CLNT-04** — [Testing for Client-Side URL Redirect](https://owasp.org/www-project-web-security-testing-guide/v41/4-Web_Application_Security_Testing/11-Client_Side_Testing/04-Testing_for_Client_Side_URL_Redirect).

> ⚠️ **For authorized security training and education only.** Everything here is
> intentionally vulnerable. Run it on an **isolated lab network** (e.g. two Kali
> VMs on a host-only network). Never expose it to the internet or use it against
> systems you do not own.

![SwiftBank home page — the vulnerable target application](images/01-swift-bank-home.png)

*The "SwiftBank" target application — a deliberately vulnerable demo bank used throughout this lab.*

---

## Table of contents
1. [What is a client-side open redirect?](#what-is-a-client-side-open-redirect)
2. [Client-side vs. server-side open redirect](#client-side-vs-server-side-open-redirect)
3. [The scenario](#the-scenario)
4. [Repository layout](#repository-layout)
5. [Lab setup (two Kali boxes)](#lab-setup-two-kali-boxes)
6. [Discovery — finding it in normal traffic first](#discovery--finding-it-in-normal-traffic-first)
7. [Walkthrough — running the attack](#walkthrough--running-the-attack)
8. [Exploit URLs (quick reference)](#exploit-urls-quick-reference)
9. [The second example (fragment-based)](#the-second-example-fragment-based)
10. [Impact](#impact)
11. [How to detect it](#how-to-detect-it)
12. [How to fix it](#how-to-fix-it)
13. [Talking points for the session](#talking-points-for-the-session)

---

## What is a client-side open redirect?

An **open redirect** is when a web app takes a URL (or partial URL) from
user-controllable input and sends the browser to it **without validating** that
the destination is trusted.

It is **client-side** when the redirect is performed by **JavaScript running in
the browser** (e.g. `window.location`, `location.href`, `location.replace()`),
reading from a client-controlled source such as `location.search`,
`location.hash`, or `document.referrer` — as opposed to the server sending an
HTTP `Location:` response header.

The vulnerable line in this lab (`target-website/login.php`) is simply:

```javascript
var returnUrl = new URLSearchParams(window.location.search).get('returnUrl');
window.location.href = returnUrl;   // <-- no validation = open redirect
```

A feature that legitimately exists to return a user to the page they wanted
(`login.php?returnUrl=/dashboard.php`) is abused to send them somewhere evil
(`login.php?returnUrl=http://attacker/login.php`).

---

## Client-side vs. server-side open redirect

| | Server-side | Client-side (this lab) |
|---|---|---|
| Who redirects? | The web server | JavaScript in the browser |
| Typical code | `header("Location: ".$_GET['url']);` | `window.location = params.get('url')` |
| Source of the value | Request (query/body/header) | `location.search`, `location.hash`, `document.referrer`, etc. |
| Visible in server logs? | Usually yes | Often **no** (especially `#fragment` payloads) |
| Found by | Reviewing server code / proxy | Reviewing **JS / DOM**, browser DevTools |

This lab focuses **only on the client-side variant**, and includes a
fragment-based example that is invisible to the server to drive the point home.

---

## The scenario

- **Victim site — "SwiftBank"** (`target-website/`): a fake online bank. Its
  login page has a `returnUrl` parameter handled by vulnerable JavaScript.
- **Attacker site** (`attacker-website/`): hosts a **pixel-perfect clone** of
  the SwiftBank login ("your session expired, please log in again"), captures
  whatever the victim types, and bounces them back to the real bank.

The trick: the malicious link's domain is the **real bank**. The victim
inspects the link, sees the legitimate domain, trusts it, and logs in. The
vulnerable redirect then silently forwards them to the attacker's clone.

---

## Repository layout

```
.
├── target-website/            # The vulnerable bank ("SwiftBank")
│   ├── index.php              # Home page
│   ├── login.php              # *** contains the client-side open redirect ***
│   ├── dashboard.php          # Post-login account page (needs session)
│   ├── logout.php
│   ├── redirect.php           # 2nd example: link tracker (?url= and #fragment)
│   └── assets/style.css
│
├── attacker-website/          # The malicious site
│   ├── index.html             # Attacker control panel + link generator
│   ├── login.php              # Phishing clone of SwiftBank login (same path for realism)
│   ├── capture.php            # Saves stolen creds, bounces victim to real bank
│   ├── stolen.php             # Viewer for captured credentials
│   ├── loot.txt               # (created at runtime; git-ignored)
│   └── assets/style.css
│
├── .gitignore
└── README.md
```

**Demo credentials for SwiftBank:** `john` / `password123`

---

## Lab setup (two Kali boxes)

Only **Apache + PHP** are required — both ship with Kali (just need installing/starting).

### On *each* Kali box

```bash
# Install Apache + PHP module (skip if already present)
sudo apt update
sudo apt install -y apache2 libapache2-mod-php php

# Start Apache
sudo systemctl start apache2

# Find this box's IP (note it for later)
ip a | grep inet
```

### Box 1 — Victim / Target (SwiftBank)

```bash
# Copy the target site into Apache's web root
sudo cp -r target-website/* /var/www/html/
sudo systemctl reload apache2
```
Browse to `http://<TARGET_IP>/` — you should see SwiftBank.

### Box 2 — Attacker

```bash
# Copy the attacker site into Apache's web root
sudo cp -r attacker-website/* /var/www/html/

# Let Apache write the loot file
sudo touch /var/www/html/loot.txt
sudo chown www-data:www-data /var/www/html/loot.txt
sudo systemctl reload apache2
```
Browse to `http://<ATTACKER_IP>/` — you should see the red **Attacker Control Panel**.

> **One-machine option:** You can also run both on a single host using two ports,
> e.g. serve the target on `:80` and the attacker on `:8080`
> (`php -S 0.0.0.0:8080` from inside `attacker-website/`). Two VMs is more
> realistic for a demo.

> **⚠️ Edit `capture.php` (required):** set
> `$REAL_BANK = 'http://<TARGET_IP>/login.php';` so the victim is bounced back to
> the real bank after the steal. If you leave the `TARGET_IP` placeholder in
> place, the post-capture redirect points at a host that doesn't exist and the
> victim sees a **blank page**. `capture.php` now detects this and shows a clear
> "Lab not configured" warning instead of a blank page — but you still must set
> the value for the bounce-back to work. (Credentials are captured either way.)

---

## Discovery — finding it in normal traffic first

> **This is the step most people skip.** You can't exploit a parameter you
> haven't found. Before crafting any payload, a pentester first browses the app
> like a normal user (through Burp/ZAP) and watches what parameters and endpoints
> the application itself produces. This lab is wired so those clues appear in
> normal traffic.

### 1. Proxy normal browsing and read the HTTP history

Set your browser to use Burp as its proxy, then just **use the site normally**:
click *Home → My Account → Log in*, log in, click the partner/footer links.
Watch Burp's **HTTP history**. You will now see the interesting requests appear
on their own:

| # | Method | URL | What it tells you |
|---|--------|-----|-------------------|
| 1 | GET | `/dashboard.php` | You clicked "My Account" while logged out… |
| 2 | GET | `/login.php?returnUrl=dashboard.php` | …and the app redirected you here. **There's a `returnUrl` parameter that holds a URL/path.** |
| 3 | GET | `/redirect.php?url=https://www.example.com/insurance` | A partner link routes through a **redirector that takes a full URL in `url`.** |

> If you never saw `returnUrl` before, it's because you browsed straight to
> `/login.php`. Click **"My Account" while logged out** (or use the "Log in"
> button) and the app emits `?returnUrl=` for you. That reflex — *try to reach a
> protected page and see where it sends you* — is the core discovery technique.

### 2. Recognise the redirect parameter names

Any parameter whose value is a URL or a path is a redirect candidate. Common
names to grep for in the history and in page source:

```
url  returnUrl  return  returnTo  next  redirect  redirectUrl
dest  destination  continue  goto  target  r  u  out  link
```

In Burp you can filter HTTP history or use **Search** for `http` / `returnUrl` /
`redirect` to surface them quickly.

### 3. Confirm the redirect is *client-side*, not server-side

Look at the **response** to `/redirect.php?url=...` in Burp:

- **Server-side** redirect → HTTP **`302`** with a **`Location:`** header.
- **Client-side** redirect (this lab) → HTTP **`200`** with an HTML body that
  contains JavaScript like `window.location = ...`. **No `Location:` header.**

So the tell is: the server answered `200 OK`, yet your browser still navigated
away. That navigation came from JavaScript → it's a client-side redirect.

### 4. Read the JavaScript to find the sink

View source / open DevTools on `login.php` and `redirect.php`. You'll find the
vulnerable sinks:

```javascript
// login.php
var returnUrl = new URLSearchParams(window.location.search).get('returnUrl');
window.location.href = returnUrl;          // sink, no validation

// redirect.php
var dest = new URLSearchParams(window.location.search).get('url')
        || decodeURIComponent(window.location.hash.substring(1));
window.location = dest;                    // sink, no validation
```

### 5. Probe the parameter

Change the value to an external origin and see if the browser leaves the site:

```
http://<TARGET_IP>/redirect.php?url=https://example.com
http://<TARGET_IP>/login.php?returnUrl=https://example.com   (redirects after login)
```

If your browser lands on `example.com`, the open redirect is confirmed — now
proceed to weaponise it (below).

---

## Walkthrough — running the attack

1. **Attacker** opens `http://<ATTACKER_IP>/` (the control panel), fills in the
   Target and Attacker IPs, and copies the generated malicious link.

   The exploit link — the value of `returnUrl` points at the **attacker's**
   cloned `login.php`:

   ```
   http://target.site/login.php?returnUrl=http://hacker.site/login.php
   ```

   With real lab IPs it looks like:

   ```
   http://<TARGET_IP>/login.php?returnUrl=http://<ATTACKER_IP>/login.php
   ```

   > URL-encoding the `returnUrl` value
   > (`...returnUrl=http%3A%2F%2F<ATTACKER_IP>%2Flogin.php`) is optional here but
   > is good practice — it survives filters, logging, and being pasted into other
   > tools. Both forms work in the browser.

   Notice the host is the **real bank**. Only the `returnUrl` is evil.

2. **Attacker** sends that link to the victim (email, chat, etc.).

3. **Victim** clicks it. Their browser loads the **genuine** SwiftBank login —
   correct domain, valid TLS (in the real world), nothing looks off.

4. **Victim** logs in with their real credentials (`john` / `password123`).
   Authentication **succeeds** on the real bank.

5. The bank's vulnerable JavaScript reads `returnUrl` and runs
   `window.location.href = "http://<ATTACKER_IP>/login.php"`. The victim is
   silently redirected to the attacker's clone.

6. The clone says **"Session expired — please log in again."** The victim,
   already mid-login on what was the real bank moments ago, re-enters their
   credentials.

7. `capture.php` writes the credentials to `loot.txt` and **bounces the victim
   back to the real bank**, so everything appears normal.

8. **Attacker** opens `http://<ATTACKER_IP>/stolen.php` and sees the harvested
   username and password. 🎯

---

## Exploit URLs (quick reference)

Send the victim any of the links below. In all of them the host is the **real
bank** (`target.site`) and the redirect destination is the **attacker's** clone
(`hacker.site/login.php`). Swap `target.site` / `hacker.site` for your lab IPs.

**Scenario 1 — `returnUrl` on the login page** (redirects *after* a successful login):

```
http://target.site/login.php?returnUrl=http://hacker.site/login.php
```

**Scenario 2 — the `redirect.php` link tracker** (redirects immediately):

```
# Variant A - query string (destination visible in server logs / Burp)
http://target.site/redirect.php?url=http://hacker.site/login.php

# Variant B - URL fragment (destination NEVER sent to the server; stealthier)
http://target.site/redirect.php#http://hacker.site/login.php
```

All three land the victim on the attacker's fake SwiftBank login, which captures
whatever they type and then bounces them back to the real bank.

---

## The second example (fragment-based)

`target-website/redirect.php` is a "you are leaving our site" link tracker used
by the partner/footer links. It accepts the destination **two ways**, both
vulnerable:

```
# Variant A - query string (discoverable in Burp / server logs)
http://<TARGET_IP>/redirect.php?url=http://<ATTACKER_IP>/login.php

# Variant B - URL fragment (stealthy; never sent to the server)
http://<TARGET_IP>/redirect.php#http://<ATTACKER_IP>/login.php
```

```javascript
var dest = new URLSearchParams(window.location.search).get('url')
        || decodeURIComponent(window.location.hash.substring(1));
window.location = dest;   // <-- vulnerable sink, no validation
```

Teaching points:

- **Variant A** is how you *discover* the endpoint — the partner links use
  `?url=`, so it shows up in normal traffic and in `access.log`.
- **Variant B** shows the purest "client-side" case: the part after `#` is
  **never sent to the server**, so it can't be found in web-server logs or by
  inspecting server-side code — you must read the **client-side JavaScript**.
  Prove it live with `sudo tail -f /var/log/apache2/access.log`: Variant A logs
  the full `url=` value, Variant B logs only `GET /redirect.php`.

---

## Impact

A client-side open redirect is rated "low severity" by scanners but is a
powerful building block:

- **Credential phishing** (this lab) — the link carries a trusted domain, which
  defeats "check the link before you click" user training and many email filters.
- **OAuth / SSO token theft** — if a `redirect_uri` / `returnUrl` is reflected
  into a client-side redirect, access tokens or auth codes in the URL can be
  leaked to an attacker-controlled origin.
- **Bypassing allow-lists & WAFs** — trusted domains in the link sail past
  reputation checks and link scanners.
- **Malware distribution / scams** — redirect users from a reputable site to a
  drive-by-download or fraud page.
- **Reputation damage** — your domain is the one "sending" users to the scam.

---

## How to detect it

- **Grep the client code** for redirect sinks fed by user input:
  - Sinks: `location`, `location.href`, `location.replace`, `location.assign`, `window.open`, `<meta http-equiv="refresh">`.
  - Sources: `location.search`, `location.hash`, `URLSearchParams`, `document.referrer`, `document.URL`.
- **Test parameters** named like `url`, `returnUrl`, `next`, `redirect`,
  `dest`, `continue`, `return`, `goto`, `r`, `u` with an external value and see
  if the browser navigates off-site.
- Use **browser DevTools** (Sources + breakpoints on `location` assignments) —
  not just a proxy, since fragment-based payloads never hit the wire.

---

## How to fix it

The golden rule: **never navigate to a destination derived from user input
without validation.** Pick the strongest option that fits:

1. **Don't take full URLs from the client.** Use an internal key/ID that maps to
   a known URL server-side (`?returnId=dashboard` → `/dashboard.php`).

2. **Allow only same-origin, relative paths.** Reject anything that isn't a
   local path:

   ```javascript
   function safeRedirect(target) {
       // Must be a relative path beginning with a single "/", and NOT "//"
       if (typeof target === 'string' && /^\/[^\/\\]/.test(target)) {
           window.location.href = target;
       } else {
           window.location.href = '/dashboard.php';   // safe default
       }
   }
   ```

3. **Or validate against an allow-list** of permitted hosts; resolve the URL and
   confirm its origin is in the list before redirecting.

4. **Beware of bypasses:** `//evil.com` (protocol-relative), `https:evil.com`,
   `\/\/evil.com`, backslashes, `@` tricks (`https://trusted@evil.com`),
   whitespace/control characters, and double-encoding. Prefer parsing with the
   `URL` API and checking `.origin`, not string matching.

5. For external links you *must* support, show an **interstitial** that displays
   the real destination and requires a click — and still validate.

---

## Talking points for the session

- "The domain in the link is real — so why is it dangerous?" → the *parameter*,
  not the host, controls where you end up.
- Why scanners under-rate it, but red teams love it.
- Server-side vs client-side: show that the fragment payload leaves **nothing**
  in the Apache `access.log` (`sudo tail -f /var/log/apache2/access.log`).
- Tie it to real-world OAuth `redirect_uri` token theft.
- End on the fix: internal keys / same-origin allow-list / `URL` origin checks.

---

### Cleanup

```bash
# Target box
sudo rm -rf /var/www/html/*
# Attacker box
sudo rm -rf /var/www/html/*
```

---

## License

Released under the [MIT License](LICENSE). This is intentionally vulnerable,
education-only software — see the disclaimer in the `LICENSE` file. Do not deploy
it on the public internet or use it against systems you do not own.

---

*Built for the "Offense for Defense" training series — Session 06: Clickjacking,
DOM-Based Vulnerabilities & Client-Side URL Redirect.*
