<?php
// SPDX-License-Identifier: PolyForm-Shield-1.0.0



















































declare(strict_types=1);











if (!defined('CM_ROOT')) { http_response_code(404); exit; }


function cm_recovery_configured(): bool
{
    return strlen(trim((string) cm_config('update_key', ''))) >= 32;
}


const CM_RECOVERY_COOKIE  = 'cwh_recovery';
const CM_RECOVERY_SECONDS = 1800;


function cm_recovery_token(int $expires): string
{
    $key = trim((string) cm_config('update_key', ''));
    return $expires . '.' . hash_hmac('sha256', 'cwh-recovery|' . $expires, $key);
}


function cm_recovery_cookie_valid(): bool
{
    $c = (string) ($_COOKIE[CM_RECOVERY_COOKIE] ?? '');
    if (!preg_match('/^(\d{1,12})\.[0-9a-f]{64}$/', $c, $m)) return false;
    $exp = (int) $m[1];
    if ($exp < time() || $exp > time() + CM_RECOVERY_SECONDS) return false;
    return hash_equals(cm_recovery_token($exp), $c);
}


function cm_recovery_cookie_set(int $seconds): void
{
    $exp = time() + $seconds;
    setcookie(CM_RECOVERY_COOKIE, $seconds > 0 ? cm_recovery_token($exp) : '', [
        'expires'  => $seconds > 0 ? $exp : 1,

        'path'     => (string) (parse_url(cm_url('admin/'), PHP_URL_PATH) ?: '/admin/'),
        'secure'   => cm_is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}








function cm_recovery_active(): bool
{
    static $known = null;
    if ($known !== null) return $known;

    if (!cm_recovery_configured()) return $known = false;



    $u = cm_current_user();
    if ($u && cm_is_admin($u)) return $known = false;

    return $known = cm_recovery_cookie_valid();
}










function cm_recovery_gate(): never
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        cm_require_csrf();
        $given    = trim((string) ($_POST['cm_key'] ?? ''));
        $expected = trim((string) cm_config('update_key', ''));
        if (cm_recovery_configured() && $given !== '' && hash_equals($expected, $given)) {
            cm_recovery_cookie_set(CM_RECOVERY_SECONDS);
            $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
            header('Location: ' . ($path !== '' ? $path : cm_url('admin/update.php')), true, 303);
            exit;
        }
        usleep(random_int(200000, 400000));
    }
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=utf-8');
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Recovery key</title>
<link rel="stylesheet" href="<?= e(cm_url('css/site.css')) ?>"></head>
<body><main class="shell-content narrow-card">
<div class="card">
  <h1>Recovery key</h1>
  <p class="hint">Paste the <span class="mono">update_key</span> from config.php. It opens the
  update, backup and restore screens for 30 minutes, with no sign-in.</p>
  <form method="post">
    <?= cm_csrf_field() ?>
    <label for="cm_key">Key</label>
    <input type="password" id="cm_key" name="cm_key" autocomplete="off" required autofocus>
    <p><button type="submit" class="btn">Open</button></p>
  </form>
</div>
</main></body></html>
<?php
    exit;
}





function cm_recovery_field(): string
{
    return '';
}


function cm_recovery_url(string $path): string
{
    return cm_url($path);
}










function cm_require_admin_or_recovery(): array
{
    $u = cm_current_user();
    if ($u && cm_is_admin($u)) return $u;


    if (isset($_GET['recover'])) cm_recovery_gate();

    if (cm_recovery_active()) {


        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        cm_audit('recovery.used', '', null,
                 'update_key used from ' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . ' for ' . $path);
        return ['id' => 0, 'email' => 'recovery-key', 'recovery' => true];
    }




    if (cm_tfa_waiting()) cm_redirect('account/two-factor.php');



    cm_admin_404();
}


function cm_in_recovery(array $actor): bool
{
    return !empty($actor['recovery']);
}





function cm_redirect_recovery(string $path): never
{
    cm_redirect($path);
}
