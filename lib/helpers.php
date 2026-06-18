<?php
/**
 * Stateless helper functions shared across endpoints.
 */

/** Cryptographically-random hex token. */
function random_token($bytes = 24)
{
    return bin2hex(random_bytes($bytes));
}

/** URL-safe slug from a display name, with a random suffix to guarantee uniqueness. */
function make_slug($name)
{
    $base = strtolower(trim($name));
    $base = preg_replace('/[^a-z0-9]+/', '-', $base);
    $base = trim($base, '-');
    if ($base === '') {
        $base = 'device';
    }
    return $base . '-' . substr(random_token(3), 0, 6);
}

/** HTML-escape for output. */
function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Best-effort client IP. */
function client_ip()
{
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
}

function client_ua()
{
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    return substr($ua, 0, 255);
}

/**
 * Compute device status from its latest ping time.
 * Returns 'online', 'offline', or 'never'.
 */
function device_status($lastSeen, $intervalSeconds, $graceSeconds, $now = null)
{
    if ($lastSeen === null) {
        return 'never';
    }
    if ($now === null) {
        $now = time();
    }
    $deadline = $intervalSeconds + $graceSeconds;
    return ($now - $lastSeen) > $deadline ? 'offline' : 'online';
}

/** Humanize a "seconds ago" span. */
function ago($ts, $now = null)
{
    if ($ts === null) {
        return 'never';
    }
    if ($now === null) {
        $now = time();
    }
    $d = $now - $ts;
    if ($d < 60) {
        return $d . 's ago';
    }
    if ($d < 3600) {
        return floor($d / 60) . 'm ago';
    }
    if ($d < 86400) {
        return floor($d / 3600) . 'h ago';
    }
    return floor($d / 86400) . 'd ago';
}

/** Send a JSON response and stop. */
function json_out($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
