<?php
/**
 * Pharma Sales CRM installer — Solvix Web.
 * For a new installation only: checks the hosting, writes the settings file, creates the tables and
 * hands over to the first-time setup (company and admin). It refuses to run once the CRM is installed.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$envFile = $root.'/.env';
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");

$installed = is_file($envFile) && preg_match('/^APP_KEY=base64:\S+/m', (string) file_get_contents($envFile));
$e = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$checks = [
    ['PHP 8.2 or newer', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION],
    ['PDO MySQL', extension_loaded('pdo_mysql'), ''],
    ['OpenSSL', extension_loaded('openssl'), ''],
    ['Mbstring', extension_loaded('mbstring'), ''],
    ['Intl', extension_loaded('intl'), ''],
    ['GD (images in PDFs)', extension_loaded('gd'), ''],
    ['Zip (Excel files)', extension_loaded('zip'), ''],
    ['Fileinfo', extension_loaded('fileinfo'), ''],
    ['Settings file can be written', is_writable($root), $root],
    ['storage folder writable', is_writable($root.'/storage'), ''],
    ['bootstrap/cache writable', is_writable($root.'/bootstrap/cache'), ''],
    ['vendor folder present (full zip uploaded)', is_file($root.'/vendor/autoload.php'), ''],
];
$ready = ! in_array(false, array_column($checks, 1), true);
$errors = [];
$done = null;
$scheme = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
$guessUrl = $scheme.'://'.($_SERVER['HTTP_HOST'] ?? 'localhost');
$v = ['app_url' => $guessUrl, 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => ''];

if (! $installed && $ready && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // Same-site form only
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url($guessUrl, PHP_URL_HOST)) {
        $errors[] = 'Please use the form on this page.';
    }
    foreach (array_keys($v) as $k) {
        $v[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $pass = (string) ($_POST['db_pass'] ?? '');
    if (! preg_match('#^https?://[a-z0-9.\-]+(:\d+)?(/[A-Za-z0-9._~\-/]*)?$#i', $v['app_url'])) {
        $errors[] = 'Website address looks wrong, e.g. https://crm.yourcompany.com';
    }
    if (! preg_match('/^[A-Za-z0-9.\-_]+$/', $v['db_host']) || ! ctype_digit($v['db_port'])) {
        $errors[] = 'Database server or port looks wrong (usually localhost and 3306).';
    }
    if (! preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $v['db_name']) || ! preg_match('/^[A-Za-z0-9_\-.@]{1,80}$/', $v['db_user'])) {
        $errors[] = 'Enter the database name and user exactly as made in your hosting panel.';
    }
    if (! $errors) {
        try {
            $pdo = new PDO("mysql:host={$v['db_host']};port={$v['db_port']};dbname={$v['db_name']};charset=utf8mb4", $v['db_user'], $pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]);
            if ($pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn()) {
                $errors[] = 'This database already has a CRM in it. Use a new, empty database.';
            }
        } catch (Throwable $ex) {
            $errors[] = 'Could not connect to the database: check the name, user and password. ('.$e(mb_substr($ex->getMessage(), 0, 120)).')';
        }
    }
    if (! $errors) {
        // Single quotes keep the password exactly as typed; double quotes only if it has a single quote.
        $q = static fn (string $s) => ! str_contains($s, "'") ? "'".$s."'" : '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $s).'"';
        $setupCode = strtoupper(bin2hex(random_bytes(5)));
        $set = [
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'APP_URL' => rtrim($v['app_url'], '/'), 'APP_ENV' => 'production', 'APP_DEBUG' => 'false',
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => $v['db_host'], 'DB_PORT' => $v['db_port'], 'DB_DATABASE' => $v['db_name'], 'DB_USERNAME' => $v['db_user'],
            'DB_PASSWORD' => $q($pass), 'CRM_SETUP_CODE' => $setupCode, 'SESSION_SECURE_COOKIE' => str_starts_with($v['app_url'], 'https://') ? 'true' : 'false',
        ];
        $lines = is_file($root.'/.env.example') ? file($root.'/.env.example', FILE_IGNORE_NEW_LINES) : [];
        $seen = [];
        foreach ($lines as $i => $line) {
            if (preg_match('/^([A-Z0-9_]+)=/', $line, $m) && array_key_exists($m[1], $set)) {
                $lines[$i] = $m[1].'='.$set[$m[1]];
                $seen[$m[1]] = true;
            }
        }
        foreach ($set as $k => $val) {
            if (! isset($seen[$k])) {
                $lines[] = $k.'='.$val;
            }
        }
        if (file_put_contents($envFile, implode("\n", $lines)."\n", LOCK_EX) === false) {
            $errors[] = 'Could not write the settings file. Check folder permissions.';
        } else {
            @chmod($envFile, 0640);
            try {
                require $root.'/vendor/autoload.php';
                $app = require $root.'/bootstrap/app.php';
                $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
                if (Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]) !== 0) {
                    throw new RuntimeException(trim(Illuminate\Support\Facades\Artisan::output()));
                }
                @file_put_contents($root.'/storage/installed.lock', date('c'));
                $done = ['url' => rtrim($v['app_url'], '/').'/setup?code='.rawurlencode($setupCode), 'code' => $setupCode];
            } catch (Throwable $ex) {
                @unlink($envFile); // try again from the start
                $errors[] = 'Tables could not be created: '.$e(mb_substr($ex->getMessage(), 0, 200));
            }
        }
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Install · Pharma Sales CRM</title>
<style>
  body{font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:#f3f5f4;color:#14201a;margin:0;padding:24px 16px}
  main{max-width:640px;margin:0 auto;background:#fff;border:1px solid #dfe6e2;border-radius:14px;padding:24px}
  h1{font-size:1.4rem;margin:0 0 4px}p{line-height:1.5}.muted{color:#5d6d65;font-size:.9rem}
  label{display:block;font-weight:600;font-size:.85rem;margin:12px 0 4px}input{width:100%;box-sizing:border-box;padding:10px;border:1px solid #c9d4cf;border-radius:8px;font:inherit}
  .row{display:grid;grid-template-columns:2fr 1fr;gap:10px}button,.btn{display:inline-block;margin-top:16px;background:#16803d;color:#fff;border:0;border-radius:8px;padding:11px 18px;font:inherit;font-weight:600;text-decoration:none;cursor:pointer}
  ul{padding-left:0;list-style:none}li{padding:4px 0;border-bottom:1px solid #eef2f0}.ok{color:#16803d}.bad{color:#b42318}
  .err{background:#fde8e8;color:#b42318;padding:10px;border-radius:8px}.code{font-family:monospace;font-size:1.3rem;letter-spacing:2px;background:#eef3f0;padding:8px 12px;border-radius:8px;display:inline-block}
  footer{text-align:center;color:#7e9187;font-size:.8rem;margin-top:16px}
</style></head><body><main>
<h1>Pharma Sales CRM · Install</h1>
<?php if ($installed && ! $done): ?>
  <p>The CRM is already installed on this website.</p><a class="btn" href="<?= $e($guessUrl) ?>/login">Open the CRM</a>
<?php elseif ($done): ?>
  <p class="ok"><b>Installed.</b> One step left: create the company and the admin login.</p>
  <p>Your one-time setup code: <span class="code"><?= $e($done['code']) ?></span></p>
  <a class="btn" href="<?= $e($done['url']) ?>">Create company and admin</a>
  <p class="muted">Then enter the licence key from Solvix Web (the CRM asks for it after the first login, Admin → Licence) and add the cron job (one line) as shown in the install guide.</p>
<?php else: ?>
  <p class="muted">Before you start: in your hosting panel create a MySQL database and a user for it, and keep the name, user and password ready.</p>
  <h2>1. Hosting check</h2>
  <ul><?php foreach ($checks as [$name, $ok, $info]): ?><li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?> <?= $e($name) ?> <span class="muted"><?= $e($info) ?></span></li><?php endforeach ?></ul>
  <?php if (! $ready): ?><p class="err">Fix the items marked ✗ (ask your hosting support), then reload this page.</p><?php else: ?>
  <h2>2. Database and website</h2>
  <?php foreach ($errors as $er): ?><p class="err"><?= $er ?></p><?php endforeach ?>
  <form method="post" autocomplete="off">
    <label for="app_url">Website address of the CRM</label><input id="app_url" name="app_url" required value="<?= $e($v['app_url']) ?>">
    <div class="row"><div><label for="db_host">Database server</label><input id="db_host" name="db_host" required value="<?= $e($v['db_host']) ?>"></div>
      <div><label for="db_port">Port</label><input id="db_port" name="db_port" required value="<?= $e($v['db_port']) ?>"></div></div>
    <label for="db_name">Database name</label><input id="db_name" name="db_name" required value="<?= $e($v['db_name']) ?>">
    <label for="db_user">Database user</label><input id="db_user" name="db_user" required value="<?= $e($v['db_user']) ?>">
    <label for="db_pass">Database password</label><input type="password" id="db_pass" name="db_pass" required>
    <button>Install</button>
  </form>
  <?php endif ?>
<?php endif ?>
</main><footer>Designed &amp; developed by Solvix Web · Damini Rana · +91 82190 60177</footer></body></html>
