<?php
if ( ! defined('ABSPATH') ) exit;

/** Einheitliche deutsche Bezeichnungen für Statuswerte und Zeitangaben in allen Ansichten. */
class TB_Labels {
    const STATUS = [
        // Buchungen
        'confirmed' => 'Bestätigt', 'pending' => 'Vorläufig', 'cancelled' => 'Storniert', 'completed' => 'Abgeschlossen', 'no_show' => 'Nicht erschienen', 'waitlist' => 'Warteliste',
        // Zahlung / Beiträge
        'paid' => 'Bezahlt', 'unpaid' => 'Offen', 'open' => 'Offen', 'free' => 'Kostenlos', 'refunded' => 'Erstattet', 'partial' => 'Teilweise bezahlt', 'waived' => 'Erlassen', 'failed' => 'Fehlgeschlagen', 'returned' => 'Rücklastschrift',
        // Mitglieder
        'active' => 'Aktiv', 'inactive' => 'Ausgetreten', 'passive' => 'Passiv',
        // Rundmails
        'draft' => 'Entwurf', 'sending' => 'Wird gesendet', 'sent' => 'Gesendet', 'done' => 'Gesendet', 'error' => 'Fehler', 'queued' => 'Wartet',
    ];

    public static function status( $s ) { $s = (string) $s; return self::STATUS[ $s ] ?? ( $s === '' ? '—' : ucfirst( str_replace( '_', ' ', $s ) ) ); }

    /** Uhrzeit ohne Sekunden: „09:00“. */
    public static function time( $t ) { return $t ? substr( (string) $t, 0, 5 ) : ''; }

    /** Zeitspanne: „09:00–23:30 Uhr“. */
    public static function span( $from, $to ) { return self::time( $from ) . '–' . self::time( $to ) . ' Uhr'; }
}
