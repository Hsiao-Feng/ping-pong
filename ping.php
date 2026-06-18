<?php
/**
 * Heartbeat receiver. The phone POSTs here on a schedule.
 *
 *   POST token=<device ping_token>
 *   optional fields: battery, lat, lng, message, ... (anything extra is stored as payload)
 *
 * Returns JSON. 401 if the token doesn't match a device.
 */

require_once __DIR__ . '/lib/bootstrap.php';
list($config, $db, $auth) = boot('json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(array('ok' => false, 'error' => 'method_not_allowed'), 405);
}

// Token may arrive as a form field, a query param, or a Bearer header.
$token = '';
if (isset($_POST['token'])) {
    $token = $_POST['token'];
} elseif (isset($_GET['token'])) {
    $token = $_GET['token'];
} elseif (isset($_SERVER['HTTP_AUTHORIZATION'])
    && stripos($_SERVER['HTTP_AUTHORIZATION'], 'Bearer ') === 0) {
    $token = trim(substr($_SERVER['HTTP_AUTHORIZATION'], 7));
}

if ($token === '') {
    json_out(array('ok' => false, 'error' => 'missing_token'), 401);
}

$device = $db->fetch('SELECT id, name, max_pings FROM devices WHERE ping_token = ?', array($token));
if (!$device) {
    json_out(array('ok' => false, 'error' => 'invalid_token'), 401);
}

// Collect any extra fields as the payload, minus the token itself.
$extra = $_POST;
unset($extra['token']);
$payload = $extra ? json_encode($extra, JSON_UNESCAPED_UNICODE) : '';
if (strlen($payload) > 8192) {
    $payload = substr($payload, 0, 8192);
}

$now = time();
$db->run(
    'INSERT INTO pings (device_id, received_at, ip, user_agent, payload) VALUES (?, ?, ?, ?, ?)',
    array($device['id'], $now, client_ip(), client_ua(), $payload)
);

// Retention: keep only the newest N heartbeats per device when configured.
$maxPings = (int) $device['max_pings'];
if ($maxPings > 0) {
    $cutoff = $db->fetchColumn(
        'SELECT received_at FROM pings WHERE device_id = ? ORDER BY received_at DESC LIMIT 1 OFFSET ?',
        array($device['id'], $maxPings)
    );
    if ($cutoff !== false && $cutoff !== null) {
        $db->run('DELETE FROM pings WHERE device_id = ? AND received_at <= ?',
            array($device['id'], $cutoff));
    }
}

json_out(array(
    'ok' => true,
    'device' => $device['name'],
    'received_at' => $now,
));
