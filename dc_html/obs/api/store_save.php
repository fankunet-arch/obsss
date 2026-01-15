<?php
declare(strict_types=1);

/**
 * OBS · 门店保存（新增/更新）
 * - 切换为 /app/obs 引导
 */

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

// 读取输入（JSON 或表单）
function obs_read_input(): array {
  $raw = file_get_contents('php://input') ?: '';
  $ct = $_SERVER['CONTENT_TYPE'] ?? '';
  if ($raw !== '' && stripos($ct, 'application/json') !== false) {
    $d = json_decode($raw, true);
    if (is_array($d)) return $d;
  }
  return $_REQUEST ?? [];
}
$input = obs_read_input();
$store_code    = trim((string)($input['store_code'] ?? ''));
$display_title = trim((string)($input['display_title'] ?? ''));

if ($store_code === '' || $display_title === '') obs_fail('invalid_param','store_code/display_title required');
if (!preg_match('/^[a-z0-9_]{2,32}$/i', $store_code)) obs_fail('invalid_param','store_code must be [a-z0-9_] 2-32');

try {
  $pdo = obs_db();
  $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');

  // insert or update
  $ins = $pdo->prepare('INSERT INTO obs_stores (store_code, display_title, created_at, updated_at, is_deleted_flag) VALUES (?, ?, ?, ?, 0)');
  try {
    $ins->execute([$store_code, $display_title, $now, $now]);
  } catch (PDOException $e) {
    if ($e->getCode() === '23000') {
      $upd = $pdo->prepare('UPDATE obs_stores SET display_title=?, updated_at=? WHERE store_code=?');
      $upd->execute([$display_title, $now, $store_code]);
    } else {
      throw $e;
    }
  }
  obs_ok(['store_code'=>$store_code]);
} catch (Throwable $e) {
  obs_fail('server_error', 'internal error: ' . $e->getMessage());
}
