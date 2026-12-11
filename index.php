<?php
declare(strict_types=1);

// PHP'nin yerleşik sunucusunda (php -S) statik dosyaları doğrudan ver
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (preg_match('~^/(storage|inc|lang|views|admin/views)(/|$)|^/config~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) { http_response_code(404); return true; }
    if (is_file($f) && !str_ends_with($f, '.php')) return false;
    if (preg_match('~^/admin(/|$)~', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
        require __DIR__ . '/admin/index.php';
        return true;
    }
}

require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/routes.php';

$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
if (base_path() !== '' && str_starts_with('/' . $path, base_path())) {
    $path = trim(substr('/' . $path, strlen(base_path())), '/');
}
if ($path === 'index.php') $path = '';

$routes = [
    ''                     => 'r_home',
    'kayit'                => 'r_register',
    'dogrula'              => 'r_verify',
    'kimlik-durumu'        => 'r_idstatus',
    'giris'                => 'r_login',
    'cikis'                => 'r_logout',
    'sifremi-unuttum'      => 'r_forgot',
    'mektup-yaz'           => 'r_write',
    'odeme'                => 'r_pay',
    'odeme-test'           => 'r_pay_test',
    'odeme-sonuc'          => 'r_pay_result',
    'odeme/paytr-bildirim' => fn() => PaytrProvider::callback(),
    'odeme/iyzico-donus'   => fn() => IyzicoProvider::callback(),
    'hesabim'              => 'r_account',
    'mektup'               => 'r_letter',
    'mektup-sil'           => 'r_letter_delete',
    'foto'                 => 'r_photo',
];

try {
    if (isset($routes[$path])) {
        ($routes[$path])();
    } elseif (preg_match('~^sayfa/([a-z-]+)$~', $path, $m)) {
        r_legal($m[1]);
    } else {
        http_response_code(404);
        page('404', [], '404');
    }
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    if (!empty($GLOBALS['CFG']['debug'])) throw $e;
    echo '<!doctype html><meta charset="utf-8"><p style="font:18px sans-serif;padding:40px">Bir hata oluştu. Lütfen biraz sonra tekrar deneyin.</p>';
}
