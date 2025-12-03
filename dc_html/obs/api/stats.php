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

$store_code = isset($_GET['store_code']) ? trim((string)$_GET['store_code']) : '';
$date = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
if ($store_code === '') obs_fail('invalid_param','store_code required');
if ($date === '') $date = obs_local_date_ymd();

try {
    $pdo = obs_db();

    $stmt = $pdo->prepare('SELECT id, store_code FROM obs_stores WHERE store_code=? AND is_deleted_flag=0 LIMIT 1');
    $stmt->execute([$store_code]);
    $store = $stmt->fetch();
    if (!$store) obs_fail('not_found','store not found',404);
    $store_id = (int)$store['id'];

    [$startUtc, $endUtc] = obs_local_day_to_utc_range($date);

    $sql = "SELECT gender_age_key, action_key, COUNT(*) AS cnt
              FROM obs_people_logs
             WHERE store_id = ?
               AND recorded_at_utc >= ?
               AND recorded_at_utc < ?
               AND is_deleted_flag = 0
          GROUP BY gender_age_key, action_key";
    $q = $pdo->prepare($sql);
    $q->execute([$store_id, $startUtc, $endUtc]);
    $rows = $q->fetchAll();

    $keys = ['young_female','middle_female','senior_female','young_male','middle_male','senior_male'];
    $map = [];
    foreach ($keys as $k) $map[$k] = ['enter'=>0,'leave'=>0,'stay_estimate'=>0];
    foreach ($rows as $r) {
        $k = (string)$r['gender_age_key'];
        $a = (string)$r['action_key'];
        $c = (int)$r['cnt'];
        if (isset($map[$k]) && ($a === 'enter' || $a === 'leave')) $map[$k][$a] = $c;
    }
    foreach ($keys as $k) $map[$k]['stay_estimate'] = max(0, (int)$map[$k]['enter'] - (int)$map[$k]['leave']);

    obs_ok(['date'=>$date,'summary'=>$map]);
} catch (Throwable $e) {
    obs_log('error stats: '.$e->getMessage());
    obs_fail('server_error','internal error',500);
}
