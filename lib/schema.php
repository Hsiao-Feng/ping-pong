<?php
/**
 * Table creation SQL for both SQLite and MySQL.
 * Kept dialect-aware because of AUTOINCREMENT vs AUTO_INCREMENT and
 * the lack of native JSON/timestamp niceties in old MySQL on PHP 7.2 setups.
 */

function schema_statements($driver)
{
    if ($driver === 'sqlite') {
        return array(
            "CREATE TABLE IF NOT EXISTS settings (
                skey   TEXT PRIMARY KEY,
                svalue TEXT
            )",
            "CREATE TABLE IF NOT EXISTS devices (
                id              INTEGER PRIMARY KEY AUTOINCREMENT,
                name            TEXT NOT NULL,
                slug            TEXT NOT NULL UNIQUE,
                ping_token      TEXT NOT NULL UNIQUE,
                interval_seconds INTEGER NOT NULL DEFAULT 3600,
                grace_seconds   INTEGER NOT NULL DEFAULT 900,
                max_pings       INTEGER NOT NULL DEFAULT 0,
                note            TEXT DEFAULT '',
                created_at      INTEGER NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS pings (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                device_id   INTEGER NOT NULL,
                received_at INTEGER NOT NULL,
                ip          TEXT DEFAULT '',
                user_agent  TEXT DEFAULT '',
                payload     TEXT DEFAULT ''
            )",
            "CREATE INDEX IF NOT EXISTS idx_pings_device_time ON pings (device_id, received_at)",
            "CREATE TABLE IF NOT EXISTS users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                username      TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                role          TEXT NOT NULL DEFAULT 'viewer',
                api_key       TEXT NOT NULL UNIQUE,
                created_at    INTEGER NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS login_logs (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id    INTEGER,
                username   TEXT DEFAULT '',
                ip         TEXT DEFAULT '',
                user_agent TEXT DEFAULT '',
                logged_at  INTEGER NOT NULL
            )",
        );
    }

    // MySQL
    return array(
        "CREATE TABLE IF NOT EXISTS settings (
            skey   VARCHAR(64) PRIMARY KEY,
            svalue TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS devices (
            id               INT AUTO_INCREMENT PRIMARY KEY,
            name             VARCHAR(128) NOT NULL,
            slug             VARCHAR(64) NOT NULL UNIQUE,
            ping_token       VARCHAR(64) NOT NULL UNIQUE,
            interval_seconds INT NOT NULL DEFAULT 3600,
            grace_seconds    INT NOT NULL DEFAULT 900,
            max_pings        INT NOT NULL DEFAULT 0,
            note             VARCHAR(255) DEFAULT '',
            created_at       INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS pings (
            id          BIGINT AUTO_INCREMENT PRIMARY KEY,
            device_id   INT NOT NULL,
            received_at INT NOT NULL,
            ip          VARCHAR(64) DEFAULT '',
            user_agent  VARCHAR(255) DEFAULT '',
            payload     TEXT,
            INDEX idx_pings_device_time (device_id, received_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS users (
            id            INT AUTO_INCREMENT PRIMARY KEY,
            username      VARCHAR(64) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role          VARCHAR(16) NOT NULL DEFAULT 'viewer',
            api_key       VARCHAR(64) NOT NULL UNIQUE,
            created_at    INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS login_logs (
            id         BIGINT AUTO_INCREMENT PRIMARY KEY,
            user_id    INT,
            username   VARCHAR(64) DEFAULT '',
            ip         VARCHAR(64) DEFAULT '',
            user_agent VARCHAR(255) DEFAULT '',
            logged_at  INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    );
}
