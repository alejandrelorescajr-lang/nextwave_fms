<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
if (file_exists(__DIR__ . '/includes/logo_helpers.php')) {
    require_once __DIR__ . '/includes/logo_helpers.php';
}
start_secure_session();

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$info  = '';
$emailVal = '';
$rememberChecked = false;

// Pre-fill from remember-me cookie (email hint only, never password)
if (!empty($_COOKIE['nw_fms_email'])) {
    $emailVal = (string)$_COOKIE['nw_fms_email'];
    $rememberChecked = true;
}

if (!empty($_GET['timeout'])) {
    $info = 'Your session expired due to inactivity. Please sign in again.';
} elseif (!empty($_GET['logged_out'])) {
    $info = 'You have been signed out.';
}

// Helper: ensure login_attempts table exists safely
function nw_ensure_login_audit(PDO $pdo): void {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS login_attempts (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(190) NOT NULL,
                ip_address VARCHAR(64) NOT NULL,
                user_agent VARCHAR(255) NULL,
                success TINYINT(1) NOT NULL DEFAULT 0,
                reason VARCHAR(120) NULL,
                attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_email_time (email, attempted_at),
                INDEX idx_ip_time (ip_address, attempted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Throwable $e) {
        // Ignore if DB user lacks DDL privileges
    }
}

function nw_record_attempt(PDO $pdo, string $email, string $ip, string $ua, bool $success, string $reason): void {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO login_attempts (email, ip_address, user_agent, success, reason)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$email, $ip, mb_substr($ua, 0, 250), $success ? 1 : 0, $reason]);
    } catch (Throwable $e) {
        // Non-blocking
    }
}

function nw_is_locked_out(PDO $pdo, string $email, string $ip): ?int {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS cnt, MAX(attempted_at) AS last_at
            FROM login_attempts
            WHERE success = 0
              AND (email = ? OR ip_address = ?)
              AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)
        ");
        $stmt->execute([$email, $ip]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $cnt = (int)($row['cnt'] ?? 0);
        if ($cnt >= 5 && !empty($row['last_at'])) {
            $unlockTs = strtotime((string)$row['last_at']) + (15 * 60);
            $rem = $unlockTs - time();
            if ($rem > 0) {
                return $rem;
            }
        }
    } catch (Throwable $e) {
        // Non-blocking
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailVal = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $rememberChecked = !empty($_POST['remember_email']);
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');

    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ($emailVal === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        try {
            $pdo = db();
            nw_ensure_login_audit($pdo);

            $lockRemaining = nw_is_locked_out($pdo, mb_strtolower($emailVal), $ip);
            if ($lockRemaining !== null) {
                $mins = (int)ceil($lockRemaining / 60);
                $error = "Too many failed attempts. Please wait {$mins} minute(s) before trying again.";
                nw_record_attempt($pdo, mb_strtolower($emailVal), $ip, $ua, false, 'rate_limited');
            } else {
                $q = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?) AND is_active = 1 LIMIT 1');
                $q->execute([$emailVal]);
                $u = $q->fetch(PDO::FETCH_ASSOC);

                if ($u && password_verify($password, (string)($u['password_hash'] ?? ''))) {
                    // Rehash if algorithm/cost upgraded
                    if (password_needs_rehash((string)$u['password_hash'], PASSWORD_DEFAULT)) {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $u['id']]);
                    }

                    session_regenerate_id(true);
                    $_SESSION['user_id']    = $u['id'];
                    $_SESSION['user_name']  = $u['name'] ?? $u['email'];
                    $_SESSION['user_email'] = $u['email'];
                    $_SESSION['role']       = $u['role'] ?? 'user';
                    $_SESSION['last_active'] = time();

                    // Remember email hint cookie (30 days)
                    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                    if ($rememberChecked) {
                        setcookie('nw_fms_email', $emailVal, [
                            'expires'  => time() + (30 * 86400),
                            'path'     => '/',
                            'secure'   => $secure,
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                    } else {
                        setcookie('nw_fms_email', '', [
                            'expires'  => time() - 3600,
                            'path'     => '/',
                            'secure'   => $secure,
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                    }

                    $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
                    nw_record_attempt($pdo, mb_strtolower($emailVal), $ip, $ua, true, 'ok');

                    // Safe internal redirect
                    $next = trim((string)($_POST['next'] ?? ''));
                    if ($next !== '' && preg_match('/^[a-zA-Z0-9_\-\/\.\?=&]+$/', $next) && !str_contains($next, '://') && !str_starts_with($next, '//')) {
                        header('Location: ' . $next);
                    } else {
                        header('Location: index.php');
                    }
                    exit;
                }

                $error = 'Invalid email or password.';
                nw_record_attempt($pdo, mb_strtolower($emailVal), $ip, $ua, false, 'bad_credentials');
            }
        } catch (Throwable $e) {
            $error = 'Database is not ready. Run install.php first.';
        }
    }
}

$token = csrf_token();
$nextParam = trim((string)($_GET['next'] ?? ($_POST['next'] ?? '')));

// Branding from app_settings (if logo_helpers.php is loaded)
$brandName = 'NEXTWAVE TECH-CONN CORPORATION';
$logoWidth = 120;
$logoSrc   = '';
if (function_exists('fms_get_setting')) {
    try {
        $pdo = db();
        $brandName = fms_get_setting($pdo, 'company_name', $brandName);
        $logoWidth = max(48, min(220, (int)fms_get_setting($pdo, 'company_logo_width', '120')));
        $logoRel   = trim(fms_get_setting($pdo, 'company_logo', ''), '/');
        if ($logoRel !== '' && file_exists(__DIR__ . '/' . $logoRel)) {
            $logoSrc = $logoRel;
        }
    } catch (Throwable $e) {
        // Fallback to default branding
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in · <?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?> FMS</title>
  <link rel="stylesheet" href="assets/css/styles.css">
  <style>
    :root {
      --nw-navy: #07192f;
      --nw-blue: #0b4da2;
      --nw-accent: #f97316;
      --nw-border: #dbe4f0;
      --nw-muted: #5a6b82;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      display: grid;
      grid-template-columns: 1.05fr 1fr;
      background: #f3f6fa;
      font-family: 'Segoe UI', system-ui, -apple-system, Arial, sans-serif;
      color: #0f172a;
    }
    .brand-panel {
      background: radial-gradient(circle at top right, rgba(11,77,162,.45), transparent 55%),
                  linear-gradient(160deg, #051224 0%, var(--nw-navy) 60%, #0b2d56 100%);
      color: #fff;
      padding: 48px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .brand-badge {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      background: rgba(255,255,255,.08);
      border: 1px solid rgba(255,255,255,.16);
      padding: 10px 14px;
      border-radius: 12px;
      width: fit-content;
    }
    .brand-badge img {
      max-height: 44px;
      width: auto;
      object-fit: contain;
      background: #fff;
      padding: 4px 6px;
      border-radius: 8px;
    }
    .brand-panel h1 {
      font-size: 32px;
      line-height: 1.15;
      margin: 24px 0 12px;
      letter-spacing: -0.02em;
    }
    .brand-panel p {
      color: rgba(255,255,255,.8);
      font-size: 15px;
      line-height: 1.6;
      max-width: 440px;
      margin: 0;
    }
    .feature-list {
      list-style: none;
      padding: 0;
      margin: 28px 0 0;
      display: grid;
      gap: 10px;
      font-size: 13.5px;
      color: rgba(255,255,255,.88);
    }
    .feature-list li::before {
      content: "✓ ";
      color: #38bdf8;
      font-weight: 700;
      margin-right: 6px;
    }
    .brand-foot {
      font-size: 12px;
      color: rgba(255,255,255,.6);
    }
    .auth-panel {
      display: grid;
      place-items: center;
      padding: 32px 20px;
    }
    .login-card {
      width: min(430px, 100%);
      background: #fff;
      border: 1px solid var(--nw-border);
      border-radius: 18px;
      padding: 34px;
      box-shadow: 0 20px 50px rgba(7, 25, 47, 0.08);
    }
    .mobile-logo { display: none; text-align: center; margin-bottom: 18px; }
    .mobile-logo img { max-height: 52px; width: auto; object-fit: contain; }
    .login-card h2 { margin: 0 0 6px; font-size: 24px; color: var(--nw-navy); }
    .login-card .sub { margin: 0 0 22px; color: var(--nw-muted); font-size: 14px; }
    .alert {
      padding: 11px 14px;
      border-radius: 10px;
      font-size: 13.5px;
      margin-bottom: 16px;
      line-height: 1.4;
    }
    .alert-err { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .alert-info { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .field { margin-bottom: 16px; }
    .field label { display: block; font-size: 13px; font-weight: 600; color: #1e293b; margin-bottom: 6px; }
    .input-wrap { position: relative; display: flex; align-items: center; }
    .input-wrap input {
      width: 100%;
      padding: 12px 44px 12px 13px;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      font-size: 14px;
      transition: border-color .15s, box-shadow .15s;
    }
    .input-wrap input:focus {
      outline: none;
      border-color: var(--nw-blue);
      box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.14);
    }
    .toggle-pw {
      position: absolute;
      right: 10px;
      background: transparent;
      border: none;
      color: var(--nw-muted);
      cursor: pointer;
      font-size: 12px;
      font-weight: 600;
      padding: 4px 6px;
    }
    .row-opts {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      font-size: 13px;
      color: var(--nw-muted);
    }
    .row-opts label { display: inline-flex; align-items: center; gap: 7px; cursor: pointer; margin: 0; }
    .btn-submit {
      width: 100%;
      padding: 12.5px 16px;
      border: none;
      border-radius: 10px;
      background: linear-gradient(135deg, var(--nw-blue), #093b7d);
      color: #fff;
      font-size: 14.5px;
      font-weight: 600;
      cursor: pointer;
      transition: transform .08s, opacity .15s;
    }
    .btn-submit:hover { opacity: .96; }
    .btn-submit:active { transform: translateY(1px); }
    .caps-hint { display: none; color: #b45309; font-size: 12px; margin-top: 5px; }
    .card-foot {
      margin-top: 20px;
      padding-top: 14px;
      border-top: 1px solid #eef2f7;
      display: flex;
      justify-content: space-between;
      font-size: 12px;
      color: var(--nw-muted);
    }
    @media (max-width: 900px) {
      body { grid-template-columns: 1fr; }
      .brand-panel { display: none; }
      .mobile-logo { display: block; }
    }
  </style>
</head>
<body>
  <section class="brand-panel">
    <div>
      <div class="brand-badge">
        <?php if ($logoSrc !== ''): ?>
          <img src="<?= htmlspecialchars($logoSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?>">
        <?php else: ?>
          <strong style="font-size:18px;letter-spacing:.04em;">NW</strong>
        <?php endif; ?>
        <span style="font-weight:600;font-size:14px;"><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
      <h1>Financial Management System</h1>
      <p>Centralized accounting, vouchers, treasury controls, tax compliance, and branch reporting for NextWave operations.</p>
      <ul class="feature-list">
        <li>Role-based access &amp; session regeneration</li>
        <li>Brute-force protection &amp; login audit trail</li>
        <li>Dynamic logo &amp; branding from app_settings</li>
      </ul>
    </div>
    <div class="brand-foot">Caloocan City · Internal Finance Portal</div>
  </section>

  <main class="auth-panel">
    <div class="login-card">
      <div class="mobile-logo">
        <?php if ($logoSrc !== ''): ?>
          <img src="<?= htmlspecialchars($logoSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?>" style="max-width:<?= $logoWidth ?>px;">
        <?php endif; ?>
      </div>
      <h2>Sign in</h2>
      <p class="sub">Enter your authorized NextWave FMS credentials.</p>

      <?php if ($info !== ''): ?>
        <div class="alert alert-info"><?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <div class="alert alert-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php endif; ?>

      <form method="post" id="loginForm" novalidate>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="next" value="<?= htmlspecialchars($nextParam, ENT_QUOTES, 'UTF-8') ?>">

        <div class="field">
          <label for="email">Email address</label>
          <div class="input-wrap">
            <input type="email" id="email" name="email" required autocomplete="username"
                   value="<?= htmlspecialchars($emailVal, ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="name@nextwave.ph">
          </div>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="input-wrap">
            <input type="password" id="password" name="password" required autocomplete="current-password"
                   placeholder="••••••••••••">
            <button type="button" class="toggle-pw" id="togglePw" aria-label="Show password">Show</button>
          </div>
          <div class="caps-hint" id="capsHint">Caps Lock is on.</div>
        </div>

        <div class="row-opts">
          <label><input type="checkbox" name="remember_email" value="1" <?= $rememberChecked ? 'checked' : '' ?>> Remember email</label>
          <span>Protected session</span>
        </div>

        <button type="submit" class="btn-submit" id="submitBtn">Sign in</button>
      </form>

      <div class="card-foot">
        <span>NEXTWAVE FMS</span>
        <span>Audit enabled</span>
      </div>
    </div>
  </main>

  <script>
    (function () {
      const pw = document.getElementById('password');
      const toggle = document.getElementById('togglePw');
      const caps = document.getElementById('capsHint');
      const form = document.getElementById('loginForm');
      const btn = document.getElementById('submitBtn');

      if (toggle && pw) {
        toggle.addEventListener('click', function () {
          const isPw = pw.type === 'password';
          pw.type = isPw ? 'text' : 'password';
          toggle.textContent = isPw ? 'Hide' : 'Show';
          toggle.setAttribute('aria-label', isPw ? 'Hide password' : 'Show password');
        });
      }
      if (pw && caps) {
        const checkCaps = (e) => {
          caps.style.display = e.getModifierState && e.getModifierState('CapsLock') ? 'block' : 'none';
        };
        pw.addEventListener('keyup', checkCaps);
        pw.addEventListener('keydown', checkCaps);
      }
      if (form && btn) {
        form.addEventListener('submit', function () {
          btn.disabled = true;
          btn.textContent = 'Signing in...';
        });
      }
    })();
  </script>
</body>
</html>
