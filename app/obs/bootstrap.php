<?php
declare(strict_types=1);

/**
 * OBS Bootstrap (robust)
 * - Env 搜索顺序：
 *   1) /app/obs/config_obs/env_obs.php
 *   2) /app/obs/config/env_obs.php
 *   3) /app/obs/env_obs.php
 *   4) /app/obs/env.php
 *   5) 环境变量兜底（OBS_DB_HOST/PORT/NAME/USER/PASS, OBS_TZ）
 * - 统一日志：/app/obs/logs/obs_api-YYYYMMDD.log
 */

if (!defined('OBS_APP_ROOT')) define('OBS_APP_ROOT', realpath(__DIR__));
define('OBS_LOG_DIR',  OBS_APP_ROOT . '/logs');

@mkdir(OBS_LOG_DIR, 0775, true);

/** ===== 日志 ===== */
function obs_log(string $message): void {
    $file = OBS_LOG_DIR . '/obs_api-' . gmdate('Ymd') . '.log';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '-';
    @file_put_contents($file, sprintf("%s\t%s\t%s\t%s\n", gmdate('c'), $ip, $ua, $message), FILE_APPEND);
}

/** ===== 配置加载 ===== */
function obs_load_cfg_from_file(?string &$hitPath = null): ?array {
    $candidates = [
        OBS_APP_ROOT . '/config_obs/env_obs.php',
        OBS_APP_ROOT . '/config/env_obs.php',
        OBS_APP_ROOT . '/env_obs.php',
        OBS_APP_ROOT . '/env.php',
    ];
    foreach ($candidates as $p) {
        if (is_file($p)) {
            $cfg = require $p;
            if (is_array($cfg)) { $hitPath = $p; return $cfg; }
            throw new RuntimeException("Env file invalid: {$p}");
        }
    }
    return null; // 交由环境变量兜底
}

function obs_cfg(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;

    $hit = null;
    $fileCfg = obs_load_cfg_from_file($hit);
    if (is_array($fileCfg)) {
        $cfg = $fileCfg;
        return $cfg;
    }

    // 环境变量兜底
    $host = getenv('OBS_DB_HOST') ?: 'localhost';
    $port = (int)(getenv('OBS_DB_PORT') ?: '3306');
    $name = getenv('OBS_DB_NAME') ?: '';
    $user = getenv('OBS_DB_USER') ?: '';
    $pass = getenv('OBS_DB_PASS') ?: '';
    $tz   = getenv('OBS_TZ')      ?: 'Europe/Madrid';

    if ($name === '' || $user === '') {
        // 仍然没有有效配置——给出明确错误
        throw new RuntimeException('OBS env missing: config_obs/env_obs.php not found and OBS_DB_* not set');
    }

    $cfg = [
        'timezone_local' => $tz,
        'db' => [
            'host' => $host, 'port' => $port, 'name' => $name,
            'user' => $user, 'pass' => $pass, 'charset' => 'utf8mb4',
        ],
    ];
    return $cfg;
}

/** ===== PDO ===== */
function obs_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $c = obs_cfg();
    $db = $c['db'] ?? [];
    $host = $db['host'] ?? 'localhost';
    $port = (int)($db['port'] ?? 3306);
    $name = $db['name'] ?? '';
    $user = $db['user'] ?? '';
    $pass = $db['pass'] ?? '';
    $charset = $db['charset'] ?? 'utf8mb4';

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);
    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (\Throwable $e) {
        obs_log('pdo_connect_fail: ' . $e->getMessage());
        throw $e;
    }
    return $pdo;
}

/** ===== JSON helpers ===== */
function obs_json_headers(int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
}
function obs_ok(array $data = []): void {
    obs_json_headers(200);
    echo json_encode(['result'=>'ok','data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}
function obs_fail(string $code, string $message, int $status = 400): void {
    obs_json_headers($status);
    echo json_encode(['result'=>'fail','code'=>$code,'message'=>$message], JSON_UNESCAPED_UNICODE);
    exit;
}

/** ===== 时区/时间 ===== */
function obs_tz_local(): DateTimeZone {
    $tz = obs_cfg()['timezone_local'] ?? 'Europe/Madrid';
    return new DateTimeZone($tz);
}
function obs_local_date_ymd(): string {
    $dt = new DateTimeImmutable('now', obs_tz_local());
    return $dt->format('Y-m-d');
}
function obs_local_day_to_utc_range(string $ymd): array {
    $tz = obs_tz_local();
    $s = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $ymd.' 00:00:00', $tz) ?: new DateTimeImmutable('today', $tz);
    $e = $s->modify('+1 day');
    return [
        $s->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        $e->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
    ];
}
