<?php
/**
 * Availability, calculated in the restaurant's time zone (Europe/Lisbon, DST-aware via PHP's tz database).
 * Rules: seating times per weekday, closures, lead time, advance window, party limits,
 * reservation duration, capacity (peak guests seated at once) and optional max parties per seating time.
 */

defined( 'ABSPATH' ) || exit;

class CAB_Availability {

	private array $s;
	private DateTimeZone $tz;
	private DateTimeImmutable $now;
	private bool $include_test;

	public function __construct( array $settings, ?DateTimeImmutable $now = null ) {
		$this->s            = $settings;
		$this->tz           = new DateTimeZone( CAB_TZ );
		$this->now          = ( $now ?? new DateTimeImmutable( 'now' ) )->setTimezone( $this->tz );
		$this->include_test = 'live' !== $settings['status'];
	}

	public function today(): string {
		return $this->now->format( 'Y-m-d' );
	}

	public function last_bookable_day(): string {
		return $this->now->modify( '+' . (int) $this->s['advance_days'] . ' days' )->format( 'Y-m-d' );
	}

	/** Seating start times ("H:i") configured for a date, before lead time and capacity. */
	public function candidate_times( string $ymd ): array {
		$day   = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, $this->tz );
		$key   = CAB_Settings::DAYS[ (int) $day->format( 'N' ) - 1 ];
		$step  = max( 5, (int) $this->s['interval'] );
		$times = array();
		foreach ( CAB_Settings::parse_ranges( $this->s['hours'][ $key ] ?? '' ) as $range ) {
			for ( $m = $range[0]; $m <= $range[1]; $m += $step ) {
				$times[] = sprintf( '%02d:%02d', intdiv( $m, 60 ), $m % 60 );
			}
		}
		return array_values( array_unique( $times ) );
	}

	/** Local date + time -> UTC timestamp. DST gaps/overlaps are resolved by PHP's tz rules. */
	public function to_ts( string $ymd, string $hm ): int {
		return DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $ymd . ' ' . $hm, $this->tz )->getTimestamp();
	}

	private function duration_s(): int {
		return max( 1, (int) $this->s['duration'] ) * 60;
	}

	/** Why a date cannot be booked at all, or '' when it can be checked further. */
	private function date_block( string $ymd ): string {
		if ( $ymd < $this->today() ) {
			return 'past';
		}
		if ( $ymd > $this->last_bookable_day() ) {
			return 'out_of_window';
		}
		if ( null !== CAB_Settings::closure_for( $this->s, $ymd ) || empty( $this->candidate_times( $ymd ) ) ) {
			return 'closed';
		}
		return '';
	}

	/** Does a party fit at a start time, given active reservations? */
	private function fits( int $start, int $party, array $reservations ): bool {
		$end    = $start + $this->duration_s();
		$cap    = (int) $this->s['capacity'];
		$points = array( $start );
		$same   = 0;
		foreach ( $reservations as $r ) {
			if ( $r['s'] < $end && $r['e'] > $start ) {
				if ( $r['s'] > $start ) {
					$points[] = $r['s'];
				}
				if ( $r['s'] === $start ) {
					++$same;
				}
			}
		}
		if ( (int) $this->s['max_parties'] > 0 && $same >= (int) $this->s['max_parties'] ) {
			return false;
		}
		foreach ( $points as $p ) {
			$load = $party;
			foreach ( $reservations as $r ) {
				if ( $r['s'] <= $p && $r['e'] > $p ) {
					$load += $r['party'];
				}
			}
			if ( $load > $cap ) {
				return false;
			}
		}
		return true;
	}

	private function reservations_for_day( string $ymd ): array {
		$from = $this->to_ts( $ymd, '00:00' ) - DAY_IN_SECONDS;
		$to   = $this->to_ts( $ymd, '00:00' ) + 2 * DAY_IN_SECONDS;
		return CAB_Repo::active_between( $from, $to, $this->include_test );
	}

	private function party_ok( int $party ): bool {
		return $party >= (int) $this->s['party_min'] && $party <= (int) $this->s['party_max'];
	}

	/** Available seating times for a date (only the ones a guest can pick). */
	public function slots( string $ymd, int $party, ?array $reservations = null ): array {
		if ( '' !== $this->date_block( $ymd ) || ! $this->party_ok( $party ) ) {
			return array();
		}
		$reservations = $reservations ?? $this->reservations_for_day( $ymd );
		$earliest     = $this->now->getTimestamp() + (int) $this->s['lead_minutes'] * 60;
		$out          = array();
		foreach ( $this->candidate_times( $ymd ) as $hm ) {
			$ts = $this->to_ts( $ymd, $hm );
			if ( $ts < $earliest ) {
				continue;
			}
			if ( $this->fits( $ts, $party, $reservations ) ) {
				$out[] = $hm;
			}
		}
		return $out;
	}

	public function day_status( string $ymd, int $party, ?array $reservations = null ): string {
		$block = $this->date_block( $ymd );
		if ( '' !== $block ) {
			return $block;
		}
		if ( ! $this->party_ok( $party ) ) {
			return 'party';
		}
		$earliest = $this->now->getTimestamp() + (int) $this->s['lead_minutes'] * 60;
		$any_time = false;
		foreach ( $this->candidate_times( $ymd ) as $hm ) {
			if ( $this->to_ts( $ymd, $hm ) >= $earliest ) {
				$any_time = true;
				break;
			}
		}
		if ( ! $any_time ) {
			return 'too_soon';
		}
		return empty( $this->slots( $ymd, $party, $reservations ) ) ? 'full' : 'available';
	}

	/** Status of every day of a month ("Y-m"). */
	public function month( string $ym, int $party ): array {
		$first = DateTimeImmutable::createFromFormat( '!Y-m-d', $ym . '-01', $this->tz );
		$days  = (int) $first->format( 't' );
		$from  = $first->getTimestamp() - DAY_IN_SECONDS;
		$to    = $first->modify( '+1 month' )->getTimestamp() + DAY_IN_SECONDS;
		$res   = CAB_Repo::active_between( $from, $to, $this->include_test );
		$out   = array();
		for ( $d = 1; $d <= $days; $d++ ) {
			$ymd         = sprintf( '%s-%02d', $ym, $d );
			$out[ $ymd ] = $this->day_status( $ymd, $party, $res );
		}
		return $out;
	}

	/** Up to $limit nearby dates with availability (forward first, then backward, never in the past). */
	public function nearby( string $ymd, int $party, int $limit = 3 ): array {
		$found = array();
		$base  = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, $this->tz );
		for ( $i = 1; $i <= 14 && count( $found ) < $limit; $i++ ) {
			foreach ( array( $i, -$i ) as $offset ) {
				$cand = $base->modify( ( $offset > 0 ? '+' : '' ) . $offset . ' days' )->format( 'Y-m-d' );
				if ( count( $found ) < $limit && 'available' === $this->day_status( $cand, $party ) ) {
					$found[] = $cand;
				}
			}
		}
		sort( $found );
		return $found;
	}

	/** Server-side check of a requested booking. Returns 'ok' or a reason code. */
	public function check( string $ymd, string $hm, int $party ): string {
		$block = $this->date_block( $ymd );
		if ( '' !== $block ) {
			return $block;
		}
		if ( ! $this->party_ok( $party ) ) {
			return 'party';
		}
		if ( ! in_array( $hm, $this->candidate_times( $ymd ), true ) ) {
			return 'not_a_slot';
		}
		if ( $this->to_ts( $ymd, $hm ) < $this->now->getTimestamp() + (int) $this->s['lead_minutes'] * 60 ) {
			return 'too_soon';
		}
		return $this->fits( $this->to_ts( $ymd, $hm ), $party, $this->reservations_for_day( $ymd ) ) ? 'ok' : 'full';
	}

	public function end_ts( int $start ): int {
		return $start + $this->duration_s();
	}
}
