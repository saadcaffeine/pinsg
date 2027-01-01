<?php
/*
 * Sample settings for YOURLS and the pin.sg homepage.
 * Copy this file to user/config.php and fill it in there. Never commit config.php.
 */

// Database, from your hosting control panel.
define( 'YOURLS_DB_USER', '' );
define( 'YOURLS_DB_PASS', '' );
define( 'YOURLS_DB_NAME', '' );
define( 'YOURLS_DB_HOST', 'localhost' );
define( 'YOURLS_DB_PREFIX', 'yourls_' );   // Don't change this after installing.

// Site address, with no slash at the end.
define( 'YOURLS_SITE', 'https://example.com' );
define( 'YOURLS_LANG', '' );
define( 'YOURLS_UNIQUE_URLS', true );      // One short link per long address, unless a custom ending is asked for.
define( 'YOURLS_PRIVATE', true );          // Keep the admin pages behind a login.
define( 'YOURLS_COOKIEKEY', '' );          // A long random string.
define( 'YOURLS_URL_CONVERT', 36 );        // 36: lowercase letters and numbers. Don't change this after installing.
define( 'YOURLS_DEBUG', false );

// Admin logins, as 'username' => 'password'. YOURLS replaces the password with a hash if it can write to config.php.
$yourls_user_passwords = [
    // 'username' => 'password',
];

// Endings YOURLS should never give out.
$yourls_reserved_URL = [];

// reCAPTCHA v2 ("I'm not a robot") keys. The public form stays off until both are filled in.
define( 'PINSG_RECAPTCHA_SITE_KEY', '' );
define( 'PINSG_RECAPTCHA_SECRET', '' );

// Google Safe Browsing key. Links are not scanned while this is blank. Google allows non-commercial use only.
define( 'PINSG_SAFE_BROWSING_KEY', '' );

// Limits on new links.
define( 'PINSG_MAX_PER_IP_HOUR', 10 );
define( 'PINSG_MAX_PER_DAY', 500 );

// More endings the public form should refuse, separated by commas.
define( 'PINSG_RESERVED', '' );
