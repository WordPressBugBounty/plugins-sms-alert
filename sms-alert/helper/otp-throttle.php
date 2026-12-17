<?php
/**
 * OTP Throttle helper.
 *
 * PHP version 5
 *
 * @category helper
 * @package  SMSAlert
 * @author   SMS Alert <support@cozyvision.com>
 * @license  URI: http://www.gnu.org/licenses/gpl-2.0.html
 * @link     https://www.smsalert.co.in/
 */
if (! defined('ABSPATH') ) {
    exit;
}

function smsalert_throttle_client_ip() {
    $ip = isset( $_SERVER['REMOTE_ADDR'] )
        ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
        : '';

    $ip = apply_filters( 'smsalert_throttle_client_ip', $ip );

    return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

function smsalert_throttle_incr( $key, $ttl ) {
    if ( wp_using_ext_object_cache() ) {
        if ( wp_cache_add( $key, 1, 'smsalert_throttle', $ttl ) ) {
            return 1;
        }

        $count = wp_cache_incr( $key, 1, 'smsalert_throttle' );

        return false === $count ? 1 : (int) $count;
    }

    $tkey  = 'sa_thr_' . $key;
    $count = (int) get_transient( $tkey ) + 1;

    $started = (int) get_transient( $tkey . '_t' );

    if ( ! $started ) {
        $started = time();
        set_transient( $tkey . '_t', $started, $ttl );
    }

    $remaining = max( 1, $ttl - ( time() - $started ) );

    set_transient( $tkey, $count, $remaining );

    return $count;
}

/**
 * Check server-side OTP resend limits.
 *
 * @param string $phone   Normalized phone number.
 * @param int    $allowed Maximum OTP sends.
 *
 * @return true|WP_Error
 */
function smsalert_otp_throttle_hit( $phone, $allowed = 4 ) {

    $ip  = smsalert_throttle_client_ip();
    $ttl = (int) apply_filters(
        'smsalert_throttle_window',
        15 * MINUTE_IN_SECONDS
    );

    $allowed = max( 1, (int) $allowed );

    $limits = array(
        'pi' => array( md5( $phone . '|' . $ip ), $allowed ),
        'p'  => array( md5( $phone ), $allowed * 3 ),
        'i'  => array(
            md5( $ip ),
            (int) apply_filters( 'smsalert_throttle_ip_max', 10 )
        ),
    );

    foreach ( $limits as $prefix => $config ) {

        list( $id, $max ) = $config;

        if ( smsalert_throttle_incr( $prefix . '_' . $id, $ttl ) > $max ) {
            return false;
        }
    }

    return true;
}
