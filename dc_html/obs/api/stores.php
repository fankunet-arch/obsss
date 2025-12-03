<?php
declare(strict_types=1);

function _obs_bootstrap_safe(): void {
    try {
        define('OBS_APP_ROOT', realpath(__DIR__ . '/../../../app/obs'));
        require OBS_APP_ROOT . '/bootstrap.php';
    } catch (Throwable $e) {
        header('Content-Type: application/json; charset=utf-8', true, 500);
        echo json_encode([
            'result'  => 'fail',
            'code'    => 'bootstrap_error',
            'message' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
_obs_bootstrap_safe();

try {
    $pdo  = obs_db();
    $rows = $pdo->query("SELECT store_code, display_title FROM obs_stores WHERE is_deleted_flag=0 ORDER BY id ASC")->fetchAll();
    obs_ok($rows);
} catch (Throwable $e) {
    obs_log('error stores: '.$e->getMessage());
    obs_fail('server_error', 'internal error', 500);
}
