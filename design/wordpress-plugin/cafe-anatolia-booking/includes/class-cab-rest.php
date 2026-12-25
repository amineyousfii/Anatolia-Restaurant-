<?php
/**
 * REST API (namespace cafe-anatolia/v1). All rules are enforced here, never only in the browser.
 */

defined( 'ABSPATH' ) || exit;

class CAB_Rest {

	public static function register(): void {
		$routes = array(
			'/booking/config'      => array( 'GET', 'config' ),
			'/booking/month'       => array( 'GET', 'month' ),
			'/booking/day'         => array( 'GET', 'day' ),
			'/booking/reservations' => array( 'POST', 'create' ),
			'/booking/manage'      => array( 'GET', 'manage' ),
			'/booking/cancel'      => array( 'POST', 'cancel' ),
		);
		foreach ( $routes as $route => $def ) {
			register_rest_route(
				CAB_REST_NS,
				$route,
				array(
					'methods'             => $def[0],
					'callback'            => array( __CLASS__, $def[1] ),
					'permission_callback' => '__return_true', // access is decided per request below (open / preview / token).
				)
			);
		}
	}

	/* ---------- helpers ---------- */

	private static function can_preview( WP_REST_Request $req ): bool {
		if ( current_user_can( CAB_CAP ) ) {
			return true;
		}
		$key = (string) $req->get_header( 'x_cab_preview' );
		return '' !== $key && hash_equals( CAB_Settings::preview_key(), $key );
	}

	/** Can this visitor use booking right now? */
	private static function is_open( array $s, WP_REST_Request $req ): bool {
		if ( ! CAB_Settings::rules_ready( $s ) ) {
			return false;
		}
		if ( 'live' === $s['status'] ) {
			return true;
		}
		return 'test' === $s['status'] && self::can_preview( $req );
	}

	private static function closed_error(): WP_Error {
		return new WP_Error( 'cab_closed', 'Online booking is not open.', array( 'status' => 403 ) );
	}

	private static function ip_hash(): string {
		return hash_hmac( 'sha256', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), wp_salt( 'nonce' ) );
	}

	/** Simple per-visitor rate limit (no personal data stored: only a salted hash). */
	private static function rate_ok( string $bucket, int $max ): bool {
		$key   = 'cab_rl_' . $bucket . '_' . substr( self::ip_hash(), 0, 24 );
		$count = (int) get_transient( $key );
		if ( $count >= $max ) {
			return false;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	private static function form_token(): string {
		$ts = (string) time();
		return $ts . '.' . substr( hash_hmac( 'sha256', $ts, wp_salt( 'nonce' ) ), 0, 20 );
	}

	/** Rejects bots that submit instantly or replay an old page. */
	private static function form_token_ok( string $ft ): bool {
		$parts = explode( '.', $ft );
		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
			return false;
		}
		if ( ! hash_equals( substr( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), 0, 20 ), $parts[1] ) ) {
			return false;
		}
		$age = time() - (int) $parts[0];
		return $age >= 3 && $age <= 6 * HOUR_IN_SECONDS;
	}

	private static function valid_date( string $ymd ): bool {
		$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, new DateTimeZone( CAB_TZ ) );
		return $d && $d->format( 'Y-m-d' ) === $ymd;
	}

	private static function party_from( WP_REST_Request $req, array $s ): int {
		$p = (int) $req->get_param( 'party' );
		return $p > 0 ? $p : (int) $s['party_min'];
	}

	public static function view( array $r, array $s ): array {
		$out = array(
			'reference'  => $r['ref'],
			'status'     => $r['status'],
			'test'       => (bool) $r['is_test'],
			'date'       => $r['local_date'],
			'dateLabel'  => CAB_Mailer::date_label( $r['local_date'], $r['lang'] ),
			'time'       => $r['local_time'],
			'party'      => (int) $r['party'],
			'name'       => $r['name'],
			'email'      => $r['email'],
			'phone'      => $r['phone'],
			'restaurant' => $s['restaurant'],
			'address'    => $s['address'],
			'manageUrl'  => CAB_Mailer::manage_url( $r ),
			'canCancel'  => in_array( $r['status'], CAB_Repo::ACTIVE, true ) && strtotime( $r['start_utc'] . ' UTC' ) > time(),
		);
		if ( 'confirmed' === $r['status'] ) {
			$out['icsUrl'] = CAB_Mailer::ics_url( $r );
		}
		return $out;
	}

	/* ---------- endpoints ---------- */

	public static function config( WP_REST_Request $req ) {
		$s     = CAB_Settings::get();
		$avail = new CAB_Availability( $s );
		$lang  = 'en' === $req->get_param( 'lang' ) ? 'en' : 'pt';
		$order = array();
		foreach ( array( 'uber' => 'order_uber', 'glovo' => 'order_glovo', 'bolt' => 'order_bolt', 'facebook' => 'order_facebook' ) as $k => $opt ) {
			if ( '' !== $s[ $opt ] ) {
				$order[ $k ] = $s[ $opt ];
			}
		}
		$res = new WP_REST_Response(
			array(
				'open'          => self::is_open( $s, $req ),
				'test'          => 'live' !== $s['status'],
				'mode'          => $s['mode'],
				'partyMin'      => (int) $s['party_min'],
				'partyMax'      => (int) $s['party_max'],
				'today'         => $avail->today(),
				'lastDay'       => $avail->last_bookable_day(),
				'phoneRequired' => (bool) $s['phone_required'],
				'phone'         => $s['phone'],
				'phoneE164'     => $s['phone_e164'],
				'restaurant'    => $s['restaurant'],
				'address'       => $s['address'],
				'cancelPolicy'  => 'en' === $lang ? $s['cancel_policy_en'] : $s['cancel_policy_pt'],
				'ft'            => self::form_token(),
				'order'         => array(
					'links' => $order,
					'phone' => (bool) $s['order_phone'],
				),
			)
		);
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	public static function month( WP_REST_Request $req ) {
		$s = CAB_Settings::get();
		if ( ! self::is_open( $s, $req ) ) {
			return self::closed_error();
		}
		$ym = (string) $req->get_param( 'month' );
		if ( ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $ym ) ) {
			return new WP_Error( 'cab_bad_month', 'Invalid month.', array( 'status' => 400 ) );
		}
		$avail = new CAB_Availability( $s );
		$res   = new WP_REST_Response(
			array(
				'month' => $ym,
				'days'  => $avail->month( $ym, self::party_from( $req, $s ) ),
			)
		);
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	public static function day( WP_REST_Request $req ) {
		$s = CAB_Settings::get();
		if ( ! self::is_open( $s, $req ) ) {
			return self::closed_error();
		}
		$ymd = (string) $req->get_param( 'date' );
		if ( ! self::valid_date( $ymd ) ) {
			return new WP_Error( 'cab_bad_date', 'Invalid date.', array( 'status' => 400 ) );
		}
		$party = self::party_from( $req, $s );
		$avail = new CAB_Availability( $s );
		$slots = $avail->slots( $ymd, $party );
		$res   = new WP_REST_Response(
			array(
				'date'   => $ymd,
				'status' => $avail->day_status( $ymd, $party ),
				'slots'  => $slots,
				'nearby' => empty( $slots ) ? $avail->nearby( $ymd, $party ) : array(),
			)
		);
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	public static function create( WP_REST_Request $req ) {
		$s = CAB_Settings::get();
		if ( ! self::is_open( $s, $req ) ) {
			return self::closed_error();
		}

		// Spam protection: hidden field, timing token, rate limit.
		if ( '' !== trim( (string) $req->get_param( 'website' ) ) || ! self::form_token_ok( (string) $req->get_param( 'ft' ) ) ) {
			return new WP_Error( 'cab_rejected', 'The form could not be verified. Please reload the page and try again.', array( 'status' => 400 ) );
		}

		$idem = (string) $req->get_param( 'idem' );
		if ( ! preg_match( '/^[A-Za-z0-9-]{16,64}$/', $idem ) ) {
			return new WP_Error( 'cab_bad_request', 'Invalid request.', array( 'status' => 400 ) );
		}
		$existing = CAB_Repo::find_by_idem( $idem );
		if ( $existing ) { // repeated submission of the same form: same booking, no second row.
			return new WP_REST_Response( array_merge( self::view( $existing, $s ), array( 'duplicate' => true, 'emailSent' => null ) ), 200 );
		}

		if ( ! self::rate_ok( 'create', 8 ) ) {
			return new WP_Error( 'cab_rate', 'Too many attempts. Please wait a little or call us.', array( 'status' => 429 ) );
		}

		// Validate every field on the server.
		$lang     = 'en' === $req->get_param( 'lang' ) ? 'en' : 'pt';
		$party    = (int) $req->get_param( 'party' );
		$ymd      = (string) $req->get_param( 'date' );
		$hm       = (string) $req->get_param( 'time' );
		$name     = trim( wp_strip_all_tags( (string) $req->get_param( 'name' ) ) );
		$email    = sanitize_email( (string) $req->get_param( 'email' ) );
		$phone    = trim( (string) $req->get_param( 'phone' ) );
		$requests = trim( sanitize_textarea_field( (string) $req->get_param( 'requests' ) ) );
		$fields   = array();

		if ( ! self::valid_date( $ymd ) ) {
			$fields['date'] = 'invalid';
		}
		if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $hm ) ) {
			$fields['time'] = 'invalid';
		}
		if ( $party < 1 ) {
			$fields['party'] = 'invalid';
		}
		if ( mb_strlen( $name ) < 2 || mb_strlen( $name ) > 120 ) {
			$fields['name'] = 'required';
		}
		if ( '' === $email || ! is_email( $email ) || strlen( $email ) > 190 ) {
			$fields['email'] = 'invalid';
		}
		$digits = preg_replace( '/\D/', '', $phone );
		if ( '' !== $phone && ( ! preg_match( '/^[0-9 +().-]{6,30}$/', $phone ) || strlen( $digits ) < 6 ) ) {
			$fields['phone'] = 'invalid';
		} elseif ( '' === $phone && $s['phone_required'] ) {
			$fields['phone'] = 'required';
		}
		if ( mb_strlen( $requests ) > 500 ) {
			$fields['requests'] = 'too_long';
		}
		if ( ! empty( $fields ) ) {
			return new WP_Error(
				'cab_invalid',
				'Please check the highlighted fields.',
				array(
					'status' => 422,
					'fields' => $fields,
				)
			);
		}

		$avail     = new CAB_Availability( $s );
		$start_ts  = $avail->to_ts( $ymd, $hm );
		$start_utc = gmdate( 'Y-m-d H:i:s', $start_ts );

		if ( CAB_Repo::same_guest_same_slot( $email, $start_utc ) ) {
			return new WP_Error( 'cab_duplicate', 'You already have a booking for this date and time.', array( 'status' => 409 ) );
		}

		// Re-check capacity and insert while holding a per-date lock, so two guests can't take the last place.
		global $wpdb;
		$lock = 'cab_' . str_replace( '-', '', $ymd );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $lock ) ) ) {
			return new WP_Error( 'cab_busy', 'We are busy taking another booking. Please try again in a moment.', array( 'status' => 503 ) );
		}
		try {
			$reason = $avail->check( $ymd, $hm, $party );
			if ( 'ok' !== $reason ) {
				return new WP_Error(
					'cab_unavailable',
					'This time is no longer available.',
					array(
						'status' => 409,
						'reason' => $reason,
					)
				);
			}
			$id = CAB_Repo::insert(
				array(
					'status'     => 'instant' === $s['mode'] ? 'confirmed' : 'pending',
					'is_test'    => 'live' === $s['status'] ? 0 : 1,
					'party'      => $party,
					'start_utc'  => $start_utc,
					'end_utc'    => gmdate( 'Y-m-d H:i:s', $avail->end_ts( $start_ts ) ),
					'local_date' => $ymd,
					'local_time' => $hm,
					'name'       => $name,
					'email'      => $email,
					'phone'      => $phone,
					'requests'   => $requests,
					'lang'       => $lang,
					'idem_key'   => $idem,
					'ip_hash'    => self::ip_hash(),
				)
			);
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}

		if ( ! $id ) {
			$again = CAB_Repo::find_by_idem( $idem ); // a parallel identical submission won the race.
			if ( $again ) {
				return new WP_REST_Response( array_merge( self::view( $again, $s ), array( 'duplicate' => true, 'emailSent' => null ) ), 200 );
			}
			return new WP_Error( 'cab_store', 'We could not save your booking. Please try again or call us.', array( 'status' => 500 ) );
		}

		$r          = CAB_Repo::find( $id );
		$email_sent = CAB_Mailer::guest_new( $r, $s );
		CAB_Mailer::staff( $r, $s, 'new' );

		return new WP_REST_Response( array_merge( self::view( $r, $s ), array( 'emailSent' => $email_sent ) ), 201 );
	}

	public static function manage( WP_REST_Request $req ) {
		if ( ! self::rate_ok( 'manage', 60 ) ) {
			return new WP_Error( 'cab_rate', 'Too many attempts.', array( 'status' => 429 ) );
		}
		$ref = strtoupper( (string) $req->get_param( 'ref' ) );
		$r   = preg_match( '/^CA-[A-Z0-9]{6}$/', $ref ) ? CAB_Repo::find_by_ref( $ref ) : null;
		if ( ! $r || ! CAB_Repo::token_ok( $ref, (string) $req->get_param( 'token' ) ) ) {
			return new WP_Error( 'cab_not_found', 'Booking not found.', array( 'status' => 404 ) );
		}
		$s   = CAB_Settings::get();
		$out = self::view( $r, $s );
		$out['cancelPolicy'] = 'en' === $r['lang'] ? $s['cancel_policy_en'] : $s['cancel_policy_pt'];
		return new WP_REST_Response( $out, 200 );
	}

	public static function cancel( WP_REST_Request $req ) {
		if ( ! self::rate_ok( 'manage', 60 ) ) {
			return new WP_Error( 'cab_rate', 'Too many attempts.', array( 'status' => 429 ) );
		}
		$ref = strtoupper( (string) $req->get_param( 'ref' ) );
		$r   = preg_match( '/^CA-[A-Z0-9]{6}$/', $ref ) ? CAB_Repo::find_by_ref( $ref ) : null;
		if ( ! $r || ! CAB_Repo::token_ok( $ref, (string) $req->get_param( 'token' ) ) ) {
			return new WP_Error( 'cab_not_found', 'Booking not found.', array( 'status' => 404 ) );
		}
		$s = CAB_Settings::get();
		if ( 'cancelled' === $r['status'] ) {
			return new WP_REST_Response( array_merge( self::view( $r, $s ), array( 'emailSent' => null ) ), 200 );
		}
		if ( ! in_array( $r['status'], CAB_Repo::ACTIVE, true ) || strtotime( $r['start_utc'] . ' UTC' ) <= time() ) {
			return new WP_Error( 'cab_cannot_cancel', 'This booking can no longer be cancelled online. Please call us.', array( 'status' => 409 ) );
		}
		CAB_Repo::set_status( (int) $r['id'], 'cancelled' );
		$r          = CAB_Repo::find( (int) $r['id'] );
		$email_sent = CAB_Mailer::guest_status( $r, $s );
		CAB_Mailer::staff( $r, $s, 'cancelled' );
		return new WP_REST_Response( array_merge( self::view( $r, $s ), array( 'emailSent' => $email_sent ) ), 200 );
	}
}
