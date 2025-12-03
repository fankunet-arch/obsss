<?php
declare(strict_types=1);

function _obs_bootstrap_safe(): void {
    try {
        define('OBS_APP_ROOT', realpath(__DIR__ . '/../../../app/obs'));
        require OBS_APP_ROOT . '/bootstrap.php';
    } catch (Throwable $e) {
        header('Content-Type: text/plain; charset=utf-8', true, 500);
        echo "bootstrap_error: " . $e->getMessage();
        exit;
    }
}
_obs_bootstrap_safe();

$store_code = isset($_GET['store_code']) ? trim((string)$_GET['store_code']) : '';
$date = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
if ($store_code === '' || $date === '') { header('Content-Type:text/plain;charset=utf-8'); echo "missing params"; exit; }

try {
    $pdo = obs_db();
    $stmt = $pdo->prepare('SELECT id FROM obs_stores WHERE store_code=? LIMIT 1');
    $stmt->execute([$store_code]);
    $store = $stmt->fetch();
    if (!$store) { header('Content-Type:text/plain;charset=utf-8'); echo "store not found"; exit; }
    $store_id = (int)$store['id'];

    [$startUtc, $endUtc] = obs_local_day_to_utc_range($date);

    $sql = "SELECT recorded_at_utc, gender_age_key, action_key, note
              FROM obs_people_logs
             WHERE store_id = ?
               AND recorded_at_utc >= ?
               AND recorded_at_utc < ?
               AND is_deleted_flag = 0
          ORDER BY recorded_at_utc ASC";
    $q = $pdo->prepare($sql);
    $q->execute([$store_id, $startUtc, $endUtc]);

    $filename = sprintf('%s_%s.csv', str_replace('-', '', $date), $store_code);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['recorded_at_local','store_code','gender_age_key','action_key','note']);
    $tz = obs_tz_local();
    while ($row = $q->fetch()) {
        $dt = new DateTimeImmutable($row['recorded_at_utc'], new DateTimeZone('UTC'));
        $local = $dt->setTimezone($tz)->format('Y-m-d H:i:s');
        fputcsv($out, [$local, $store_code, $row['gender_age_key'], $row['action_key'], $row['note'] ?? '']);
    }
    fclose($out);
} catch (Throwable $e) {
    obs_log('error export: '.$e->getMessage());
    header('Content-Type:text/plain;charset=utf-8', true, 500);
    echo "server error";
}
