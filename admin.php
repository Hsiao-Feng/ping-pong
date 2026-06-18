<?php
/**
 * Backend. Admins manage devices, viewer accounts, and review login logs.
 * Any logged-in user can view/reset their own API key.
 */

require_once __DIR__ . '/lib/bootstrap.php';
list($config, $db, $auth) = boot('web');

if (!$auth->check()) {
    header('Location: login.php');
    exit;
}

$me = $auth->user();
$isAdmin = $auth->isAdmin();
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->checkCsrf(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $error = 'Invalid session token, please try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        // --- self-service: regenerate own API key (any logged-in user) ---
        if ($action === 'regen_key') {
            $db->run('UPDATE users SET api_key = ? WHERE id = ?', array(random_token(24), $me['id']));
            $notice = 'API key regenerated.';

        // --- admin-only actions below ---
        } elseif ($isAdmin && $action === 'add_device') {
            $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
            $interval = max(60, (int) (isset($_POST['interval_min']) ? $_POST['interval_min'] : 60) * 60);
            $grace = max(0, (int) (isset($_POST['grace_min']) ? $_POST['grace_min'] : 15) * 60);
            $maxPings = max(0, (int) (isset($_POST['max_pings']) ? $_POST['max_pings'] : 0));
            $note = trim(isset($_POST['note']) ? $_POST['note'] : '');
            if ($name === '') {
                $error = 'Device name is required.';
            } else {
                $db->run(
                    'INSERT INTO devices (name, slug, ping_token, interval_seconds, grace_seconds, max_pings, note, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    array($name, make_slug($name), random_token(20), $interval, $grace, $maxPings, $note, time())
                );
                $notice = 'Device added.';
            }

        } elseif ($isAdmin && $action === 'regen_device_token') {
            $db->run('UPDATE devices SET ping_token = ? WHERE id = ?',
                array(random_token(20), (int) $_POST['device_id']));
            $notice = 'Ping token regenerated.';

        } elseif ($isAdmin && $action === 'delete_device') {
            $did = (int) $_POST['device_id'];
            $db->run('DELETE FROM pings WHERE device_id = ?', array($did));
            $db->run('DELETE FROM devices WHERE id = ?', array($did));
            $notice = 'Device deleted.';

        } elseif ($isAdmin && $action === 'add_user') {
            $u = trim(isset($_POST['username']) ? $_POST['username'] : '');
            $p = isset($_POST['password']) ? $_POST['password'] : '';
            if (!preg_match('/^[A-Za-z0-9_.-]{3,64}$/', $u)) {
                $error = 'Username must be 3-64 chars (letters, digits, _ . -).';
            } elseif (strlen($p) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif ($db->fetch('SELECT id FROM users WHERE username = ?', array($u))) {
                $error = 'That username already exists.';
            } else {
                $db->run(
                    'INSERT INTO users (username, password_hash, role, api_key, created_at) VALUES (?, ?, ?, ?, ?)',
                    array($u, password_hash($p, PASSWORD_DEFAULT), 'viewer', random_token(24), time())
                );
                $notice = 'Viewer account created.';
            }

        } elseif ($isAdmin && $action === 'delete_user') {
            $uid = (int) $_POST['user_id'];
            if ($uid === (int) $me['id']) {
                $error = "You can't delete your own account.";
            } else {
                $db->run("DELETE FROM users WHERE id = ? AND role <> 'admin'", array($uid));
                $notice = 'User deleted.';
            }

        } elseif ($isAdmin && $action === 'set_password_access') {
            $db->setSetting('password_access', isset($_POST['enabled']) ? '1' : '0');
            $notice = 'Access setting updated.';
        }
    }
    // Refresh "me" in case the key changed.
    $me = $auth->user();
}

// --- data for the view ---
$siteTitle = $db->getSetting('site_title', 'Ping Pong');
$pwAccess = password_access_on($db);
$csrf = $auth->csrfToken();
$devices = $db->fetchAll('SELECT * FROM devices ORDER BY name');
$users = $isAdmin ? $db->fetchAll('SELECT id, username, role, created_at FROM users ORDER BY role, username') : array();
$logs = $isAdmin ? $db->fetchAll('SELECT * FROM login_logs ORDER BY logged_at DESC LIMIT 100') : array();

// Build the ping URL base for copy-paste convenience.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$base = $scheme . '://' . $host . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

require __DIR__ . '/lib/admin_view.php';
