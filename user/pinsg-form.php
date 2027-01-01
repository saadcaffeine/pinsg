<?php
/*
 * pin.sg public form: checks a submission, then asks YOURLS for a short link.
 * Settings come from user/config.php. With no reCAPTCHA keys there, the form stays off.
 */
if ( !defined( 'YOURLS_ABSPATH' ) ) die();

function pinsg_setting( string $name, $default = '' ) {
    return defined( $name ) ? constant( $name ) : $default;
}

function pinsg_form_enabled(): bool {
    return pinsg_setting( 'PINSG_RECAPTCHA_SITE_KEY' ) !== '' && pinsg_setting( 'PINSG_RECAPTCHA_SECRET' ) !== '';
}

/** Fetch JSON over HTTP. Returns null on any failure, so callers can refuse. */
function pinsg_fetch_json( string $url, ?array $post = null ): ?array {
    $ch = curl_init( $url );
    curl_setopt_array( $ch, [ CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8 ] );
    if ( $post !== null ) {
        curl_setopt( $ch, CURLOPT_POSTFIELDS, http_build_query( $post ) );
    }
    $body = curl_exec( $ch );
    $ok   = is_string( $body ) && curl_getinfo( $ch, CURLINFO_RESPONSE_CODE ) === 200;
    $data = $ok ? json_decode( $body, true ) : null;
    return is_array( $data ) ? $data : null;
}

/** Returns a cleaned web address, or null if it is not one we accept. */
function pinsg_clean_url( string $url ): ?string {
    $url = trim( $url );
    if ( $url !== '' && !preg_match( '!^[a-z][a-z0-9+.-]*:!i', $url ) ) {
        $url = 'https://' . $url;
    }
    if ( strlen( $url ) > 2000 || preg_match( '/[\s\x00-\x1f\x7f<>"\\\\]/', $url ) ) return null;
    $parts = parse_url( $url );
    if ( !$parts || !in_array( strtolower( $parts['scheme'] ?? '' ), [ 'http', 'https' ], true ) ) return null;
    // "user@host" addresses and bare IP addresses are mostly used for phishing.
    $host = $parts['host'] ?? '';
    if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) return null;
    if ( !preg_match( '/\.(?=[^.]*[^0-9.])[^.]{2,}\.?$/', $host ) || $host[0] === '[' ) return null;
    return $url;
}

/** True only if Google confirms the token, for this site. */
function pinsg_captcha_ok( string $token ): bool {
    if ( $token === '' || strlen( $token ) > 8192 ) return false;
    $r = pinsg_fetch_json(
        pinsg_setting( 'PINSG_RECAPTCHA_VERIFY_URL', 'https://www.google.com/recaptcha/api/siteverify' ),
        [ 'secret' => PINSG_RECAPTCHA_SECRET, 'response' => $token, 'remoteip' => yourls_get_IP() ]
    );
    return ( $r['success'] ?? false ) === true
        && strcasecmp( $r['hostname'] ?? '', (string) parse_url( YOURLS_SITE, PHP_URL_HOST ) ) === 0;
}

function pinsg_over_limit(): bool {
    $db    = yourls_get_db( 'read-pinsg_over_limit' );
    $table = YOURLS_DB_TABLE_URL;
    $mine  = $db->fetchValue( "SELECT COUNT(*) FROM `$table` WHERE `ip` = :ip AND `timestamp` > :since",
        [ 'ip' => yourls_get_IP(), 'since' => date( 'Y-m-d H:i:s', time() - 3600 ) ] );
    $all   = $db->fetchValue( "SELECT COUNT(*) FROM `$table` WHERE `timestamp` > :since",
        [ 'since' => date( 'Y-m-d H:i:s', time() - 86400 ) ] );
    return $mine >= pinsg_setting( 'PINSG_MAX_PER_IP_HOUR', 10 ) || $all >= pinsg_setting( 'PINSG_MAX_PER_DAY', 500 );
}

/** 'ok', 'unsafe' or 'error'. Without a Safe Browsing key, nothing is scanned. */
function pinsg_scan( string $url ): string {
    $key = pinsg_setting( 'PINSG_SAFE_BROWSING_KEY' );
    if ( $key === '' ) return 'ok';
    $api = pinsg_setting( 'PINSG_SAFE_BROWSING_URL', 'https://safebrowsing.googleapis.com/v5/urls:search' );
    $r   = pinsg_fetch_json( $api . '?' . http_build_query( [ 'urls' => $url, 'key' => $key, 'alt' => 'json' ] ) );
    if ( $r === null ) return 'error';
    return empty( $r['threats'] ) ? 'ok' : 'unsafe';
}

/** Returns a cleaned ending, '' if none was asked for, or null if it is not one we accept. */
function pinsg_clean_keyword( string $keyword ): ?string {
    $keyword = strtolower( trim( $keyword ) );
    if ( $keyword === '' ) return '';
    return preg_match( '/^[a-z0-9]{3,30}$/D', $keyword ) ? $keyword : null;
}

/** Endings that could pass for an official page. Add more with PINSG_RESERVED, separated by commas. */
function pinsg_keyword_reserved( string $keyword ): bool {
    $words = 'admin,api,login,logout,signin,signup,account,password,verify,secure,security,support,help,contact,about,'
           . 'abuse,report,terms,privacy,www,mail,webmail,cpanel,pinsg,official,gov,govsg,singpass,myinfo,cpf,iras,ica,hdb,'
           . 'moh,mom,spf,police,scamshield,dbs,posb,ocbc,uob,paynow,paylah,grab,shopee,lazada,singpost,singtel,'
           . pinsg_setting( 'PINSG_RESERVED' );
    return in_array( $keyword, array_map( 'trim', explode( ',', strtolower( $words ) ) ), true );
}

/** Returns [ 'link' => short URL ] or [ 'error' => message, 'unsafe' => bool ]. */
function pinsg_shorten( string $raw_url, string $token, string $raw_keyword = '' ): array {
    $url = pinsg_clean_url( $raw_url );
    if ( $url === null ) return [ 'error' => 'That doesn’t look like a web address we can shorten. Check it and try again.' ];
    if ( strcasecmp( parse_url( $url, PHP_URL_HOST ), (string) parse_url( YOURLS_SITE, PHP_URL_HOST ) ) === 0 ) {
        return [ 'error' => 'That is already a pin.sg address.' ];
    }
    $keyword = pinsg_clean_keyword( $raw_keyword );
    if ( $keyword === null ) return [ 'error' => 'A custom ending needs 3 to 30 letters or numbers, with no spaces or symbols.' ];
    if ( !pinsg_captcha_ok( $token ) ) return [ 'error' => 'The reCAPTCHA check didn’t go through. Tick the box and try again.' ];
    if ( pinsg_over_limit() ) return [ 'error' => 'Too many links have been made for now. Try again later.' ];
    $taken = [ 'error' => 'That ending is already taken or reserved. Try another one.' ];
    if ( $keyword !== '' && ( pinsg_keyword_reserved( $keyword ) || !yourls_keyword_is_free( $keyword ) ) ) return $taken;

    $scan = pinsg_scan( $url );
    if ( $scan === 'error' ) return [ 'error' => 'We couldn’t check that address just now. Try again in a few minutes.' ];
    if ( $scan === 'unsafe' ) return [ 'error' => 'That address is suspected of being unsafe, so we can’t shorten it.', 'unsafe' => true ];

    // pinsg_over_limit() replaces YOURLS's own flood check, which stops with a bare error page.
    yourls_add_filter( 'shunt_check_IP_flood', function () { return true; } );
    // Without this, YOURLS would ignore the chosen ending if the address already has a short link.
    if ( $keyword !== '' ) yourls_add_filter( 'allow_duplicate_longurls', function () { return true; } );
    // Passing a title stops YOURLS from fetching the page to find one.
    $r = yourls_add_new_link( $url, $keyword, $url );
    if ( !empty( $r['shorturl'] ) ) return [ 'link' => $r['shorturl'] ];
    if ( ( $r['code'] ?? '' ) === 'error:keyword' ) return $taken;
    return [ 'error' => 'Something went wrong and no link was made. Try again in a few minutes.' ];
}
