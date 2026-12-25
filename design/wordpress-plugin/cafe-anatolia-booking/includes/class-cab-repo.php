<?php
/**
 * Reservation storage (one database table) and the secure guest token.
 */

defined( 'ABSPATH' ) || exit;

class CAB_Repo {

	const ACTIVE = array( 'pending', 'confirmed' );

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'cab_reservations';
	}

	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ref varchar(12) NOT NULL,
			status varchar(12) NOT NULL DEFAULT 'pending',
			is_test tinyint(1) NOT NULL DEFAULT 0,
			party smallint(5) unsigned NOT NULL,
			start_utc datetime NOT NULL,
			end_utc datetime NOT NULL,
			local_date date NOT NULL,
			local_time char(5) NOT NULL,
			name varchar(120) NOT NULL,
			email varchar(190) NOT NULL,
			phone varchar(40) NOT NULL DEFAULT '',
			requests text NULL,
			lang char(2) NOT NULL DEFAULT 'pt',
			idem_key varchar(64) NOT NULL,
			ip_hash char(64) NOT NULL DEFAULT '',
			created_utc datetime NOT NULL,
			updated_utc datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY ref (ref),
			UNIQUE KEY idem_key (idem_key),
			KEY slot (start_utc,status),
			KEY local_date (local_date)
			) {$charset};"
		);
		update_option( 'cab_db_version', CAB_DB_VERSION );

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role && ! $role->has_cap( CAB_CAP ) ) {
				$role->add_cap( CAB_CAP );
			}
		}
		CAB_Settings::preview_key();
		if ( false === get_option( CAB_Settings::OPTION ) ) {
			add_option( CAB_Settings::OPTION, CAB_Settings::defaults() );
		}
	}

	/** Active reservations overlapping [from, to) (unix seconds). */
	public static function active_between( int $from_ts, int $to_ts, bool $include_test ): array {
		global $wpdb;
		$table = self::table();
		// Times are stored as UTC strings. Convert them in PHP: MySQL's UNIX_TIMESTAMP() would apply the
		// database server's own time zone and shift every reservation.
		$sql   = $wpdb->prepare(
			"SELECT id, party, start_utc, end_utc FROM {$table}
			 WHERE status IN ('pending','confirmed') AND start_utc < %s AND end_utc > %s" . ( $include_test ? '' : ' AND is_test = 0' ),
			gmdate( 'Y-m-d H:i:s', $to_ts ),
			gmdate( 'Y-m-d H:i:s', $from_ts )
		);
		$rows = $wpdb->get_results( $sql, ARRAY_A ) ?: array();
		$utc  = new DateTimeZone( 'UTC' );
		return array_map(
			fn( $r ) => array(
				'id'    => (int) $r['id'],
				'party' => (int) $r['party'],
				's'     => ( new DateTimeImmutable( $r['start_utc'], $utc ) )->getTimestamp(),
				'e'     => ( new DateTimeImmutable( $r['end_utc'], $utc ) )->getTimestamp(),
			),
			$rows
		);
	}

	public static function find_by_ref( string $ref ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE ref = %s', $ref ), ARRAY_A );
		return $row ?: null;
	}

	public static function find_by_idem( string $key ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE idem_key = %s', $key ), ARRAY_A );
		return $row ?: null;
	}

	public static function find( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ), ARRAY_A );
		return $row ?: null;
	}

	/** An active booking for the same email and seating time (repeat submission with a new key). */
	public static function same_guest_same_slot( string $email, string $start_utc ): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE email = %s AND start_utc = %s AND status IN ('pending','confirmed')", $email, $start_utc ),
			ARRAY_A
		);
		return $row ?: null;
	}

	public static function insert( array $row ): int {
		global $wpdb;
		$now                = gmdate( 'Y-m-d H:i:s' );
		$row['ref']         = self::new_ref();
		$row['created_utc'] = $now;
		$row['updated_utc'] = $now;
		$ok                 = $wpdb->insert( self::table(), $row );
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function set_status( int $id, string $status ): bool {
		global $wpdb;
		if ( ! in_array( $status, array( 'pending', 'confirmed', 'cancelled', 'completed' ), true ) ) {
			return false;
		}
		return false !== $wpdb->update(
			self::table(),
			array(
				'status'      => $status,
				'updated_utc' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $id )
		);
	}

	public static function list( string $view, bool $show_test ): array {
		global $wpdb;
		$table = self::table();
		$where = array( '1=1' );
		$today = ( new DateTimeImmutable( 'now', new DateTimeZone( CAB_TZ ) ) )->format( 'Y-m-d' );
		switch ( $view ) {
			case 'pending':
				$where[] = "status = 'pending'";
				$where[] = $wpdb->prepare( 'local_date >= %s', $today );
				break;
			case 'today':
				$where[] = $wpdb->prepare( 'local_date = %s', $today );
				break;
			case 'past':
				$where[] = $wpdb->prepare( 'local_date < %s', $today );
				break;
			case 'all':
				break;
			default:
				$where[] = $wpdb->prepare( 'local_date >= %s', $today );
		}
		if ( ! $show_test ) {
			$where[] = 'is_test = 0';
		}
		$order = 'past' === $view ? 'DESC' : 'ASC';
		return $wpdb->get_results( "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . " ORDER BY start_utc {$order} LIMIT 500", ARRAY_A ) ?: array();
	}

	public static function delete_tests(): int {
		global $wpdb;
		return (int) $wpdb->query( 'DELETE FROM ' . self::table() . ' WHERE is_test = 1' );
	}

	/** Short, unambiguous reference such as CA-7KQ2M9. */
	private static function new_ref(): string {
		$alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
		do {
			$ref = 'CA-';
			for ( $i = 0; $i < 6; $i++ ) {
				$ref .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
			}
		} while ( self::find_by_ref( $ref ) );
		return $ref;
	}

	/** Secret token for the guest's manage/cancel link. Derived from the reference and the site's secret salt. */
	public static function token( string $ref ): string {
		return substr( hash_hmac( 'sha256', $ref . '|cab-manage', wp_salt( 'auth' ) ), 0, 32 );
	}

	public static function token_ok( string $ref, string $token ): bool {
		return '' !== $token && hash_equals( self::token( $ref ), $token );
	}
}
