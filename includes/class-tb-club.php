<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Zentrale Vereinsangaben für alle Ausdrucke und Formulare (Protokolle, Vorstandsbericht, Spenden …):
 * Vereinsname für Ausdrucke und Vereinslogo – einmal gepflegt unter Verwaltung → Einstellungen → Verein.
 * Fällt auf frühere Einzelangaben zurück (Logo und Name aus den Spenden-Einstellungen, sonst Seitenname).
 */
class TB_Club {

    public static function name() {
        foreach ( [ 'club_print_name', 'donation_org_name', 'club_name' ] as $k ) { $v = trim( (string) TB_Database::get_setting( $k, '' ) ); if ( $v !== '' ) return $v; }
        return get_bloginfo( 'name' );
    }

    public static function logo_id() {
        $id = absint( TB_Database::get_setting( 'club_logo_id', 0 ) );
        if ( ! $id ) $id = absint( TB_Database::get_setting( 'donation_logo_id', 0 ) );   // früher bei den Spenden gewählt
        return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
    }

    public static function logo_url( $size = 'medium' ) {
        $id = self::logo_id();
        return $id ? (string) wp_get_attachment_image_url( $id, $size ) : '';
    }
}
