<?php
// Everything Carp OFFLINE DEMO config. Local only. No live secrets: salts are demo-only, DB password comes from .env.
define( 'DB_NAME', getenv( 'WORDPRESS_DB_NAME' ) ?: 'ecdemo' );
define( 'DB_USER', getenv( 'WORDPRESS_DB_USER' ) ?: 'ecdemo' );
define( 'DB_PASSWORD', getenv( 'WORDPRESS_DB_PASSWORD' ) ?: '' );
define( 'DB_HOST', getenv( 'WORDPRESS_DB_HOST' ) ?: 'db' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
$table_prefix = 'wp_';
if ( file_exists( __DIR__ . '/wp-salts.php' ) ) { require __DIR__ . '/wp-salts.php'; }
define( 'WP_HOME', 'http://localhost:8080' );
define( 'WP_SITEURL', 'http://localhost:8080' );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_CACHE', false );
define( 'DISABLE_WP_CRON', true );
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_AUTO_UPDATE_CORE', false );
define( 'DISALLOW_FILE_MODS', true );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );   // the demo makes no server-side calls out
define( 'WP_DEBUG', false );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
