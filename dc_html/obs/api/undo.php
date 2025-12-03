<?php
declare(strict_types=1);

/**
 * OBS · 撤销上一条记录（当日、本门店、未删除）
 * 入参(JSON/表单)：
 *   - store_code (必须)
 *   - gender_age_key (可选：限制到某一类)
 *   - action_key     (可选：enter/leave；如提供则进一步限制)
 * 出参：
 *   { result:"ok", data:{ undone_id, gender_age_key, action_key, recorded_at_utc } }
 *   或 { result:"fail", code:"nothing_to_undo" }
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

$store_code     = trim((string)($in['store_code'] ?? ''));
$gender_age_key = isset($in['gender_age_key']) ? trim((string)$in['gender_age_key']) : '';
$action_key     = isset($in['action_key'])     ? trim((string)$in['action_key'])     : '';

if ($store_code === '') obs_fail('invalid_param', 'store_code required');

try {
    $pdo = obs_db();

    // 找 store_id
    $st = $pdo->prepare('SELECT id FROM obs_stores WHERE store_code=? LIMIT 1');
    $st->execute([$store_code]);
    $store = $st->fetch();
    if (!$store) obs_fail('not_found', 'store not found', 404);
    $store_id = (int)$store['id'];

    // 当地“今天”的 UTC 窗口
    [$startUtc, $endUtc] = obs_local_day_to_utc_range(obs_local_date_ymd());

    // 组查询（按最新优先）
    $sql = "SELECT id, recorded_at_utc, gender_age_key, action_key
              FROM obs_people_logs
             WHERE store_id = :sid
               AND is_deleted_flag = 0
               AND recorded_at_utc >= :s
               AND recorded_at_utc <  :e";
    $arg = [':sid'=>$store_id, ':s'=>$startUtc, ':e'=>$endUtc];

    if ($gender_age_key !== '') { $sql .= " AND gender_age_key = :g"; $arg[':g'] = $gender_age_key; }
    if ($action_key     !== '') { $sql .= " AND action_key     = :a"; $arg[':a'] = $action_key; }

    $sql .= " ORDER BY recorded_at_utc DESC, id DESC LIMIT 1";

    $q = $pdo->prepare($sql);
    $q->execute($arg);
    $row = $q->fetch();
    if (!$row) obs_fail('nothing_to_undo', 'no record to undo', 404);

    $id  = (int)$row['id'];
    $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');

    $upd = $pdo->prepare("UPDATE obs_people_logs SET is_deleted_flag=1, updated_at=:u WHERE id=:id");
    $upd->execute([':u'=>$now, ':id'=>$id]);

    obs_log('undo ' . json_encode(['store'=>$store_code,'id'=>$id], JSON_UNESCAPED_UNICODE));
    obs_ok([
        'undone_id'       => $id,
        'gender_age_key'  => $row['gender_age_key'],
        'action_key'      => $row['action_key'],
        'recorded_at_utc' => $row['recorded_at_utc'],
    ]);
} catch (Throwable $e) {
    obs_log('error undo: ' . $e->getMessage());
    obs_fail('server_error', 'internal error', 500);
}
