<?php
/**
 * Emails (through wp_mail, i.e. whatever mail service the site has configured) and calendar files.
 * Callers only tell guests an email was sent when wp_mail() accepted it.
 */

defined( 'ABSPATH' ) || exit;

class CAB_Mailer {

	public static function date_label( string $ymd, string $lang ): string {
		$d      = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, new DateTimeZone( CAB_TZ ) );
		$dow    = (int) $d->format( 'N' ) - 1;
		$month  = (int) $d->format( 'n' ) - 1;
		$pt_dow = array( 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado', 'domingo' );
		$pt_mon = array( 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro' );
		$en_dow = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
		$en_mon = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
		if ( 'en' === $lang ) {
			return sprintf( '%s %d %s %s', $en_dow[ $dow ], (int) $d->format( 'j' ), $en_mon[ $month ], $d->format( 'Y' ) );
		}
		return sprintf( '%s, %d de %s de %s', $pt_dow[ $dow ], (int) $d->format( 'j' ), $pt_mon[ $month ], $d->format( 'Y' ) );
	}

	/** Page that holds the booking app (the homepage unless the site says otherwise through cab_reserve_url). */
	public static function reserve_url( string $lang ): string {
		$base = function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' );
		return (string) apply_filters( 'cab_reserve_url', $base, $lang );
	}

	public static function manage_url( array $r ): string {
		$base = self::reserve_url( (string) $r['lang'] );
		return add_query_arg(
			array(
				'cab_ref' => $r['ref'],
				'cab_t'   => CAB_Repo::token( $r['ref'] ),
			),
			$base
		) . '#reserve';
	}

	public static function ics_url( array $r ): string {
		return add_query_arg(
			array(
				'cab_ics' => $r['ref'],
				't'       => CAB_Repo::token( $r['ref'] ),
			),
			home_url( '/' )
		);
	}

	private static function send( $to, string $subject, string $body ): bool {
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		return (bool) wp_mail( $to, $subject, $body, $headers );
	}

	private static function prefix( array $r ): string {
		return ! empty( $r['is_test'] ) ? '[TEST] ' : '';
	}

	/** Guest email for a new booking (pending request or confirmed). */
	public static function guest_new( array $r, array $s ): bool {
		$en      = 'en' === $r['lang'];
		$pending = 'pending' === $r['status'];
		$subject = self::prefix( $r ) . ( $en
			? ( $pending ? 'Table request received' : 'Table confirmed' )
			: ( $pending ? 'Pedido de reserva recebido' : 'Reserva confirmada' ) ) . ' – ' . $s['restaurant'] . ' (' . $r['ref'] . ')';
		return self::send( $r['email'], $subject, self::guest_body( $r, $s, $pending ? 'pending' : 'confirmed' ) );
	}

	/** Guest email after staff confirm or cancel, or after the guest cancels. */
	public static function guest_status( array $r, array $s ): bool {
		$en    = 'en' === $r['lang'];
		$map   = array(
			'confirmed' => $en ? 'Table confirmed' : 'Reserva confirmada',
			'cancelled' => $en ? 'Booking cancelled' : 'Reserva cancelada',
		);
		if ( ! isset( $map[ $r['status'] ] ) ) {
			return false;
		}
		$subject = self::prefix( $r ) . $map[ $r['status'] ] . ' – ' . $s['restaurant'] . ' (' . $r['ref'] . ')';
		return self::send( $r['email'], $subject, self::guest_body( $r, $s, $r['status'] ) );
	}

	private static function guest_body( array $r, array $s, string $kind ): string {
		$en    = 'en' === $r['lang'];
		$lines = array();
		if ( ! empty( $r['is_test'] ) ) {
			$lines[] = $en ? 'TEST BOOKING – this is not a real reservation.' : 'RESERVA DE TESTE – isto não é uma reserva real.';
			$lines[] = '';
		}
		$lines[] = ( $en ? 'Hello ' : 'Olá ' ) . $r['name'] . ',';
		$lines[] = '';
		if ( 'pending' === $kind ) {
			$lines[] = $en ? 'Thank you. We have received your table request. It is not confirmed yet: we will email you as soon as the team confirms it.' : 'Obrigado. Recebemos o seu pedido de reserva. Ainda não está confirmado: enviamos-lhe um email assim que a equipa o confirmar.';
		} elseif ( 'confirmed' === $kind ) {
			$lines[] = $en ? 'Your table is confirmed. We look forward to welcoming you.' : 'A sua mesa está confirmada. Esperamos por si.';
		} else {
			$lines[] = $en ? 'Your booking has been cancelled.' : 'A sua reserva foi cancelada.';
		}
		$lines[] = '';
		$lines[] = ( $en ? 'Reference: ' : 'Referência: ' ) . $r['ref'];
		$lines[] = ( $en ? 'Date: ' : 'Data: ' ) . self::date_label( $r['local_date'], $r['lang'] );
		$lines[] = ( $en ? 'Time: ' : 'Hora: ' ) . $r['local_time'] . ( $en ? ' (Lisbon time)' : ' (hora de Lisboa)' );
		$lines[] = ( $en ? 'Guests: ' : 'Pessoas: ' ) . $r['party'];
		$lines[] = $s['restaurant'] . ', ' . $s['address'];
		$lines[] = '';
		if ( 'cancelled' !== $kind ) {
			if ( 'confirmed' === $kind ) {
				$lines[] = ( $en ? 'Add to your calendar: ' : 'Adicionar ao calendário: ' ) . self::ics_url( $r );
			}
			$lines[] = ( $en ? 'See or cancel your booking: ' : 'Ver ou cancelar a reserva: ' ) . self::manage_url( $r );
			$policy  = $en ? $s['cancel_policy_en'] : $s['cancel_policy_pt'];
			if ( '' !== trim( $policy ) ) {
				$lines[] = '';
				$lines[] = $policy;
			}
		}
		$lines[] = '';
		$lines[] = ( $en ? 'Questions? Call us on ' : 'Dúvidas? Ligue-nos: ' ) . $s['phone'];
		$lines[] = $s['restaurant'];
		return implode( "\n", $lines );
	}

	/** Staff notification. Returns false when no recipient is configured or the mail service refused it. */
	public static function staff( array $r, array $s, string $event ): bool {
		$to = CAB_Settings::notify_list( $s );
		if ( empty( $to ) ) {
			return false;
		}
		$label   = 'cancelled' === $event ? 'Reserva cancelada pelo cliente' : ( 'pending' === $r['status'] ? 'Novo pedido de reserva (confirmar)' : 'Nova reserva confirmada' );
		$subject = self::prefix( $r ) . $label . ': ' . $r['local_date'] . ' ' . $r['local_time'] . ', ' . $r['party'] . ' pessoas (' . $r['ref'] . ')';
		$body    = implode(
			"\n",
			array(
				$label,
				'',
				'Referência: ' . $r['ref'],
				'Data: ' . self::date_label( $r['local_date'], 'pt' ) . ' às ' . $r['local_time'],
				'Pessoas: ' . $r['party'],
				'Nome: ' . $r['name'],
				'Email: ' . $r['email'],
				'Telefone: ' . ( '' !== $r['phone'] ? $r['phone'] : '—' ),
				'Pedidos especiais: ' . ( '' !== (string) $r['requests'] ? $r['requests'] : '—' ),
				'Idioma: ' . strtoupper( $r['lang'] ),
				'',
				'Gerir reservas: ' . admin_url( 'admin.php?page=cab-reservations' ),
			)
		);
		return self::send( $to, $subject, $body );
	}

	/** iCalendar file with the Europe/Lisbon time zone definition. */
	public static function ics( array $r, array $s ): string {
		$tz    = new DateTimeZone( CAB_TZ );
		$start = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $r['local_date'] . ' ' . $r['local_time'], $tz );
		$end   = ( new DateTimeImmutable( $r['end_utc'], new DateTimeZone( 'UTC' ) ) )->setTimezone( $tz );
		$esc   = fn( $t ) => str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), $t );
		$host  = wp_parse_url( home_url(), PHP_URL_HOST );
		$title = ( 'en' === $r['lang'] ? 'Table at ' : 'Mesa no ' ) . $s['restaurant'] . ' (' . $r['party'] . ')';
		$lines = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Cafe Anatolia//Booking//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VTIMEZONE',
			'TZID:Europe/Lisbon',
			'BEGIN:DAYLIGHT',
			'TZOFFSETFROM:+0000',
			'TZOFFSETTO:+0100',
			'TZNAME:WEST',
			'DTSTART:19700329T010000',
			'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU',
			'END:DAYLIGHT',
			'BEGIN:STANDARD',
			'TZOFFSETFROM:+0100',
			'TZOFFSETTO:+0000',
			'TZNAME:WET',
			'DTSTART:19701025T020000',
			'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU',
			'END:STANDARD',
			'END:VTIMEZONE',
			'BEGIN:VEVENT',
			'UID:' . $r['ref'] . '@' . $host,
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			'DTSTART;TZID=Europe/Lisbon:' . $start->format( 'Ymd\THis' ),
			'DTEND;TZID=Europe/Lisbon:' . $end->format( 'Ymd\THis' ),
			'SUMMARY:' . $esc( $title ),
			'LOCATION:' . $esc( $s['restaurant'] . ', ' . $s['address'] ),
			'DESCRIPTION:' . $esc( ( 'en' === $r['lang'] ? 'Reference ' : 'Referência ' ) . $r['ref'] . '. ' . $s['phone'] ),
			'END:VEVENT',
			'END:VCALENDAR',
		);
		return implode( "\r\n", $lines ) . "\r\n";
	}
}
