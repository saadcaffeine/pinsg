<?php
/*
Plugin Name: pin.sg QR codes
Plugin URI: https://pin.sg
Description: Add .qr to a short link for its QR code as an SVG, or .qr.png for a PNG. Everything is made on this server.
Version: 1.0
Author: pin.sg
*/

if ( !defined( 'YOURLS_ABSPATH' ) ) die();

yourls_add_action( 'redirect_keyword_not_found', 'pinsg_qr_serve', 1 );

/** Answers /keyword.qr and /keyword.qr.png for short links that exist. Anything else carries on as usual. */
function pinsg_qr_serve( $args ) {
    $request = is_array( $args ) ? ( $args[0] ?? '' ) : $args;
    $chars   = yourls_make_regexp_pattern( yourls_get_shorturl_charset() );
    if ( !preg_match( "@^([$chars]{1,199})\.qr(\.png)?$@D", (string) $request, $m ) || !yourls_keyword_is_taken( $m[1] ) ) return;

    $png  = isset( $m[2] );
    $code = pinsg_qr_matrix( yourls_link( $m[1] ) );
    header( 'Content-Type: ' . ( $png ? 'image/png' : 'image/svg+xml' ) );
    header( 'Content-Disposition: ' . ( isset( $_GET['download'] ) ? 'attachment' : 'inline' )
        . '; filename="pin.sg-' . $m[1] . ( $png ? '.png"' : '.svg"' ) );
    header( 'X-Content-Type-Options: nosniff' );
    header( 'Cache-Control: public, max-age=86400' );
    echo $png ? pinsg_qr_png( $code ) : pinsg_qr_svg( $code );
    exit;
}

/** Rows of true (dark) and false, including the 4-module quiet border that scanners need. */
function pinsg_qr_matrix( string $text ): array {
    require_once __DIR__ . '/qrcode.php';
    $qr   = QRCode::getMinimumQRCode( $text, QR_ERROR_CORRECT_LEVEL_M );
    $n    = $qr->getModuleCount();
    $rows = [];
    for ( $y = -4; $y < $n + 4; $y++ ) {
        for ( $x = -4; $x < $n + 4; $x++ ) {
            $rows[ $y + 4 ][ $x + 4 ] = $x >= 0 && $y >= 0 && $x < $n && $y < $n && $qr->isDark( $y, $x );
        }
    }
    return $rows;
}

function pinsg_qr_svg( array $rows ): string {
    $n = count( $rows );
    $d = '';
    foreach ( $rows as $y => $row ) {
        foreach ( $row as $x => $dark ) if ( $dark ) $d .= "M$x {$y}h1v1h-1z";
    }
    return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 $n $n\" width=\"512\" height=\"512\" shape-rendering=\"crispEdges\">"
        . "<path fill=\"#fff\" d=\"M0 0h{$n}v{$n}H0z\"/><path d=\"$d\"/></svg>";
}

/** About 1000 pixels wide, enough to print. */
function pinsg_qr_png( array $rows ): string {
    $n     = count( $rows );
    $scale = (int) ceil( 1000 / $n );
    $img   = imagecreate( $n * $scale, $n * $scale );
    imagecolorallocate( $img, 255, 255, 255 );
    $black = imagecolorallocate( $img, 0, 0, 0 );
    foreach ( $rows as $y => $row ) {
        foreach ( $row as $x => $dark ) {
            if ( $dark ) imagefilledrectangle( $img, $x * $scale, $y * $scale, ( $x + 1 ) * $scale - 1, ( $y + 1 ) * $scale - 1, $black );
        }
    }
    ob_start();
    imagepng( $img );
    return ob_get_clean();
}
