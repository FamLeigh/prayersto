<?php
// Admin auth + user management. Loosely modeled on sellinglane/admin/auth.php
// but accepts ANY email (not domain-restricted) and uses session name `pt_adm`.

if (session_status() === PHP_SESSION_NONE) {
  session_name('pt_adm');
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}

function admin_config_path(): string { return __DIR__ . '/config.php'; }

function admin_config(): array {
  static $cfg = null;
  static $ver = 0;
  $curVer = $GLOBALS['__admin_cfg_cache_bust'] ?? 0;
  if ($cfg === null || $ver !== $curVer) {
    $f = admin_config_path();
    $cfg = file_exists($f) ? require $f : ['users' => [], 'site_name' => 'Prayers To'];
    $ver = $curVer;
  }
  return $cfg;
}

function admin_save_config(array $cfg, bool $invalidatePwCache = true): void {
  $out = "<?php\n// Admin users & config. Edit via Profile / Users pages.\n\nreturn " . var_export($cfg, true) . ";\n";
  $configFile = admin_config_path();
  file_put_contents($configFile, $out);
  $GLOBALS['__admin_cfg_cache_bust'] = microtime(true);
  if (function_exists('opcache_invalidate')) @opcache_invalidate($configFile, true);
  $cacheFile = __DIR__ . '/.default_pw_cache';
  if ($invalidatePwCache) { @unlink($cacheFile); return; }
  if (is_file($cacheFile)) {
    $cached = json_decode(@file_get_contents($cacheFile), true);
    if (is_array($cached) && array_key_exists('has_default', $cached)) {
      $cached['mtime'] = @filemtime($configFile) ?: 0;
      @file_put_contents($cacheFile, json_encode($cached));
    }
  }
}

// ── Login throttling ─────────────────────────────────────────────
function admin_login_attempts_file(): string { return __DIR__ . '/.login-attempts.json'; }

function admin_login_throttle_load(): array {
  $f = admin_login_attempts_file();
  if (!file_exists($f)) return [];
  $d = json_decode(@file_get_contents($f), true);
  return is_array($d) ? $d : [];
}
function admin_login_throttle_save(array $d): void { @file_put_contents(admin_login_attempts_file(), json_encode($d)); }

function admin_login_locked_seconds(string $ip): int {
  if ($ip === '') return 0;
  $rec = admin_login_throttle_load()[$ip] ?? null;
  if (!$rec || empty($rec['until'])) return 0;
  return max(0, (int)$rec['until'] - time());
}

function admin_login_throttle_record_failure(string $ip): void {
  if ($ip === '') return;
  $data = admin_login_throttle_load();
  $now  = time();
  $rec  = $data[$ip] ?? ['count' => 0, 'first' => $now, 'until' => 0];
  if ($now - ($rec['first'] ?? 0) > 900) $rec = ['count' => 0, 'first' => $now, 'until' => 0];
  $rec['count'] = (int)$rec['count'] + 1;
  $rec['last']  = $now;
  if ($rec['count'] >= 5) $rec['until'] = $now + 900;
  $data[$ip] = $rec;
  foreach ($data as $k => $v) {
    if (($v['last'] ?? 0) < $now - 3600 && ($v['until'] ?? 0) < $now) unset($data[$k]);
  }
  admin_login_throttle_save($data);
}

function admin_login_throttle_clear(string $ip): void {
  if ($ip === '') return;
  $data = admin_login_throttle_load();
  unset($data[$ip]);
  admin_login_throttle_save($data);
}

// ── Users ────────────────────────────────────────────────────────
function admin_users(): array { return admin_config()['users'] ?? []; }
function admin_user(string $email): ?array { return admin_users()[$email] ?? null; }

function admin_current_user(): ?array {
  if (empty($_SESSION['admin_user'])) return null;
  $u = admin_user($_SESSION['admin_user']);
  if ($u) $u['email'] = $_SESSION['admin_user'];
  return $u;
}

function admin_save_user(string $email, array $data): void {
  $cfg = admin_config();
  $cfg['users'][$email] = array_merge($cfg['users'][$email] ?? [], $data);
  $passwordChanged = array_key_exists('password_hash', $data);
  admin_save_config($cfg, $passwordChanged);
}

function admin_delete_user(string $email): bool {
  $cfg = admin_config();
  if (!isset($cfg['users'][$email])) return false;
  if (count($cfg['users']) <= 1) return false;
  unset($cfg['users'][$email]);
  admin_save_config($cfg);
  return true;
}

function admin_is_logged_in(): bool { return !empty($_SESSION['admin_user']); }

function admin_roles(): array {
  return ['admin' => 'Admin', 'author' => 'Author', 'display' => 'Display only (no login)'];
}
function admin_user_role(?array $u): string {
  if (!$u) return 'display';
  $r = $u['role'] ?? '';
  if (!array_key_exists($r, admin_roles())) return 'admin';
  return $r;
}
function admin_can_login(?array $u): bool {
  if (!$u || empty($u['password_hash'])) return false;
  return admin_user_role($u) !== 'display';
}
function admin_current_role(): string { return admin_user_role(admin_current_user()); }

function admin_require_admin(): void {
  if (admin_current_role() !== 'admin') {
    http_response_code(403);
    echo '<!doctype html><meta charset="utf-8"><title>Forbidden</title>';
    echo '<div style="font-family:system-ui;max-width:480px;margin:80px auto;padding:1.5rem;border:1px solid #fca5a5;background:#fef2f2;border-radius:8px;">';
    echo '<h1 style="color:#b91c1c;margin:0 0 .5rem;font-size:1.25rem;">Admins only</h1>';
    echo '<p style="color:#7f1d1d;margin:0 0 1rem;">Your account doesn\'t have permission to access this page.</p>';
    echo '<a href="dashboard.php" style="color:#7a1f2b;">← Back to dashboard</a></div>';
    exit;
  }
}

function admin_require_login(): void {
  if (!admin_is_logged_in()) {
    $_SESSION['admin_redirect'] = $_SERVER['REQUEST_URI'] ?? '';
    header('Location: login.php');
    exit;
  }
}

function admin_is_default_password(): bool {
  static $memo = null;
  if ($memo !== null) return $memo;
  $configFile = admin_config_path();
  $cacheFile  = __DIR__ . '/.default_pw_cache';
  $configMtime = @filemtime($configFile) ?: 0;
  if (is_file($cacheFile)) {
    $c = json_decode(@file_get_contents($cacheFile), true);
    if (is_array($c) && ($c['mtime'] ?? 0) === $configMtime && isset($c['has_default'])) {
      return $memo = (bool)$c['has_default'];
    }
  }
  $has = false;
  foreach (admin_users() as $u) {
    if (!empty($u['password_hash']) && password_verify('changeme', $u['password_hash'])) { $has = true; break; }
  }
  @file_put_contents($cacheFile, json_encode(['mtime' => $configMtime, 'has_default' => $has]));
  return $memo = $has;
}

function admin_csrf_token(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
  return $_SESSION['csrf'];
}
function admin_verify_csrf(?string $t): bool {
  return !empty($_SESSION['csrf']) && !empty($t) && hash_equals($_SESSION['csrf'], $t);
}

// ── Auto-bootstrap default user if config.php is missing ────────
// On first run, copy config.example.php → config.php so the admin works
// out of the box. The default user is `me@kevinleigh.com` / `changeme`
// — the login screen flags this until it's changed in Profile.
function admin_bootstrap_default_config(): void {
  $configFile = admin_config_path();
  if (file_exists($configFile)) return;
  $example = __DIR__ . '/config.example.php';
  if (!file_exists($example)) return;
  @copy($example, $configFile);
}
admin_bootstrap_default_config();
