<?php
declare(strict_types=1);
/**
 * mektupvar kurulum sihirbazı.
 * Kurulum bittikten sonra bu dosyayı SUNUCUDAN SİLİN.
 *
 * Komut satırı (yerel deneme): php install.php --sqlite --admin-email=a@b.com --admin-pass=xxxxxxxx --admin-phone=05xxxxxxxxx
 */
define('ROOT', __DIR__);
date_default_timezone_set('Europe/Istanbul');
require ROOT . '/inc/schema.php';

function install_run(array $in): array
{
    $err = [];
    if (!filter_var($in['admin_email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Admin e-postası geçersiz.';
    if (strlen($in['admin_pass']) < 10) $err[] = 'Admin şifresi en az 10 karakter olmalı.';
    if (!preg_match('/^05\d{9}$/', $in['admin_phone'])) $err[] = 'Admin telefonu 05 ile başlayan 11 hane olmalı.';
    if ($err) return $err;

    $cfg = [
        'db' => [
            'driver' => $in['driver'],
            'host'   => $in['host'],
            'name'   => $in['name'],
            'user'   => $in['user'],
            'pass'   => $in['pass'],
            'sqlite' => ROOT . '/storage/mektupvar.sqlite',
        ],
        'app_url' => rtrim($in['app_url'], '/'),
        'app_key' => bin2hex(random_bytes(32)),
        'debug'   => false,
    ];
    try {
        $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        $pdo = $cfg['db']['driver'] === 'sqlite'
            ? new PDO('sqlite:' . $cfg['db']['sqlite'], null, null, $opt)
            : new PDO('mysql:host=' . $cfg['db']['host'] . ';dbname=' . $cfg['db']['name'] . ';charset=utf8mb4', $cfg['db']['user'], $cfg['db']['pass'], $opt);
        foreach (schema_sql($cfg['db']['driver']) as $sql) $pdo->exec($sql);
        $ins = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
        foreach (default_settings() as $k => $v) {
            $c = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE k = ?');
            $c->execute([$k]);
            if (!$c->fetchColumn()) $ins->execute([$k, $v]);
        }
        $now = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO users (first_name,last_name,email,phone,password_hash,nationality,birth_date,identity_status,phone_verified_at,role,status,lang,created_at)
            VALUES (?,?,?,?,?,'TR',NULL,'verified',?, 'admin','active','tr',?)")
            ->execute([$in['admin_first'] ?: 'Yönetici', $in['admin_last'] ?: '', strtolower($in['admin_email']), $in['admin_phone'], password_hash($in['admin_pass'], PASSWORD_DEFAULT), $now, $now]);
    } catch (Throwable $e) {
        return ['Veritabanı hatası: ' . $e->getMessage()];
    }
    $php = "<?php\nreturn " . var_export($cfg, true) . ";\n";
    if (file_put_contents(ROOT . '/config.php', $php) === false) return ['config.php yazılamadı. Klasör izinlerini kontrol edin.'];
    @chmod(ROOT . '/config.php', 0640);
    return [];
}

// ---- Komut satırı ----
if (PHP_SAPI === 'cli') {
    $o = getopt('', ['sqlite', 'admin-email:', 'admin-pass:', 'admin-phone:', 'url:']);
    $err = install_run([
        'driver' => isset($o['sqlite']) ? 'sqlite' : 'mysql', 'host' => 'localhost', 'name' => '', 'user' => '', 'pass' => '',
        'app_url' => $o['url'] ?? 'http://localhost:8080',
        'admin_first' => 'Yönetici', 'admin_last' => '', 'admin_email' => $o['admin-email'] ?? '',
        'admin_pass' => $o['admin-pass'] ?? '', 'admin_phone' => $o['admin-phone'] ?? '',
    ]);
    echo $err ? implode("\n", $err) . "\n" : "Kurulum tamam.\n";
    exit($err ? 1 : 0);
}

// ---- Web ----
$done = is_file(ROOT . '/config.php');
$errors = [];
if (!$done && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $g = fn($k) => trim((string) ($_POST[$k] ?? ''));
    $errors = install_run([
        'driver' => 'mysql', 'host' => $g('host') ?: 'localhost', 'name' => $g('name'), 'user' => $g('user'), 'pass' => (string) ($_POST['pass'] ?? ''),
        'app_url' => $g('app_url'), 'admin_first' => $g('admin_first'), 'admin_last' => $g('admin_last'),
        'admin_email' => $g('admin_email'), 'admin_pass' => (string) ($_POST['admin_pass'] ?? ''), 'admin_phone' => $g('admin_phone'),
    ]);
    if (!$errors) $done = true;
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$guess = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'mektupvar.com') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>mektupvar kurulum</title>
<style>
body{font:16px/1.5 system-ui,sans-serif;background:#f4f6fb;color:#14213d;margin:0;padding:24px}
main{max-width:560px;margin:auto;background:#fff;border-radius:14px;padding:28px;box-shadow:0 1px 0 #d9deea}
h1{margin:0 0 8px;font-size:28px}h2{font-size:18px;margin:24px 0 8px}
label{display:block;margin:10px 0 4px;font-weight:600}input{width:100%;font:inherit;padding:10px 12px;border:1px solid #b8c0d4;border-radius:8px}
button{margin-top:20px;font:inherit;font-weight:700;background:#1f47b8;color:#fff;border:0;border-radius:10px;padding:12px 20px;cursor:pointer}
.err{background:#fde8e8;color:#9b1c1c;padding:10px 14px;border-radius:8px;margin:8px 0}.ok{background:#e6f6ec;color:#11633a;padding:14px;border-radius:8px}
small{color:#5a6683}
</style></head><body><main>
<h1>mektupvar kurulum</h1>
<?php if ($done): ?>
  <p class="ok"><b>Kurulum tamamlandı.</b><br>Şimdi güvenlik için <b>install.php</b> dosyasını sunucudan silin.</p>
  <p><a href="./">Siteyi aç</a> · <a href="./admin">Admin paneli</a></p>
<?php else: ?>
  <?php foreach ($errors as $er): ?><div class="err"><?= htmlspecialchars($er) ?></div><?php endforeach; ?>
  <form method="post" autocomplete="off">
    <h2>MySQL veritabanı</h2>
    <small>cPanel &gt; MySQL Veritabanları bölümünden bir veritabanı ve kullanıcı oluşturup tüm yetkileri verin.</small>
    <label for="host">Sunucu</label><input id="host" name="host" value="localhost">
    <label for="name">Veritabanı adı</label><input id="name" name="name" required>
    <label for="user">Kullanıcı adı</label><input id="user" name="user" required>
    <label for="pass">Şifre</label><input id="pass" name="pass" type="password">
    <h2>Site</h2>
    <label for="app_url">Site adresi</label><input id="app_url" name="app_url" value="<?= htmlspecialchars($guess) ?>" required>
    <h2>Admin hesabı</h2>
    <label for="admin_first">Ad</label><input id="admin_first" name="admin_first" required>
    <label for="admin_last">Soyad</label><input id="admin_last" name="admin_last">
    <label for="admin_email">E-posta</label><input id="admin_email" name="admin_email" type="email" required>
    <label for="admin_phone">Cep telefonu</label><input id="admin_phone" name="admin_phone" placeholder="05xxxxxxxxx" required>
    <label for="admin_pass">Şifre (en az 10 karakter)</label><input id="admin_pass" name="admin_pass" type="password" minlength="10" required>
    <button type="submit">Kur</button>
  </form>
<?php endif; ?>
</main></body></html>
