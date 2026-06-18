<?php
/**
 * Common bootstrap: load config, connect DB, expose $db / $auth / $config.
 * Every endpoint except install.php requires this.
 */

error_reporting(E_ALL);
ini_set('display_errors', '0'); // don't leak internals to clients

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';

define('CONFIG_FILE', dirname(__DIR__) . '/config/config.php');

function is_installed()
{
    return is_file(CONFIG_FILE);
}

/**
 * Boot the app. If not installed, redirect to the installer (for web pages)
 * or return a JSON error (for API/ping endpoints).
 */
function boot($mode = 'web')
{
    if (!is_installed()) {
        if ($mode === 'json') {
            json_out(array('ok' => false, 'error' => 'not_installed'), 503);
        }
        header('Location: install.php');
        exit;
    }

    $config = require CONFIG_FILE;
    $db = Database::connect($config['db']);
    $auth = new Auth($db);

    if ($mode === 'web') {
        Auth::startSession();
    }

    return array($config, $db, $auth);
}

/** Whether the public must log in to view status. */
function password_access_on($db)
{
    return $db->getSetting('password_access', '0') === '1';
}
