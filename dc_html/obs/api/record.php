<?php
declare(strict_types=1);

/**
 * OBS · 记录一次进入/离开
 * 输入(JSON或表单)：
 *   - store_code
 *   - gender_age_key ∈ {young_female,middle_female,senior_female,young_male,middle_male,senior_male}
 *   - action_key     ∈ {enter,leave}
 *   - note (可选)
 * 输出：
 *   { result:"ok", data:{ id, recorded_at_local } }
 */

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

$raw = file_get_contents('php://input') ?: '';
$ct  = $_SERVER['CONTENT_TYPE'] ?? '';
if ($raw !== '' && stripos($ct, 'application/json') !== false) {
    $in = json_decode($raw, true) ?: [];
} else {
    $in = $_POST ?: $_GET;
}

$store_code    = trim((string)($in['store_code'] ?? ''));
$gender_age_key= trim((string)($in['gender_age_key'] ?? ''));
$action_key    = trim((string)($in['action_key'] ?? ''));
$note          = trim((string)($in['note'] ?? ''));

$validKeys    = ['young_female','middle_female','senior_female','young_male','middle_male','senior_male'];
$validActions = ['enter','leave'];

if ($store_code === '')                         obs_fail('invalid_param', 'store_code required');
if (!in_array($gender_age_key, $validKeys, true))  obs_fail('invalid_param', 'gender_age_key');
if (!in_array($action_key,   $validActions, true)) obs_fail('invalid_param', 'action_key');

try {
    $pdo = obs_db();

    // 找 store_id
    $st = $pdo->prepare('SELECT id FROM obs_stores WHERE store_code=? LIMIT 1');
    $st->execute([$store_code]);
    $store = $st->fetch();
    if (!$store) obs_fail('not_found', 'store not found', 404);
    $store_id = (int)$store['id'];

    // 现时刻（UTC + 本地）
    $nowDt    = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $nowUtc   = $nowDt->format('Y-m-d H:i:s');
    $nowEpoch = $nowDt->getTimestamp();
    $localTz  = obs_tz_local();
    $localStr = (new DateTimeImmutable('now', $localTz))->format('Y-m-d H:i:s');

    // 检测表结构，尽量少列插入，保证兼容
    $colsRes = $pdo->query("SHOW COLUMNS FROM obs_people_logs");
    $cols = [];
    while ($r = $colsRes->fetch(PDO::FETCH_ASSOC)) $cols[strtolower($r['Field'])] = true;

    // 组装 INSERT
    $fields = ['store_id','recorded_at_utc','gender_age_key','action_key'];
    $values = [$store_id, $nowUtc, $gender_age_key, $action_key];

    // recorded_epoch 字段（必填）
    if (isset($cols['recorded_epoch'])) {
        $fields[] = 'recorded_epoch'; $values[] = $nowEpoch;
    }
    if (isset($cols['note'])) {
        $fields[] = 'note'; $values[] = ($note !== '' ? $note : null);
    }
    if (isset($cols['created_at'])) {
        $fields[] = 'created_at'; $values[] = $nowUtc;
    }
    if (isset($cols['updated_at'])) {
        $fields[] = 'updated_at'; $values[] = $nowUtc;
    }
    if (isset($cols['is_deleted_flag'])) {
        $fields[] = 'is_deleted_flag'; $values[] = 0;
    }

    $place = implode(',', array_fill(0, count($fields), '?'));
    $sql   = 'INSERT INTO obs_people_logs (' . implode(',', $fields) . ') VALUES (' . $place . ')';
    $ins   = $pdo->prepare($sql);
    $ins->execute($values);

    obs_log('record ' . json_encode(['store'=>$store_code,'k'=>$gender_age_key,'a'=>$action_key], JSON_UNESCAPED_UNICODE));
    obs_ok(['id' => (int)$pdo->lastInsertId(), 'recorded_at_local' => $localStr]);
} catch (Throwable $e) {
    obs_log('error record: ' . $e->getMessage());
    obs_fail('server_error','internal error',500);
}
