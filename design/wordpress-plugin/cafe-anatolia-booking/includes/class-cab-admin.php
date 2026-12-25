<?php
/**
 * Staff screens: Reservations (view, confirm, cancel, mark completed) and Booking settings.
 * Only users with the cab_manage_bookings capability (administrators and editors) can open them.
 */

defined( 'ABSPATH' ) || exit;

class CAB_Admin {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_cab_action', array( __CLASS__, 'handle_action' ) );
		add_action( 'admin_post_cab_settings', array( __CLASS__, 'handle_settings' ) );
	}

	public static function menu(): void {
		$s       = CAB_Settings::get();
		$pending = count( array_filter( CAB_Repo::list( 'pending', 'live' !== $s['status'] ), fn( $r ) => 'pending' === $r['status'] ) );
		$badge   = $pending ? ' <span class="awaiting-mod">' . (int) $pending . '</span>' : '';
		add_menu_page( 'Reservations', 'Reservations' . $badge, CAB_CAP, 'cab-reservations', array( __CLASS__, 'page_list' ), 'dashicons-calendar-alt', 26 );
		add_submenu_page( 'cab-reservations', 'Reservations', 'Reservations', CAB_CAP, 'cab-reservations', array( __CLASS__, 'page_list' ) );
		add_submenu_page( 'cab-reservations', 'Booking settings', 'Settings', CAB_CAP, 'cab-settings', array( __CLASS__, 'page_settings' ) );
	}

	private static function status_badge( string $status ): string {
		$colors = array(
			'pending'   => '#b26200',
			'confirmed' => '#1e7a46',
			'cancelled' => '#8a2424',
			'completed' => '#50575e',
		);
		return '<span style="display:inline-block;padding:2px 8px;border-radius:10px;color:#fff;background:' . esc_attr( $colors[ $status ] ?? '#50575e' ) . '">' . esc_html( ucfirst( $status ) ) . '</span>';
	}

	public static function page_list(): void {
		if ( ! current_user_can( CAB_CAP ) ) {
			wp_die( 'Not allowed.' );
		}
		$s         = CAB_Settings::get();
		$view      = sanitize_key( $_GET['view'] ?? 'upcoming' );
		$show_test = isset( $_GET['test'] ) ? '1' === $_GET['test'] : 'live' !== $s['status'];
		$rows      = CAB_Repo::list( $view, $show_test );
		$base      = admin_url( 'admin.php?page=cab-reservations' );
		echo '<div class="wrap"><h1>Reservations</h1>';
		self::notice();
		echo '<p>Booking is <strong>' . esc_html( strtoupper( $s['status'] ) ) . '</strong>' . ( 'live' !== $s['status'] ? ' (bookings made now are marked TEST and are not real).' : '.' ) . ' Times are Lisbon time. <a href="' . esc_url( admin_url( 'admin.php?page=cab-settings' ) ) . '">Settings</a></p>';
		echo '<ul class="subsubsub">';
		$views = array(
			'upcoming' => 'Upcoming',
			'pending'  => 'Waiting for confirmation',
			'today'    => 'Today',
			'past'     => 'Past',
			'all'      => 'All',
		);
		$links = array();
		foreach ( $views as $k => $label ) {
			$links[] = '<li><a href="' . esc_url( add_query_arg( array( 'view' => $k, 'test' => $show_test ? '1' : '0' ), $base ) ) . '"' . ( $k === $view ? ' class="current"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
		}
		echo implode( ' | ', $links ) . '</ul>';
		echo '<p style="clear:both"><a href="' . esc_url( add_query_arg( array( 'view' => $view, 'test' => $show_test ? '0' : '1' ), $base ) ) . '">' . ( $show_test ? 'Hide test bookings' : 'Show test bookings' ) . '</a></p>';

		echo '<table class="widefat striped"><thead><tr><th>Date</th><th>Time</th><th>Guests</th><th>Name</th><th>Contact</th><th>Special requests</th><th>Reference</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
		if ( empty( $rows ) ) {
			echo '<tr><td colspan="9">No reservations here.</td></tr>';
		}
		foreach ( $rows as $r ) {
			echo '<tr>';
			echo '<td>' . esc_html( CAB_Mailer::date_label( $r['local_date'], 'en' ) ) . '</td>';
			echo '<td><strong>' . esc_html( $r['local_time'] ) . '</strong></td>';
			echo '<td>' . (int) $r['party'] . '</td>';
			echo '<td>' . esc_html( $r['name'] ) . ( $r['is_test'] ? ' <em style="color:#8a2424">(TEST)</em>' : '' ) . '</td>';
			echo '<td><a href="mailto:' . esc_attr( $r['email'] ) . '">' . esc_html( $r['email'] ) . '</a>' . ( '' !== $r['phone'] ? '<br><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $r['phone'] ) ) . '">' . esc_html( $r['phone'] ) . '</a>' : '' ) . '</td>';
			echo '<td>' . nl2br( esc_html( (string) $r['requests'] ) ) . '</td>';
			echo '<td><code>' . esc_html( $r['ref'] ) . '</code> ' . esc_html( strtoupper( $r['lang'] ) ) . '</td>';
			echo '<td>' . self::status_badge( $r['status'] ) . '</td><td>'; // phpcs:ignore
			$actions = array();
			if ( 'pending' === $r['status'] ) {
				$actions['confirmed'] = 'Confirm';
			}
			if ( in_array( $r['status'], array( 'pending', 'confirmed' ), true ) ) {
				$actions['cancelled'] = 'Cancel';
			}
			// "Completed" only makes sense on or after the booking day.
			if ( 'confirmed' === $r['status'] && $r['local_date'] <= ( new DateTimeImmutable( 'now', new DateTimeZone( CAB_TZ ) ) )->format( 'Y-m-d' ) ) {
				$actions['completed'] = 'Mark completed';
			}
			foreach ( $actions as $to => $label ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 4px 4px 0">';
				wp_nonce_field( 'cab_action_' . $r['id'] );
				echo '<input type="hidden" name="action" value="cab_action"><input type="hidden" name="id" value="' . (int) $r['id'] . '"><input type="hidden" name="to" value="' . esc_attr( $to ) . '">';
				// The visible label is short; the accessible name says which booking it acts on.
				echo '<button class="button' . ( 'confirmed' === $to ? ' button-primary' : '' ) . '" aria-label="' . esc_attr( $label . ' ' . $r['ref'] . ', ' . $r['name'] ) . '"' . ( 'cancelled' === $to ? ' onclick="return confirm(\'Cancel this booking? The guest will be emailed.\')"' : '' ) . '>' . esc_html( $label ) . '</button></form>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:24px">';
		wp_nonce_field( 'cab_action_purge' );
		echo '<input type="hidden" name="action" value="cab_action"><input type="hidden" name="id" value="0"><input type="hidden" name="to" value="purge_tests">';
		echo '<button class="button" onclick="return confirm(\'Delete all TEST bookings permanently? Real bookings are not touched.\')">Delete all test bookings</button></form>';
		echo '</div>';
	}

	public static function handle_action(): void {
		if ( ! current_user_can( CAB_CAP ) ) {
			wp_die( 'Not allowed.' );
		}
		$id  = (int) ( $_POST['id'] ?? 0 );
		$to  = sanitize_key( $_POST['to'] ?? '' );
		$msg = '';
		if ( 'purge_tests' === $to ) {
			check_admin_referer( 'cab_action_purge' );
			$msg = CAB_Repo::delete_tests() . ' test bookings deleted.';
		} else {
			check_admin_referer( 'cab_action_' . $id );
			$r       = CAB_Repo::find( $id );
			$allowed = array(
				'pending'   => array( 'confirmed', 'cancelled' ),
				'confirmed' => array( 'cancelled', 'completed' ),
			);
			if ( $r && in_array( $to, $allowed[ $r['status'] ] ?? array(), true ) ) {
				CAB_Repo::set_status( $id, $to );
				$r = CAB_Repo::find( $id );
				$s = CAB_Settings::get();
				if ( in_array( $to, array( 'confirmed', 'cancelled' ), true ) ) {
					$sent = CAB_Mailer::guest_status( $r, $s );
					$msg  = 'Booking ' . $r['ref'] . ' ' . $to . '. ' . ( $sent ? 'The guest was emailed.' : 'The email could NOT be sent: please contact the guest.' );
				} else {
					$msg = 'Booking ' . $r['ref'] . ' marked ' . $to . '.';
				}
			} else {
				$msg = 'That change is not possible for this booking.';
			}
		}
		set_transient( 'cab_notice_' . get_current_user_id(), $msg, 60 );
		wp_safe_redirect( wp_get_referer() ?: admin_url( 'admin.php?page=cab-reservations' ) );
		exit;
	}

	private static function notice(): void {
		$key = 'cab_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}

	public static function handle_settings(): void {
		if ( ! current_user_can( CAB_CAP ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'cab_settings' );
		$wanted = sanitize_key( $_POST['cab']['status'] ?? '' );
		$saved  = CAB_Settings::save( wp_unslash( $_POST['cab'] ?? array() ) );
		$msg    = 'Settings saved.';
		if ( 'live' === $wanted && 'live' !== $saved['status'] ) {
			$msg .= ' Booking stays in TEST until everything listed under "Still needed" is done.';
		}
		set_transient( 'cab_notice_' . get_current_user_id(), $msg, 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=cab-settings' ) );
		exit;
	}

	private static function field( string $label, string $html, string $help = '' ): void {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $html . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore
	}

	public static function page_settings(): void {
		if ( ! current_user_can( CAB_CAP ) ) {
			wp_die( 'Not allowed.' );
		}
		$s       = CAB_Settings::get();
		$missing = CAB_Settings::missing( $s );
		$num     = fn( $k, $min = 0 ) => '<input type="number" min="' . (int) $min . '" name="cab[' . esc_attr( $k ) . ']" value="' . esc_attr( (string) $s[ $k ] ) . '" class="small-text">';
		$text    = fn( $k, $class = 'regular-text' ) => '<input type="text" name="cab[' . esc_attr( $k ) . ']" value="' . esc_attr( (string) $s[ $k ] ) . '" class="' . esc_attr( $class ) . '">';
		$check   = fn( $k, $label ) => '<label><input type="checkbox" name="cab[' . esc_attr( $k ) . ']" value="1"' . checked( (int) $s[ $k ], 1, false ) . '> ' . esc_html( $label ) . '</label>';

		echo '<div class="wrap"><h1>Booking settings</h1>';
		self::notice();
		if ( $missing ) {
			echo '<div class="notice notice-warning"><p><strong>Still needed before booking can go live:</strong></p><ul style="list-style:disc;margin-left:20px">';
			foreach ( $missing as $m ) {
				echo '<li>' . esc_html( $m ) . '</li>';
			}
			echo '</ul></div>';
		}
		$preview = add_query_arg( 'cab_preview', CAB_Settings::preview_key(), CAB_Mailer::reserve_url( 'pt' ) ) . '#reserve';
		echo '<p>Private test link (works while status is Test; bookings made with it are marked TEST): <code>' . esc_html( $preview ) . '</code></p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cab_settings">';
		wp_nonce_field( 'cab_settings' );
		echo '<h2>Status</h2><table class="form-table">';
		$status = '';
		foreach ( array( 'off' => 'Off: closed for everyone', 'test' => 'Test: closed to the public; staff and the private test link can try it (bookings marked TEST)', 'live' => 'Live: open to the public' ) as $k => $label ) {
			$status .= '<label style="display:block;margin-bottom:6px"><input type="radio" name="cab[status]" value="' . esc_attr( $k ) . '"' . checked( $s['status'], $k, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		self::field( 'Online booking', $status );
		$mode  = '<label style="display:block"><input type="radio" name="cab[mode]" value="request"' . checked( $s['mode'], 'request', false ) . '> Staff confirm each booking (guests see "Request a table")</label>';
		$mode .= '<label style="display:block"><input type="radio" name="cab[mode]" value="instant"' . checked( $s['mode'], 'instant', false ) . '> Confirm instantly when there is room (guests see "Confirm reservation")</label>';
		self::field( 'Confirmation', $mode );
		self::field( 'Rules confirmed', $check( 'rules_confirmed', 'The café has confirmed the rules on this page are its real rules.' ), 'Required before Live. Until then, any values here are for testing only.' );
		echo '</table>';

		echo '<h2>When guests can book</h2><p>Seating start times per day, in Lisbon time. Example: <code>12:00-14:30, 19:00-21:30</code> means tables can start every interval from 12:00 to 14:30 and from 19:00 to 21:30. Leave a day empty when there is no booking that day.</p><table class="form-table">';
		$names = array( 'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday' );
		foreach ( $names as $k => $label ) {
			self::field( $label, '<input type="text" name="cab[hours][' . esc_attr( $k ) . ']" value="' . esc_attr( $s['hours'][ $k ] ) . '" class="regular-text" placeholder="12:00-14:30, 19:00-21:30">' );
		}
		self::field( 'Interval', $num( 'interval', 5 ) . ' minutes between seating times' );
		self::field( 'Table held for', $num( 'duration' ) . ' minutes' );
		self::field( 'Notice needed', $num( 'lead_minutes' ) . ' minutes before the seating time' );
		self::field( 'Book up to', $num( 'advance_days' ) . ' days ahead' );
		self::field( 'Closures', '<textarea name="cab[closures]" rows="5" class="large-text code" placeholder="2026-12-25 Christmas' . "\n" . '2027-01-01..2027-01-02">' . esc_textarea( $s['closures'] ) . '</textarea>', 'One per line: a date (2026-12-25) or a range (2026-12-24..2026-12-26), optionally followed by a note.' );
		echo '</table>';

		echo '<h2>Capacity</h2><table class="form-table">';
		self::field( 'Seats', $num( 'capacity' ) . ' guests seated at the same time', 'Bookings (pending and confirmed) are counted against this for the whole time a table is held.' );
		self::field( 'Bookings per seating time', $num( 'max_parties' ), 'Optional limit on bookings starting at the same time (0 = no limit).' );
		self::field( 'Party size', 'from ' . $num( 'party_min', 1 ) . ' to ' . $num( 'party_max' ) . ' guests', 'Larger groups are asked to call.' );
		echo '</table>';

		echo '<h2>Guest details and messages</h2><table class="form-table">';
		self::field( 'Phone number', $check( 'phone_required', 'Require a phone number' ), 'Leave off unless the team needs to call guests.' );
		self::field( 'Notify staff', $text( 'notify_emails', 'large-text' ), 'Email addresses for new bookings and cancellations, separated by commas.' );
		self::field( 'Cancellation policy (PT)', '<textarea name="cab[cancel_policy_pt]" rows="3" class="large-text">' . esc_textarea( $s['cancel_policy_pt'] ) . '</textarea>', 'Shown to guests only if filled in.' );
		self::field( 'Cancellation policy (EN)', '<textarea name="cab[cancel_policy_en]" rows="3" class="large-text">' . esc_textarea( $s['cancel_policy_en'] ) . '</textarea>' );
		echo '</table>';

		echo '<h2>Order online</h2><p>Only the links filled in here are shown on the website. Use the café\'s own page on each service.</p><table class="form-table">';
		self::field( 'Uber Eats', $text( 'order_uber', 'large-text' ) );
		self::field( 'Glovo', $text( 'order_glovo', 'large-text' ) );
		self::field( 'Bolt Food', $text( 'order_bolt', 'large-text' ) );
		self::field( 'Facebook page', $text( 'order_facebook', 'large-text' ) );
		self::field( 'Phone orders', $check( 'order_phone', 'Invite guests to call to order' ) );
		echo '</table>';

		echo '<h2>Restaurant details used in messages</h2><table class="form-table">';
		self::field( 'Name', $text( 'restaurant' ) );
		self::field( 'Address', $text( 'address', 'large-text' ) );
		self::field( 'Phone (shown)', $text( 'phone' ) );
		self::field( 'Phone (international)', $text( 'phone_e164' ) );
		echo '</table>';

		submit_button( 'Save settings' );
		echo '</form></div>';
	}
}
