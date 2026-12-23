<?php
/**
 * Utilities
 * // @echo HEADER
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die('No Naughty Business Please !');
}

if( ! function_exists( 'wp_ulike_set_transient' ) ) {
	/**
	 * Set/update the value of a transient.
	 *
	 * You do not need to serialize values. If the value needs to be serialized, then
	 * it will be serialized before it is set.
	 *
	 *
	 * @param string $transient  Transient name. Expected to not be SQL-escaped. Must be
	 *                           172 characters or fewer in length.
	 * @param mixed  $value      Transient value. Must be serializable if non-scalar.
	 *                           Expected to not be SQL-escaped.
	 * @param int    $expiration Optional. Time until expiration in seconds. Default 0 (no expiration).
	 * @return bool False if value was not set and true if value was set.
	 */
	function wp_ulike_set_transient( $transient, $value, $expiration = 0 ) {
		global $_wp_using_ext_object_cache;

		$current_using_cache = $_wp_using_ext_object_cache;
		$_wp_using_ext_object_cache = false;

		$result = set_transient( $transient, $value, $expiration );

		$_wp_using_ext_object_cache = $current_using_cache;

		return $result;
	}
}

if( ! function_exists( 'wp_ulike_get_transient' ) ) {
	/**
	 * Get the value of a transient.
	 *
	 * If the transient does not exist, does not have a value, or has expired,
	 * then the return value will be false.
	 *
	 * @param string $transient Transient name. Expected to not be SQL-escaped.
	 * @return mixed Value of transient.
	 */
	function wp_ulike_get_transient( $transient ) {
		global $_wp_using_ext_object_cache;

		$current_using_cache = $_wp_using_ext_object_cache;
		$_wp_using_ext_object_cache = false;

		$result = get_transient( $transient );

		$_wp_using_ext_object_cache = $current_using_cache;

		return $result;
	}
}

if( ! function_exists( 'wp_ulike_delete_transient' ) ) {
	/**
	 * Delete a transient.
	 *
	 * @param string $transient Transient name. Expected to not be SQL-escaped.
	 * @return bool true if successful, false otherwise
	 */
	function wp_ulike_delete_transient( $transient ) {
		global $_wp_using_ext_object_cache;

		$current_using_cache = $_wp_using_ext_object_cache;
		$_wp_using_ext_object_cache = false;

		$result = delete_transient( $transient );

		$_wp_using_ext_object_cache = $current_using_cache;

		return $result;
	}
}

if( ! function_exists('wp_ulike_is_true') ){
	/**
	 * Check variable status
	 *
	 * @return void
	 */
    function wp_ulike_is_true( $var ) {
        if ( is_bool( $var ) ) {
            return $var;
        }
        if ( is_string( $var ) ){
            $var = strtolower( $var );
            if( in_array( $var, array( 'yes', 'on', 'true', 'checked' ) ) ){
                return true;
            }
        }
        if ( is_numeric( $var ) ) {
            return (bool) $var;
        }
        return false;
    }
}

if( ! function_exists('wp_ulike_is_cache_exist') ){
	/**
	 * Check cache existence
	 *
	 * @return void
	 */
	function wp_ulike_is_cache_exist(){
		$cache_exist = wp_ulike_get_option( 'cache_exist', false );
		return $cache_exist || ( defined( 'WP_CACHE' ) && WP_CACHE === true );
	}
}

if( ! function_exists( 'wp_ulike_date_i18n' ) ){
	/**
	 * A stored vote time (UTC) in the site's time zone and date format.
	 *
	 * @author       	Alimir
	 * @param           String (Date)
	 * @since           2.3
	 * @return          String
	 */
	function wp_ulike_date_i18n($date){
		$datetime = date_create( (string) $date, new DateTimeZone( 'UTC' ) );

		return $datetime ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $datetime->getTimestamp() ) : '';
	}
}

if ( ! function_exists( 'wp_ulike_local_time_sql' ) ) {
	/**
	 * SQL expression for a stored UTC time column in the site's time zone,
	 * for grouping by day or hour. CONVERT_TZ() follows daylight saving but
	 * returns NULL when the database has no time zone tables; today's offset
	 * is the fallback then.
	 *
	 * @param string $column Column name.
	 * @return string
	 */
	function wp_ulike_local_time_sql( $column = 'date_time' ) {
		$column   = preg_replace( '/[^A-Za-z0-9_.]/', '', (string) $column );
		$offset   = wp_timezone()->getOffset( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) );
		$fallback = 0 === $offset ? $column : sprintf( 'DATE_ADD(%s, INTERVAL %d SECOND)', $column, $offset );
		$zone     = (string) get_option( 'timezone_string' );

		if ( '' === $zone || 'UTC' === $zone || ! preg_match( '#^[A-Za-z_]+(/[A-Za-z0-9_+\-]+)*$#', $zone ) ) {
			return $fallback;
		}

		return sprintf( "COALESCE(CONVERT_TZ(%s, '+00:00', '%s'), %s)", $column, $zone, $fallback );
	}
}

if( ! function_exists( 'wp_ulike_ip_in_range' ) ){
	/**
	 * Check if an IP address is within a CIDR range
	 *
	 * @param string $ip IP address to check
	 * @param string $range CIDR range (e.g., '192.168.1.0/24' or '2001:db8::/32')
	 * @return bool
	 */
	function wp_ulike_ip_in_range( $ip, $range ) {
		return WP_Ulike_Ip_Detector::ip_in_range( $ip, $range );
	}
}

if( ! function_exists( 'wp_ulike_is_cloudflare_ip' ) ){
	/**
	 * Check if the current request is from Cloudflare
	 *
	 * @param string|null $ip IP address to check (optional, defaults to REMOTE_ADDR)
	 * @return bool
	 */
	function wp_ulike_is_cloudflare_ip( $ip = null ) {
		return WP_Ulike_Ip_Detector::is_cloudflare_ip( $ip );
	}
}

if( ! function_exists( 'wp_ulike_get_user_ip' ) ){
	/**
	 * Get user IP address
	 *
	 * Handles Cloudflare, proxy headers, and direct connections.
	 * Uses WP_Ulike_Ip_Detector class for IP detection.
	 *
	 * @return string
	 */
	function wp_ulike_get_user_ip(){
		return WP_Ulike_Ip_Detector::get_ip();
	}
}

if ( ! function_exists( 'wp_ulike_encode_shortcode_brackets' ) ) {
	/**
	 * Neutralize shortcode brackets in text that will be printed into post content.
	 *
	 * Blocks run on `the_content` at priority 9, and `do_shortcode()` runs at
	 * priority 11. `esc_html()` leaves `[` and `]` intact, so a visitor-supplied
	 * value such as a comment author name is parsed as a shortcode.
	 *
	 * The entities are zero-padded (`&#091;` / `&#093;`). `do_shortcode()`
	 * finishes by turning the shorter `&#91;` / `&#93;` back into brackets, which
	 * would make the text a shortcode again on a later pass. The padded form
	 * still displays as `[` and `]`.
	 *
	 * @param string $text Text or HTML.
	 * @return string
	 */
	function wp_ulike_encode_shortcode_brackets( $text ) {
		if ( ! is_string( $text ) || '' === $text ) {
			return $text;
		}

		if ( false === strpos( $text, '[' ) && false === strpos( $text, ']' ) ) {
			return $text;
		}

		return str_replace( array( '[', ']' ), array( '&#091;', '&#093;' ), $text );
	}
}

if( ! function_exists( 'wp_ulike_validate_ip' ) ){
	/**
	 * Ensures an ip address is both a valid IP and does not fall within a private network range.
	 *
	 * @param string $ip
	 * @return boolean
	 */
	function wp_ulike_validate_ip( $ip ) {
		return WP_Ulike_Ip_Detector::validate_ip( $ip );
	}
}

if( ! function_exists( 'wp_ulike_generate_user_id' ) ){
	/**
	 * Convert IP to a integer value
	 *
	 * @author       	Alimir
	 * @param           String $user_ip
	 * @since           3.4
	 * @return          String
	 */
	function wp_ulike_generate_user_id( $user_ip ) {

		// set client identifier based on user ip
		$client_identifier = $user_ip;

		if ( wp_ulike_validate_ip( $user_ip ) ) {
			if ( filter_var( $user_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) !== false ) {
				// Convert IPv6 address to a standardized format
				$standardized_ipv6 = inet_ntop( inet_pton( $user_ip ) );
				$hash = crc32( $standardized_ipv6 );
				$client_identifier = abs( $hash % 10000000000000000 ); // Ensure it's less than 16 digits
			} else {
				$client_identifier = ip2long( $user_ip );
			}
		}

		return apply_filters( 'wp_ulike_generate_client_identifier', $client_identifier, $user_ip );
	}
}

if( ! function_exists( 'wp_ulike_get_template_between' ) ){
	/**
	 * Get template between
	 *
	 * @author       	Alimir
	 * @param           String $string
	 * @param           String $start
	 * @param           String $end
	 * @since           2.0
	 * @return			String
	 */
	function wp_ulike_get_template_between( $string, $start, $end ){
		$string 	= " ".$string;
		$ini 		= strpos($string,$start);
		if ( $ini == 0 ){
			return "";
		}
		$ini 		+= strlen($start);
		$len 		= strpos($string,$end,$ini) - $ini;

		return substr( $string, $ini, $len );
	}
}

if( ! function_exists( 'wp_ulike_put_template_between' ) ){
	/**
	 * Put template between
	 *
	 * @author       	Alimir
	 * @param           String $string
	 * @param           String $inner_string
	 * @param           String $start
	 * @param           String $end
	 * @since           2.0
	 * @return			String
	 */
	function wp_ulike_put_template_between( $string, $inner_string, $start, $end ){
		$string 	= " ".$string;
		$ini 		= strpos($string,$start);
		if ($ini == 0){
			return "";
		}

		$ini 		+= strlen($start);
		$len		= strpos($string,$end,$ini) - $ini;
		$newstr 	= substr_replace($string,$inner_string,$ini,$len);

		return str_replace(
			array( "%START_WHILE%", "%END_WHILE%" ),
			array( "", "" ),
			$newstr
		);
	}
}

if( ! function_exists('wp_ulike_get_period_limit_sql') ){
    /**
     * Get period limit as a sql string
     *
     * @param string|array $date_range
     * @return string
     */
    function wp_ulike_get_period_limit_sql( $date_range ){
		global $wpdb;
        $period_limit = '';

        // Early return for NULL, empty, false, or 'all' - no date filtering needed
        if( empty( $date_range ) || $date_range === 'all' ){
            return '';
        }

        // Ranges are whole days in the site's time zone; votes are stored in UTC.
        $between = static function ( $from, $to ) use ( $wpdb ) {
            return $wpdb->prepare(
                ' AND date_time >= %s AND date_time <= %s',
                get_gmt_from_date( $from ),
                get_gmt_from_date( $to )
            );
        };

        // Handle array-based date ranges
        if( is_array( $date_range ) ){
            // Interval-based range (e.g., last 30 days)
            if( isset( $date_range['interval_value'] ) ){
                $allowed_units = array( 'MICROSECOND', 'SECOND', 'MINUTE', 'HOUR', 'DAY', 'WEEK', 'MONTH', 'QUARTER', 'YEAR' );
                $unit = empty( $date_range['interval_unit'] ) ? 'DAY' : strtoupper( $date_range['interval_unit'] );
                $unit = in_array( $unit, $allowed_units, true ) ? esc_sql( $unit ) : 'DAY';
                $interval_value = absint( $date_range['interval_value'] );

                $period_limit = $wpdb->prepare(
                    " AND date_time >= DATE_ADD( UTC_TIMESTAMP(), INTERVAL - %d {$unit})",
                    $interval_value
                );
            }
            // Start/End date range
            elseif( isset( $date_range['start'] ) ){
                $start_date = $date_range['start'] . ' 00:00:00';

                // Single date or date range
                if( $date_range['start'] === $date_range['end'] ){
                    $end_date = $date_range['start'] . ' 23:59:59';
                } else {
                    $end_timestamp = strtotime( $date_range['end'] );
                    $end_date = ( false === $end_timestamp )
                        ? $date_range['end'] . ' 23:59:59'
                        : gmdate( 'Y-m-d 23:59:59', $end_timestamp );
                }

                $period_limit = $between( $start_date, $end_date );
            }

            return apply_filters( 'wp_ulike_period_limit_sql', $period_limit, $date_range );
        }

        // Handle string-based date ranges (pre-calculated for index optimization)
        switch ( $date_range ) {
            case "today":
                $today = current_time( 'Y-m-d' );
                $period_limit = $between( $today . ' 00:00:00', $today . ' 23:59:59' );
                break;

            case "yesterday":
                $yesterday = gmdate( 'Y-m-d', current_time( 'timestamp' ) - DAY_IN_SECONDS );
                $period_limit = $between( $yesterday . ' 00:00:00', $yesterday . ' 23:59:59' );
                break;

            case "day_before_yesterday":
                $day_before = gmdate( 'Y-m-d', current_time( 'timestamp' ) - ( 2 * DAY_IN_SECONDS ) );
                $period_limit = $between( $day_before . ' 00:00:00', $day_before . ' 23:59:59' );
                break;
            case "week":
            case "last_week":
                // Respect WordPress start_of_week setting (0=Sunday, 1=Monday, etc.)
                $start_of_week = (int) get_option( 'start_of_week', 1 );
                $today_timestamp = current_time( 'timestamp' );
                $day_of_week = (int) gmdate( 'w', $today_timestamp );
                $days_to_subtract = ( $day_of_week - $start_of_week + 7 ) % 7;

                // Add 7 days for last_week
                $days_offset = ( $date_range === 'last_week' ) ? 7 : 0;
                $week_start = gmdate( 'Y-m-d', $today_timestamp - ( ( $days_to_subtract + $days_offset ) * DAY_IN_SECONDS ) );
                $week_end = gmdate( 'Y-m-d', strtotime( $week_start . ' +6 days' ) );

                $period_limit = $between( $week_start . ' 00:00:00', $week_end . ' 23:59:59' );
                break;
            case "month":
                $period_limit = $between( current_time( 'Y-m-01 00:00:00' ), current_time( 'Y-m-t 23:59:59' ) );
                break;

            case "last_month":
                $current_timestamp = current_time( 'timestamp' );
                $period_limit = $between(
                    gmdate( 'Y-m-01 00:00:00', strtotime( 'first day of last month', $current_timestamp ) ),
                    gmdate( 'Y-m-t 23:59:59', strtotime( 'last day of last month', $current_timestamp ) )
                );
                break;

            case "year":
                $period_limit = $between( current_time( 'Y-01-01 00:00:00' ), current_time( 'Y-12-31 23:59:59' ) );
                break;

            case "last_year":
                $last_year = gmdate( 'Y', strtotime( '-1 year', current_time( 'timestamp' ) ) );
                $period_limit = $between( $last_year . '-01-01 00:00:00', $last_year . '-12-31 23:59:59' );
                break;
        }

        return apply_filters( 'wp_ulike_period_limit_sql', $period_limit, $date_range );
    }
}


if( ! function_exists('wp_ulike_get_cloudflare_ips') ){
	/**
	 * Get Cloudflare IP ranges
	 *
	 * @return array Array with 'v4' and 'v6' keys containing IP ranges
	 */
	function wp_ulike_get_cloudflare_ips(){
		return WP_Ulike_Ip_Detector::get_cloudflare_ips();
	}
}

if( ! function_exists('wp_ulike_site_is_https') ){
	/**
	 * Check if the home URL is https. If it is, we don't need to do things such as 'force ssl'.
	 *
	 * @return bool
	 */
	function wp_ulike_site_is_https() {
		return false !== strstr( get_option( 'home' ), 'https:' );
	}
}

if( ! function_exists('wp_ulike_setcookie') ){
	/**
	 * Set a cookie - wrapper for setcookie using WP constants.
	 *
	 * @param  string  $name   Name of the cookie being set.
	 * @param  string  $value  Value of the cookie.
	 * @param  integer $expire Expiry of the cookie.
	 * @param  bool    $secure Whether the cookie should be served only over https.
	 * @param  bool    $httponly Whether the cookie is only accessible over HTTP, not scripting languages like JavaScript. @since 3.6.0.
	 */
	function wp_ulike_setcookie( $name, $value, $expire = 0, $secure = false, $httponly = false ) {
		if ( ! apply_filters( 'wp_ulike_set_cookie_enabled', true, $name ,$value, $expire, $secure ) ) {
			return;
		}
		if ( ! headers_sent() ) {
			$options = apply_filters(
				'wp_ulike_set_cookie_options',
				array(
					'expires'  => $expire,
					'secure'   => $secure,
					'path'     => '/',
					'domain'   => COOKIE_DOMAIN,
					'httponly' => apply_filters( 'wp_ulike_cookie_httponly', $httponly, $name, $value, $expire, $secure ),
				),
				$name,
				$value
			);

			if ( version_compare( PHP_VERSION, '7.3.0', '>=' ) ) {
				setcookie( $name, $value, $options );
			} else {
				setcookie( $name, $value, $options['expires'], $options['path'], $options['domain'], $options['secure'], $options['httponly'] );
			}
		} elseif ( defined('WP_DEBUG') && WP_DEBUG ) {
			headers_sent( $file, $line );
			trigger_error( "{$name} cookie cannot be set - headers already sent by {$file} on line {$line}", E_USER_NOTICE ); // @codingStandardsIgnoreLine
		}
	}
}

if( ! function_exists('wp_ulike_maybe_define_constant') ){
	/**
	 * Define a constant if it is not already defined.
	 *
	 * @since 3.0.0
	 * @param string $name  Constant name.
	 * @param mixed  $value Value.
	 */
	function wp_ulike_maybe_define_constant( $name, $value ) {
		if ( ! defined( $name ) ) {
			define( $name, $value );
		}
	}
}

if( ! function_exists('wp_ulike_is_valid_nonce') ){
	/**
     * Check Field Nonce
     *
     * Works the same as check_ajax_referer but also include
     * request header checks for: X-CSRF-TOKEN and X-WP-NONCE
	 *
	 * @param string $action
	 * @param string $query_arg
	 * @return bool|int
	 */
    function wp_ulike_is_valid_nonce( $action = '', $query_arg = false ) {
        $nonce = '';

        if ( $query_arg && isset( $_REQUEST[ $query_arg ] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_REQUEST[ $query_arg ] ) );
        } elseif ( isset( $_REQUEST['_ajax_nonce'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_REQUEST['_ajax_nonce'] ) );
        } elseif ( isset( $_REQUEST['_wpnonce'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) );
        } elseif ( isset( $_SERVER['HTTP_X_WP_NONCE'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ) );
        } elseif ( isset( $_SERVER['HTTP_X_CSRF_TOKEN'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_CSRF_TOKEN'] ) );
        }

        return wp_verify_nonce( $nonce, $action );
    }

}

if( ! function_exists('wp_ulike_is_bot_request') ){
	/**
	 * Check if current request is a bot
	 *
	 * @return bool
	 */
	function wp_ulike_is_bot_request(){
		$parser = new WP_Ulike_User_Agent_Parser();
		$parser->parse();
		return $parser->is_bot();
	}
}

if ( ! function_exists( 'wp_ulike_add_inline_script_data' ) ) {
	/**
	 * Attach a global JS object to a registered script handle.
	 *
	 * @param string $handle      Script handle.
	 * @param string $object_name Global variable name.
	 * @param mixed  $data        Data to encode as JSON.
	 * @return void
	 */
	function wp_ulike_add_inline_script_data( $handle, $object_name, $data ) {
		if ( ! wp_script_is( $handle, 'registered' ) && ! wp_script_is( $handle, 'enqueued' ) ) {
			return;
		}

		wp_add_inline_script(
			$handle,
			'var ' . $object_name . ' = ' . wp_json_encode( $data ) . ';',
			'before'
		);
	}
}

if ( ! function_exists( 'wp_ulike_enqueue_script_with_defer' ) ) {
	/**
	 * Enqueue a frontend script with defer strategy when supported.
	 *
	 * @param string $handle Script handle.
	 * @param string $src    Script URL.
	 * @param array  $deps   Dependencies.
	 * @param string $ver    Version.
	 * @return void
	 */
	function wp_ulike_enqueue_script_with_defer( $handle, $src, $deps = array(), $ver = false ) {
		if ( function_exists( 'wp_enqueue_script' ) && version_compare( get_bloginfo( 'version' ), '6.3', '>=' ) ) {
			wp_enqueue_script(
				$handle,
				$src,
				$deps,
				$ver,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
			return;
		}

		wp_enqueue_script( $handle, $src, $deps, $ver, true );
	}
}

if ( ! function_exists( 'wp_ulike_get_earliest_log_timestamp' ) ) {
	/**
	 * Earliest vote timestamp across WP ULike log tables (for legacy backfill).
	 *
	 * @return int|null Unix timestamp or null when unknown.
	 */
	function wp_ulike_get_earliest_log_timestamp() {
		if ( wp_ulike_use_pulse_queries() ) {
			return WP_Ulike_Pulse_Log_Bridge::get_earliest_log_timestamp();
		}

		global $wpdb;

		if ( ! class_exists( 'WP_Ulike_Overview' ) ) {
			return null;
		}

		$selects = array();

		foreach ( WP_Ulike_Overview::get_required_tables() as $label => $table_name ) {
			if ( 'meta' === $label || 'pulse' === $label ) {
				continue;
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from plugin registry.
			$selects[] = "SELECT MIN(`date_time`) AS dt FROM `{$table_name}`";
		}

		if ( empty( $selects ) ) {
			return null;
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- subqueries use registered table names only.
		$value = $wpdb->get_var(
			'SELECT MIN(dt) FROM (' . implode( ' UNION ALL ', $selects ) . ') AS ulike_earliest WHERE dt IS NOT NULL'
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

		if ( empty( $value ) ) {
			return null;
		}

		$timestamp = strtotime( $value . ' UTC' );

		return $timestamp ? (int) $timestamp : null;
	}
}

if ( ! function_exists( 'wp_ulike_maybe_backfill_first_activated_at' ) ) {
	/**
	 * Backfill first-activation timestamp for existing installs (runs once).
	 *
	 * @return void
	 */
	function wp_ulike_maybe_backfill_first_activated_at() {
		if ( false !== get_option( 'wp_ulike_first_activated_at', false ) ) {
			return;
		}

		$timestamp = wp_ulike_get_earliest_log_timestamp();

		update_option( 'wp_ulike_first_activated_at', $timestamp ? (int) $timestamp : 0, false );
	}
}

if ( ! function_exists( 'wp_ulike_get_days_since_activation' ) ) {
	/**
	 * Whole days since the plugin was first activated on this site.
	 *
	 * @return int|null Null when activation date is unknown.
	 */
	function wp_ulike_get_days_since_activation() {
		$activated_at = get_option( 'wp_ulike_first_activated_at', false );

		if ( ! $activated_at || ! is_numeric( $activated_at ) ) {
			return null;
		}

		return max( 0, (int) floor( ( time() - (int) $activated_at ) / DAY_IN_SECONDS ) );
	}
}

if( ! function_exists('wp_ulike_generate_fingerprint') ){
	/**
	 * Generate a secure fingerprint hash for the current user/device session.
	 *
	 * This function uses a combination of the real IP address, user agent,
	 * accept-language, and selected HTTP headers to generate a unique and consistent
	 * fingerprint per device.
	 *
	 * @return string The hashed fingerprint string
	 */
	function wp_ulike_generate_fingerprint() {
		$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
		$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
		$accept_language = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';

		if (empty($accept_language)) {
			$accept_language = 'unknown-lang';
		}

		$parser = new WP_Ulike_User_Agent_Parser( $user_agent );
		$parser->parse();

		$client_info = $parser->get_client();
		$os_info = $parser->get_os();

		$header_signature = hash('sha256', json_encode([
			$_SERVER['HTTP_ACCEPT_ENCODING'] ?? '',
			$_SERVER['HTTP_CONNECTION'] ?? '',
			$_SERVER['HTTP_CACHE_CONTROL'] ?? '',
		]));

		$fingerprint_source = implode('|', [
			$ip,
			$client_info['name'] ?? 'unknown-client',
			$client_info['version'] ?? '0.0',
			$os_info['name'] ?? 'unknown-os',
			$os_info['version'] ?? '0.0',
			$accept_language,
			$header_signature
		]);

		return md5($fingerprint_source);
	}
}

if ( ! function_exists( 'wp_ulike_read_php_input_capped' ) ) {
	/**
	 * Read php://input up to a maximum size (avoids loading huge bodies into memory).
	 *
	 * @param int $max_bytes Maximum allowed body length in bytes.
	 * @return string|\WP_Error Body string, or WP_Error if unreadable or over limit.
	 */
	function wp_ulike_read_php_input_capped( $max_bytes ) {
		$max_bytes = (int) $max_bytes;
		if ( $max_bytes <= 0 ) {
			return '';
		}

		$chunk = file_get_contents( 'php://input', false, null, 0, $max_bytes + 1 );
		if ( false === $chunk ) {
			return new WP_Error( 'wp_ulike_read_body', __( 'Could not read request body.', 'wp-ulike' ) );
		}
		if ( strlen( $chunk ) > $max_bytes ) {
			return new WP_Error( 'wp_ulike_body_too_large', __( 'Request body is too large.', 'wp-ulike' ) );
		}

		return $chunk;
	}
}

if ( ! function_exists( 'wp_ulike_array_insert_after' ) ) {
	/**
	 * Insert items after a key or field id in a panel fields array.
	 *
	 * Supports associative content-option maps (needle = array key) and numeric
	 * field lists (needle = field id property).
	 *
	 * @param array  $array  Source array.
	 * @param string $needle Array key or field id to insert after.
	 * @param array  $new    Items to insert (preserve their keys when associative).
	 * @return array
	 */
	function wp_ulike_array_insert_after( array $array, $needle, array $new ) {
		if ( empty( $new ) ) {
			return $array;
		}

		if ( array_key_exists( $needle, $array ) ) {
			$keys  = array_keys( $array );
			$index = array_search( $needle, $keys, true );
			$pos   = false === $index ? count( $array ) : (int) $index + 1;

			return array_merge(
				array_slice( $array, 0, $pos, true ),
				$new,
				array_slice( $array, $pos, null, true )
			);
		}

		$is_list = wp_ulike_array_is_list( $array );

		if ( $is_list ) {
			$result   = array();
			$inserted = false;

			foreach ( $array as $item ) {
				$result[] = $item;

				if ( ! $inserted && is_array( $item ) && isset( $item['id'] ) && $item['id'] === $needle ) {
					foreach ( $new as $new_item ) {
						$result[] = $new_item;
					}
					$inserted = true;
				}
			}

			return $inserted ? $result : array_merge( $array, array_values( $new ) );
		}

		$result   = array();
		$inserted = false;

		foreach ( $array as $key => $item ) {
			$result[ $key ] = $item;

			if ( ! $inserted && is_array( $item ) && isset( $item['id'] ) && $item['id'] === $needle ) {
				$result   = array_merge( $result, $new );
				$inserted = true;
			}
		}

		return $inserted ? $result : array_merge( $array, $new );
	}
}

if ( ! function_exists( 'wp_ulike_array_is_list' ) ) {
	/**
	 * Whether an array is a sequential list (0..n-1 keys).
	 *
	 * @param array $array Array to inspect.
	 * @return bool
	 */
	function wp_ulike_array_is_list( array $array ) {
		if ( array() === $array ) {
			return true;
		}

		return array_keys( $array ) === range( 0, count( $array ) - 1 );
	}
}

if ( ! function_exists( 'wp_ulike_do_action_ref_array' ) ) {
	/**
	 * Fire a hook with positional arguments (PHP 8 safe).
	 *
	 * PHP 8+ treats string keys passed through call_user_func_array() as
	 * named parameters. Reindex so existing callbacks keep working.
	 *
	 * @param string $hook Hook name.
	 * @param array  $args Arguments in callback order (keys ignored).
	 * @return void
	 */
	function wp_ulike_do_action_ref_array( $hook, $args = array() ) {
		do_action_ref_array( $hook, array_values( (array) $args ) );
	}
}

if ( ! function_exists( 'wp_ulike_liker_hue' ) ) {
	/**
	 * Stable hue for a name. Same input, same color, every time.
	 *
	 * Lightness and chroma stay fixed (see wp_ulike_oklch_hex()). Only the hue
	 * moves, which is what keeps a row of initials equally soft.
	 *
	 * @param string $seed Name or email.
	 * @return int 0–359
	 */
	function wp_ulike_liker_hue( $seed ) {
		$hash   = 5381;
		$seed   = mb_strtolower( (string) $seed );
		$length = mb_strlen( $seed );

		for ( $i = 0; $i < $length; $i++ ) {
			$hash = ( ( $hash * 33 ) + mb_ord( mb_substr( $seed, $i, 1 ) ) ) % 4294967296;
		}

		return (int) ( $hash % 360 );
	}
}

if ( ! function_exists( 'wp_ulike_oklch_hex' ) ) {
	/**
	 * OKLCH to hex. Lightness is perceptual, so every hue stays the same weight.
	 *
	 * @param float $lightness 0–1.
	 * @param float $chroma    Colorfulness.
	 * @param float $hue       Degrees.
	 * @return string
	 */
	function wp_ulike_oklch_hex( $lightness, $chroma, $hue ) {
		$a = $chroma * cos( deg2rad( $hue ) );
		$b = $chroma * sin( deg2rad( $hue ) );
		$l = $lightness + 0.3963377774 * $a + 0.2158037573 * $b;
		$m = $lightness - 0.1055613458 * $a - 0.0638541728 * $b;
		$s = $lightness - 0.0894841775 * $a - 1.2914855480 * $b;
		$l = $l ** 3;
		$m = $m ** 3;
		$s = $s ** 3;

		$channels = array(
			4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
			-1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
			-0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
		);

		$hex = '#';
		foreach ( $channels as $channel ) {
			$channel = min( 1, max( 0, $channel ) );
			$encoded = ( $channel <= 0.0031308 )
				? 12.92 * $channel
				: 1.055 * pow( $channel, 1 / 2.4 ) - 0.055;
			$hex    .= str_pad( dechex( (int) round( $encoded * 255 ) ), 2, '0', STR_PAD_LEFT );
		}

		return $hex;
	}
}

if ( ! function_exists( 'wp_ulike_liker_colors' ) ) {
	/**
	 * Quiet initials pair: pale tint, darker ink, same hue.
	 *
	 * oklch(0.93 0.03 H) on oklch(0.40 0.06 H). Contrast stays above 7:1
	 * and nothing clips, so a pile never looks like a bag of primary colors.
	 *
	 * @param string $seed Name or email.
	 * @return array{bg:string,fg:string,hue:int}
	 */
	function wp_ulike_liker_colors( $seed ) {
		$hue = wp_ulike_liker_hue( $seed );

		return array(
			'hue' => $hue,
			'bg'  => wp_ulike_oklch_hex( 0.93, 0.03, $hue ),
			'fg'  => wp_ulike_oklch_hex( 0.40, 0.06, $hue ),
		);
	}
}

if ( ! function_exists( 'wp_ulike_get_name_initials' ) ) {
	/**
	 * First letter of the first and last name, or the first two letters of a single name.
	 *
	 * @param string $name Display name.
	 * @return string
	 */
	function wp_ulike_get_name_initials( $name ) {
		$name = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $name ) ) );
		if ( '' === $name ) {
			return '?';
		}

		$parts = preg_split( '/\s+/u', $name );
		$parts = is_array( $parts ) ? array_values( array_filter( $parts, 'strlen' ) ) : array();
		if ( empty( $parts ) ) {
			return '?';
		}

		if ( count( $parts ) >= 2 ) {
			// The joiner keeps Persian and Arabic letters from merging into one shape.
			$letters = mb_substr( $parts[0], 0, 1 ) . "\u{200C}" . mb_substr( $parts[ count( $parts ) - 1 ], 0, 1 );
		} else {
			$letters = mb_substr( $parts[0], 0, 2 );
		}

		$letters = mb_strtoupper( $letters );

		return '' !== $letters ? $letters : '?';
	}
}

if ( ! function_exists( 'wp_ulike_is_gravatar_host' ) ) {
	/**
	 * Whether a URL points at Gravatar (or WordPress.com's avatar proxy).
	 *
	 * @param string $url Avatar URL.
	 * @return bool
	 */
	function wp_ulike_is_gravatar_host( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) || '' === $host ) {
			return false;
		}

		return (bool) preg_match( '/(^|\.)(gravatar\.com|wp\.com)$/i', $host );
	}
}

if ( ! function_exists( 'wp_ulike_is_placeholder_avatar_url' ) ) {
	/**
	 * Whether this URL is a generic stand-in rather than a person's photo.
	 *
	 * Mystery man, blank, forced Gravatar defaults, and the string "404"
	 * (WordPress's own "no image" default) all count. Pro adds its uploaded
	 * default avatar through the filter.
	 *
	 * @param string $url         Avatar URL.
	 * @param mixed  $id_or_email User id, email, or user object.
	 * @return bool
	 */
	function wp_ulike_is_placeholder_avatar_url( $url, $id_or_email = '' ) {
		$url = is_string( $url ) ? trim( $url ) : '';
		if ( '' === $url || in_array( strtolower( $url ), array( '404', 'mystery', 'blank', 'mm', 'mp', 'identicon', 'monsterid', 'wavatar', 'retro', 'robohash', 'gravatar_default' ), true ) ) {
			return true;
		}

		$lower = strtolower( $url );
		if ( false !== strpos( $lower, 'blank.gif' ) || false !== strpos( $lower, 'ad516503a11cd5ca435acc9bb6523536' ) ) {
			return true;
		}

		// f=y asks Gravatar for the default image even when a photo exists.
		if ( preg_match( '/[?&]f=y(?:&|$)/', $lower ) && wp_ulike_is_gravatar_host( $url ) ) {
			return true;
		}

		// gravatar.com/avatar/ with no user hash is the shared default image.
		if ( preg_match( '#gravatar\.com/avatar/?(?:\?|$)#', $lower ) ) {
			return true;
		}

		return (bool) apply_filters( 'wp_ulike_is_placeholder_avatar_url', false, $url, $id_or_email );
	}
}

if ( ! function_exists( 'wp_ulike_gravatar_probe_url' ) ) {
	/**
	 * Gravatar URL that 404s when the account has no photo.
	 *
	 * d=404 keeps the mystery-man image from loading. A real photo still returns 200.
	 *
	 * @param string $url  Gravatar URL.
	 * @param int    $size Display size in pixels. The request is 2x for sharp screens.
	 * @return string
	 */
	function wp_ulike_gravatar_probe_url( $url, $size ) {
		$url = remove_query_arg( array( 'd', 'f', 's' ), $url );

		return add_query_arg(
			array(
				's' => max( 16, absint( $size ) ) * 2,
				'd' => '404',
			),
			$url
		);
	}
}

if ( ! function_exists( 'wp_ulike_resolve_liker_identity' ) ) {
	/**
	 * Name and email for a liker avatar.
	 *
	 * @param mixed $id_or_email User id, email, WP_User, or a partial user object.
	 * @param array $args        Optional `name` override.
	 * @return array{user_id:int,email:string,name:string}
	 */
	function wp_ulike_resolve_liker_identity( $id_or_email, $args = array() ) {
		$user_id = 0;
		$email   = '';
		$name    = ! empty( $args['name'] ) ? sanitize_text_field( $args['name'] ) : '';

		if ( $id_or_email instanceof WP_User ) {
			$user_id = (int) $id_or_email->ID;
			$email   = (string) $id_or_email->user_email;
			if ( '' === $name ) {
				$name = trim( $id_or_email->first_name . ' ' . $id_or_email->last_name );
				if ( '' === $name ) {
					$name = (string) $id_or_email->display_name;
				}
			}
		} elseif ( is_object( $id_or_email ) && ! empty( $id_or_email->ID ) ) {
			$user_id = (int) $id_or_email->ID;
			$email   = isset( $id_or_email->user_email ) ? (string) $id_or_email->user_email : '';
			if ( '' === $name ) {
				$first = (string) get_user_meta( $user_id, 'first_name', true );
				$last  = (string) get_user_meta( $user_id, 'last_name', true );
				$name  = trim( $first . ' ' . $last );
				if ( '' === $name && ! empty( $id_or_email->display_name ) ) {
					$name = (string) $id_or_email->display_name;
				}
			}
		} elseif ( is_numeric( $id_or_email ) ) {
			$user = get_userdata( (int) $id_or_email );
			if ( $user ) {
				return wp_ulike_resolve_liker_identity( $user, $args );
			}
		} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
			$email = $id_or_email;
			$user  = get_user_by( 'email', $id_or_email );
			if ( $user ) {
				$resolved = wp_ulike_resolve_liker_identity( $user, $args );
				if ( '' === $name ) {
					return $resolved;
				}
				$resolved['name'] = $name;
				return $resolved;
			}
			if ( '' === $name ) {
				$name = (string) strstr( $id_or_email, '@', true );
			}
		}

		if ( '' === $name && $user_id ) {
			$user = get_userdata( $user_id );
			if ( $user ) {
				$name  = (string) $user->display_name;
				$email = '' !== $email ? $email : (string) $user->user_email;
			}
		}

		return array(
			'user_id' => $user_id,
			'email'   => $email,
			'name'    => $name,
		);
	}
}

if ( ! function_exists( 'wp_ulike_get_liker_avatar_source' ) ) {
	/**
	 * Decide whether a liker has a real photo, a Gravatar worth trying, or neither.
	 *
	 * @param mixed $id_or_email User id, email, or user object.
	 * @param int   $size        Avatar size in pixels.
	 * @return array{type:string,url:string}
	 */
	function wp_ulike_get_liker_avatar_source( $id_or_email, $size = 64 ) {
		$size = max( 16, absint( $size ) );
		$data = get_avatar_data(
			$id_or_email,
			array(
				'size'    => $size,
				'default' => '404',
			)
		);
		$url  = ( is_array( $data ) && isset( $data['url'] ) && is_string( $data['url'] ) ) ? $data['url'] : '';

		if ( wp_ulike_is_placeholder_avatar_url( $url, $id_or_email ) ) {
			return array(
				'type' => 'initials',
				'url'  => '',
			);
		}

		if ( wp_ulike_is_gravatar_host( $url ) ) {
			if ( ! get_option( 'show_avatars' ) ) {
				return array(
					'type' => 'initials',
					'url'  => '',
				);
			}

			return array(
				'type' => 'gravatar',
				'url'  => wp_ulike_gravatar_probe_url( $url, $size ),
			);
		}

		if ( wp_http_validate_url( $url ) ) {
			return array(
				'type' => 'image',
				'url'  => $url,
			);
		}

		return array(
			'type' => 'initials',
			'url'  => '',
		);
	}
}

if ( ! function_exists( 'wp_ulike_get_initials_svg_data_uri' ) ) {
	/**
	 * Letter avatar as an SVG data URI, for templates that only have an img src.
	 *
	 * @param string               $initials Letters.
	 * @param array{bg:string,fg:string} $colors Palette pair.
	 * @return string
	 */
	function wp_ulike_get_initials_svg_data_uri( $initials, $colors ) {
		$bg = ( isset( $colors['bg'] ) && preg_match( '/^#[0-9A-Fa-f]{6}$/', $colors['bg'] ) ) ? $colors['bg'] : '#e8eef2';
		$fg = ( isset( $colors['fg'] ) && preg_match( '/^#[0-9A-Fa-f]{6}$/', $colors['fg'] ) ) ? $colors['fg'] : '#3c4a55';

		$svg = sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80"><rect width="80" height="80" fill="%1$s"/><text x="40" y="40" dominant-baseline="central" text-anchor="middle" fill="%2$s" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif" font-size="30" font-weight="600" letter-spacing="-0.8">%3$s</text></svg>',
			$bg,
			$fg,
			esc_html( $initials )
		);

		return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode( $svg );
	}
}

if ( ! function_exists( 'wp_ulike_get_liker_avatar_url' ) ) {
	/**
	 * Avatar URL for a liker, or an initials image when they have no photo.
	 *
	 * Custom modal templates still use this inside an img tag. A real upload
	 * or Gravatar is returned as https. Everyone else gets a small SVG so the
	 * gray Gravatar placeholder never shows.
	 *
	 * @param mixed $id_or_email User id, email, or user object.
	 * @param int   $size        Avatar size in pixels.
	 * @param array $args        Optional `name`.
	 * @return string
	 */
	function wp_ulike_get_liker_avatar_url( $id_or_email, $size = 64, $args = array() ) {
		$identity = wp_ulike_resolve_liker_identity( $id_or_email, $args );
		$source   = wp_ulike_get_liker_avatar_source( $identity['user_id'] ? $identity['user_id'] : $id_or_email, $size );

		if ( 'initials' !== $source['type'] && '' !== $source['url'] ) {
			return $source['url'];
		}

		$seed = '' !== $identity['name'] ? $identity['name'] : $identity['email'];

		return wp_ulike_get_initials_svg_data_uri(
			wp_ulike_get_name_initials( $identity['name'] ),
			wp_ulike_liker_colors( $seed )
		);
	}
}

if ( ! function_exists( 'wp_ulike_get_liker_avatar' ) ) {
	/**
	 * Liker avatar markup.
	 *
	 * A real uploaded photo is shown immediately. A Gravatar is requested with
	 * d=404 and revealed by script only if it loads. Otherwise the person is
	 * their initials on a light background — never the mystery-man placeholder.
	 *
	 * @param mixed $id_or_email User id, email, or user object.
	 * @param int   $size        Avatar size in pixels.
	 * @param array $args        Optional `class`, `name` and `title` (shown on hover).
	 * @return string
	 */
	function wp_ulike_get_liker_avatar( $id_or_email, $size = 64, $args = array() ) {
		$size     = max( 16, absint( $size ) );
		$identity = wp_ulike_resolve_liker_identity( $id_or_email, $args );
		$lookup   = $identity['user_id'] ? $identity['user_id'] : $id_or_email;
		$source   = wp_ulike_get_liker_avatar_source( $lookup, $size );
		$initials = wp_ulike_get_name_initials( $identity['name'] );
		$seed     = '' !== $identity['name'] ? $identity['name'] : $identity['email'];
		$colors   = wp_ulike_liker_colors( $seed );

		$classes = array( 'wp-ulike-avatar' );
		if ( ! empty( $args['class'] ) ) {
			foreach ( preg_split( '/\s+/', (string) $args['class'] ) as $class_name ) {
				$class_name = sanitize_html_class( $class_name );
				if ( '' !== $class_name ) {
					$classes[] = $class_name;
				}
			}
		}

		$style = sprintf(
			'--wp-ulike-h:%1$d;--wp-ulike-avatar-size:%2$dpx;background-color:%3$s;color:%4$s;',
			(int) $colors['hue'],
			$size,
			$colors['bg'],
			$colors['fg']
		);

		$letters = sprintf(
			'<span class="wp-ulike-avatar__letters" aria-hidden="true">%s</span>',
			esc_html( $initials )
		);

		$image = '';
		if ( 'image' === $source['type'] || 'gravatar' === $source['type'] ) {
			$classes[] = ( 'image' === $source['type'] ) ? 'wp-ulike-avatar--photo is-loaded' : 'wp-ulike-avatar--maybe';
			$image     = sprintf(
				'<img class="wp-ulike-avatar__img avatar" src="%1$s" alt="" width="%2$d" height="%2$d" />',
				esc_url( $source['url'] ),
				$size
			);
		} else {
			$classes[] = 'wp-ulike-avatar--initials';
		}

		$html = sprintf(
			'<span class="%1$s" style="%2$s" role="img" aria-label="%3$s"%6$s>%4$s%5$s</span>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $style ),
			esc_attr( '' !== $identity['name'] ? $identity['name'] : $initials ),
			$image,
			$letters,
			! empty( $args['title'] ) ? ' title="' . esc_attr( $args['title'] ) . '"' : ''
		);

		return apply_filters( 'wp_ulike_liker_avatar_html', $html, $id_or_email, $size, $args );
	}
}
