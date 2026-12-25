<?php
/**
 * Settings: every operating rule is configurable; nothing is assumed.
 * A rule left empty means "not configured" and keeps public booking closed.
 */

defined( 'ABSPATH' ) || exit;

class CAB_Settings {

	const OPTION      = 'cab_settings';
	const PREVIEW_KEY = 'cab_preview_key';
	const DAYS        = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

	public static function defaults(): array {
		return array(
			// off = closed to everyone; test = closed to the public, usable by staff and by the private preview link
			// (all bookings marked TEST); live = open to the public.
			'status'           => 'test',
			'mode'             => 'request', // request = staff confirm ("Request a table"); instant = confirmed when there is room.
			'rules_confirmed'  => 0,         // the café confirmed the rules below are real. Required for live.
			'hours'            => array_fill_keys( self::DAYS, '' ), // seating start times, e.g. "12:00-14:30, 19:00-21:30".
			'interval'         => 30,  // minutes between seating times.
			'duration'         => 0,   // minutes a table is held.
			'capacity'         => 0,   // guests that can be seated at the same time.
			'max_parties'      => 0,   // optional: reservations allowed to start at the same time (0 = no limit).
			'party_min'        => 1,
			'party_max'        => 0,
			'lead_minutes'     => 0,   // minimum notice before a seating time.
			'advance_days'     => 0,   // how far ahead guests may book.
			'closures'         => '',  // one per line: 2026-12-25 or 2026-12-24..2026-12-26, optional note after a space.
			'phone_required'   => 0,
			'notify_emails'    => '',  // staff recipients, comma separated.
			'cancel_policy_pt' => '',
			'cancel_policy_en' => '',
			'order_uber'       => '',
			'order_glovo'      => '',
			'order_bolt'       => '',
			'order_facebook'   => '',
			'order_phone'      => 1,
			'restaurant'       => 'Café Anatolia',
			'address'          => 'Rua da Cozinha Económica, 36 B, Loja D, 1300-149 Lisboa',
			'phone'            => '920 409 251',
			'phone_e164'       => '+351920409251',
		);
	}

	public static function get(): array {
		$saved = get_option( self::OPTION, array() );
		$s     = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		$s['hours'] = wp_parse_args( is_array( $s['hours'] ) ? $s['hours'] : array(), array_fill_keys( self::DAYS, '' ) );
		return $s;
	}

	public static function save( array $in ): array {
		$d   = self::defaults();
		$out = array();

		$out['status']          = in_array( $in['status'] ?? '', array( 'off', 'test', 'live' ), true ) ? $in['status'] : 'test';
		$out['mode']            = in_array( $in['mode'] ?? '', array( 'request', 'instant' ), true ) ? $in['mode'] : 'request';
		$out['rules_confirmed'] = empty( $in['rules_confirmed'] ) ? 0 : 1;

		$out['hours'] = array();
		foreach ( self::DAYS as $day ) {
			$raw                  = sanitize_text_field( $in['hours'][ $day ] ?? '' );
			$ranges               = self::parse_ranges( $raw );
			$out['hours'][ $day ] = implode( ', ', array_map( array( __CLASS__, 'format_range' ), $ranges ) );
		}

		foreach ( array( 'interval' => array( 5, 240 ), 'duration' => array( 0, 600 ), 'capacity' => array( 0, 2000 ), 'max_parties' => array( 0, 500 ), 'party_min' => array( 1, 50 ), 'party_max' => array( 0, 200 ), 'lead_minutes' => array( 0, 10080 ), 'advance_days' => array( 0, 730 ) ) as $key => $range ) {
			$val         = isset( $in[ $key ] ) ? (int) $in[ $key ] : $d[ $key ];
			$out[ $key ] = max( $range[0], min( $range[1], $val ) );
		}
		if ( $out['party_max'] && $out['party_max'] < $out['party_min'] ) {
			$out['party_max'] = $out['party_min'];
		}

		$lines = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) ( $in['closures'] ?? '' ) ) as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( $line !== '' && preg_match( '/^\d{4}-\d{2}-\d{2}(\.\.\d{4}-\d{2}-\d{2})?(\s.*)?$/', $line ) ) {
				$lines[] = $line;
			}
		}
		$out['closures'] = implode( "\n", $lines );

		$out['phone_required'] = empty( $in['phone_required'] ) ? 0 : 1;
		$emails                = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $in['notify_emails'] ?? '' ) ) ) ) );
		$out['notify_emails']  = implode( ', ', array_filter( $emails, 'is_email' ) );

		$out['cancel_policy_pt'] = sanitize_textarea_field( $in['cancel_policy_pt'] ?? '' );
		$out['cancel_policy_en'] = sanitize_textarea_field( $in['cancel_policy_en'] ?? '' );

		foreach ( array( 'order_uber', 'order_glovo', 'order_bolt', 'order_facebook' ) as $key ) {
			$url         = esc_url_raw( trim( (string) ( $in[ $key ] ?? '' ) ), array( 'https' ) );
			$out[ $key ] = $url;
		}
		$out['order_phone'] = empty( $in['order_phone'] ) ? 0 : 1;

		foreach ( array( 'restaurant', 'address', 'phone' ) as $key ) {
			$out[ $key ] = sanitize_text_field( $in[ $key ] ?? $d[ $key ] );
		}
		$out['phone_e164'] = preg_replace( '/[^0-9+]/', '', (string) ( $in['phone_e164'] ?? $d['phone_e164'] ) );

		// Live needs real rules, a confirmation from the café and somebody to notify.
		if ( 'live' === $out['status'] && ( ! self::rules_ready( $out ) || ! $out['rules_confirmed'] || '' === $out['notify_emails'] ) ) {
			$out['status'] = 'test';
		}

		update_option( self::OPTION, $out );
		return $out;
	}

	/** Rules needed before any availability can be calculated. */
	public static function rules_ready( array $s ): bool {
		$has_hours = false;
		foreach ( self::DAYS as $day ) {
			if ( ! empty( self::parse_ranges( $s['hours'][ $day ] ?? '' ) ) ) {
				$has_hours = true;
				break;
			}
		}
		return $has_hours && (int) $s['duration'] > 0 && (int) $s['capacity'] > 0 && (int) $s['party_max'] > 0 && (int) $s['advance_days'] > 0 && (int) $s['interval'] > 0;
	}

	/** Missing items in plain words, for the staff screen. */
	public static function missing( array $s ): array {
		$m = array();
		$has_hours = false;
		foreach ( self::DAYS as $day ) {
			if ( ! empty( self::parse_ranges( $s['hours'][ $day ] ?? '' ) ) ) {
				$has_hours = true;
			}
		}
		if ( ! $has_hours ) {
			$m[] = 'Seating times for at least one day';
		}
		if ( (int) $s['duration'] <= 0 ) {
			$m[] = 'How long a table is held (minutes)';
		}
		if ( (int) $s['capacity'] <= 0 ) {
			$m[] = 'Seating capacity (guests at the same time)';
		}
		if ( (int) $s['party_max'] <= 0 ) {
			$m[] = 'Largest party bookable online';
		}
		if ( (int) $s['advance_days'] <= 0 ) {
			$m[] = 'How many days ahead guests may book';
		}
		if ( '' === $s['notify_emails'] ) {
			$m[] = 'Staff email for new-booking notifications';
		}
		if ( ! $s['rules_confirmed'] ) {
			$m[] = 'Confirmation that these rules are the café\'s real rules';
		}
		return $m;
	}

	/** "12:00-14:30, 19:00-21:30" -> [[720, 870], [1140, 1290]] (minutes from midnight). */
	public static function parse_ranges( string $raw ): array {
		$ranges = array();
		foreach ( preg_split( '/[,;]+/', $raw ) as $part ) {
			if ( preg_match( '/^\s*(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})\s*$/', $part, $m ) ) {
				$from = (int) $m[1] * 60 + (int) $m[2];
				$to   = (int) $m[3] * 60 + (int) $m[4];
				if ( $from <= $to && $to < 24 * 60 && (int) $m[2] < 60 && (int) $m[4] < 60 ) {
					$ranges[] = array( $from, $to );
				}
			}
		}
		usort( $ranges, fn( $a, $b ) => $a[0] <=> $b[0] );
		return $ranges;
	}

	public static function format_range( array $r ): string {
		return sprintf( '%02d:%02d-%02d:%02d', intdiv( $r[0], 60 ), $r[0] % 60, intdiv( $r[1], 60 ), $r[1] % 60 );
	}

	/** Closure for a Y-m-d date, or null. */
	public static function closure_for( array $s, string $ymd ): ?string {
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $s['closures'] ) as $line ) {
			if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})(?:\.\.(\d{4}-\d{2}-\d{2}))?(?:\s+(.*))?$/', trim( $line ), $m ) ) {
				continue;
			}
			$from = $m[1];
			$to   = ! empty( $m[2] ) ? $m[2] : $m[1];
			if ( $ymd >= $from && $ymd <= $to ) {
				return isset( $m[3] ) ? trim( $m[3] ) : '';
			}
		}
		return null;
	}

	public static function preview_key(): string {
		$key = get_option( self::PREVIEW_KEY );
		if ( ! $key ) {
			$key = wp_generate_password( 24, false, false );
			update_option( self::PREVIEW_KEY, $key, false );
		}
		return $key;
	}

	public static function notify_list( array $s ): array {
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $s['notify_emails'] ) ), 'is_email' ) );
	}
}
