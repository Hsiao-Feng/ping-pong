<?php
/**
 * JSON API: latest status for all devices.
 *
 *   GET api.php
 *
 * When password access is on, an API key is required, sent as:
 *   header  X-API-Key: <key>
 *   or      ?key=<key>
 *
 * The key belongs to a user account (admins and viewers each have one).
 */

require_once __DIR__ . '/lib/bootstrap.php';
list($config, $db, $auth) = boot('json');

if (password_access_on($db)) {
    $key = '';
    if (isset($_SERVER['HTTP_X_API_KEY'])) {
        $key = $_SERVER['HTTP_X_API_KEY'];
    } elseif (isset($_GET['key'])) {
        $key = $_GET['key'];
    }
    if ($key === '') {
        json_out(array('ok' => false, 'error' => 'missing_api_key'), 401);
    }
    $user = $db->fetch('SELECT id FROM users WHERE api_key = ?', array($key));
    if (!$user) {
        json_out(array('ok' => false, 'error' => 'invalid_api_key'), 401);
    }
}

$now = time();
$devices = $db->fetchAll('SELECT * FROM devices ORDER BY name');
$out = array();
foreach ($devices as $d) {
    $lastSeen = $db->fetchColumn(
        'SELECT received_at FROM pings WHERE device_id = ? ORDER BY received_at DESC LIMIT 1',
        array($d['id'])
    );
    $lastSeen = ($lastSeen === false || $lastSeen === null) ? null : (int) $lastSeen;
    $out[] = array(
        'name'        => $d['name'],
        'slug'        => $d['slug'],
        'status'      => device_status($lastSeen, (int) $d['interval_seconds'], (int) $d['grace_seconds'], $now),
        'last_seen'   => $lastSeen,
        'last_seen_iso' => $lastSeen ? date('c', $lastSeen) : null,
        'interval_seconds' => (int) $d['interval_seconds'],
        'grace_seconds'    => (int) $d['grace_seconds'],
    );
}

json_out(array('ok' => true, 'now' => $now, 'devices' => $out));
