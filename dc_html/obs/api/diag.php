<?php
declare(strict_types=1);

function _obs_bootstrap_safe(): void {
    try {
        define('OBS_APP_ROOT', realpath(__DIR__ . '/../../../app/obs'));
        require OBS_APP_ROOT . '/bootstrap.php';
    } catch (Throwable $e) {
        header('Content-Type: application/json; charset=utf-8', true, 500);
        echo json_encode(['result'=>'fail','code'=>'bootstrap_error','message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
_obs_bootstrap_safe();

try {
    $cfg = obs_cfg();
    $pdo = obs_db();
    $pdo->query('SELECT 1');
    $dbn = $cfg['db']['name'] ?? '';
    obs_ok([
        'db' => ['connected' => true, 'name' => $dbn],
        'tz_local' => $cfg['timezone_local'] ?? 'Europe/Madrid',
        'log_dir' => realpath(OBS_LOG_DIR),
        'now_local' => (new DateTimeImmutable('now', obs_tz_local()))->format('Y-m-d H:i:s'),
    ]);
} catch (Throwable $e) {
    obs_log('error diag: ' . $e->getMessage());
    obs_fail('server_error','internal error',500);
}
