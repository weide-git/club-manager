<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Auszahlungen als SEPA-Überweisungsdatei (Modul „payouts“, Standard aus).
 * Für Erstattungen, Auslagenersatz, Aufwandsentschädigungen u. Ä.: Posten erfassen (Mitglied oder freier Empfänger),
 * offene Posten auswählen und eine pain.001-Datei erzeugen, die im Online-Banking hochgeladen wird.
 * Die Freigabe (TAN) bleibt immer bei der Bank. Fremde IBANs werden verschlüsselt gespeichert.
 * Das eigene Vereinskonto stammt aus den SEPA-Einstellungen (IBAN, BIC, Name des Vereins).
 */
class TB_Payouts {

    public static function active() { return TB_Modules::enabled( 'payouts' ); }
    public static function can()    { return self::active() && ( current_user_can( 'administrator' ) || ( class_exists( 'TB_Roles' ) && TB_Roles::user_can( 'tb_manage_finance' ) ) ); }
    private static function t() { global $wpdb; return $wpdb->prefix . 'tb_payouts'; }

    public static function init() { add_action( 'admin_post_tb_payout', [ __CLASS__, 'handle' ] ); }

    public static function rows( $status ) {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t() . " WHERE status = %s ORDER BY " . ( $status === 'open' ? 'id' : 'exported_at DESC, id' ) . " LIMIT 300", $status ) );
    }

    /** Empfänger-Angaben eines Postens: [ name, iban, bic ] (Mitglied: aus der Mitgliederkartei, sonst entschlüsselt). */
    public static function payee( $r ) {
        $iban = ''; $bic = ''; $name = (string) $r->payee_name;
        if ( (int) $r->member_id ) {
            $m = TB_Members::get( (int) $r->member_id );
            if ( $m ) { $m = TB_Security::decrypt_member( $m ); $iban = (string) ( $m->iban ?? '' ); $bic = (string) ( $m->bic ?? '' ); $name = trim( (string) ( $m->account_holder ?? '' ) ) ?: trim( $m->first_name . ' ' . $m->last_name ); }
        } elseif ( ! empty( $r->iban ) ) { $iban = TB_Security::decrypt( (string) $r->iban ); $bic = (string) $r->bic; }
        return [ $name, strtoupper( preg_replace( '/\s+/', '', $iban ) ), strtoupper( preg_replace( '/\s+/', '', $bic ) ) ];
    }

    public static function club_problems() {
        $p = [];
        if ( trim( (string) TB_Database::get_setting( 'sepa_creditor_name', '' ) ) === '' ) $p[] = 'Name des Vereins';
        $i = preg_replace( '/\s+/', '', (string) TB_Database::get_setting( 'sepa_creditor_iban', '' ) );
        if ( $i === '' || ! TB_Security::validate_iban( $i ) ) $p[] = 'IBAN des Vereinskontos';
        return $p;
    }

    private static function back( array $a = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-payouts' ], $a ), admin_url( 'admin.php' ) ) ); exit; }

    public static function handle() {
        check_admin_referer( 'tb_payout' );
        if ( ! self::can() ) wp_die( 'Keine Berechtigung' );
        global $wpdb; $t = self::t(); $op = sanitize_key( $_POST['op'] ?? '' ); $id = absint( $_POST['id'] ?? 0 );

        if ( $op === 'add' ) {
            $mid = absint( $_POST['member_id'] ?? 0 ); $name = trim( sanitize_text_field( wp_unslash( $_POST['payee_name'] ?? '' ) ) );
            $iban = strtoupper( preg_replace( '/\s+/', '', (string) wp_unslash( $_POST['iban'] ?? '' ) ) ); $bic = strtoupper( preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $_POST['bic'] ?? '' ) ) ) );
            $amount = round( (float) str_replace( ',', '.', preg_replace( '/[^0-9,.\-]/', '', (string) wp_unslash( $_POST['amount'] ?? '' ) ) ), 2 );
            $purpose = trim( sanitize_text_field( wp_unslash( $_POST['purpose'] ?? '' ) ) );
            if ( $amount <= 0 || $amount > 999999.99 ) self::back( [ 'err' => rawurlencode( 'Bitte einen Betrag größer 0 eintragen.' ) ] );
            if ( $purpose === '' ) self::back( [ 'err' => rawurlencode( 'Bitte einen Verwendungszweck eintragen.' ) ] );
            $d = [ 'amount' => $amount, 'purpose' => mb_substr( $purpose, 0, 140 ), 'status' => 'open', 'created_at' => current_time( 'mysql' ) ];
            if ( $mid ) {
                $m = TB_Members::get( $mid ); if ( ! $m ) self::back( [ 'err' => rawurlencode( 'Mitglied nicht gefunden.' ) ] );
                $d += [ 'member_id' => $mid, 'payee_name' => trim( $m->first_name . ' ' . $m->last_name ) ];
            } else {
                if ( $name === '' ) self::back( [ 'err' => rawurlencode( 'Bitte ein Mitglied wählen oder einen Empfängernamen eintragen.' ) ] );
                if ( ! TB_Security::validate_iban( $iban ) ) self::back( [ 'err' => rawurlencode( 'Die IBAN des Empfängers ist ungültig.' ) ] );
                $d += [ 'member_id' => null, 'payee_name' => mb_substr( $name, 0, 140 ), 'iban' => TB_Security::encrypt( $iban ), 'bic' => mb_substr( $bic, 0, 11 ) ];
            }
            $wpdb->insert( $t, $d );
            TB_Audit::log( 'create', 'payout', (int) $wpdb->insert_id, $d['payee_name'], [ 'Betrag' => $amount, 'Zweck' => $d['purpose'] ] );
            self::back( [ 'ok' => 1 ] );
        }
        if ( $op === 'delete' && $id ) { $wpdb->delete( $t, [ 'id' => $id, 'status' => 'open' ] ); self::back( [ 'ok' => 1 ] ); }
        if ( $op === 'reopen' && $id ) { $wpdb->update( $t, [ 'status' => 'open', 'batch_id' => '', 'exported_at' => null ], [ 'id' => $id ] ); self::back( [ 'ok' => 1 ] ); }

        if ( $op === 'export' ) {
            $ids = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ) ) ) );
            if ( ! $ids ) self::back( [ 'err' => rawurlencode( 'Bitte mindestens einen Posten auswählen.' ) ] );
            if ( $p = self::club_problems() ) self::back( [ 'err' => rawurlencode( 'Unter Einstellungen → Zahlung (SEPA) fehlt noch: ' . implode( ', ', $p ) . '.' ) ] );
            $date = sanitize_text_field( wp_unslash( $_POST['exec_date'] ?? '' ) ); if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || $date < current_time( 'Y-m-d' ) ) $date = date( 'Y-m-d', strtotime( '+1 day', current_time( 'timestamp' ) ) );
            $in = implode( ',', $ids );
            $rows = (array) $wpdb->get_results( "SELECT * FROM {$t} WHERE status = 'open' AND id IN ({$in}) ORDER BY id" );
            $tx = []; $bad = [];
            foreach ( $rows as $r ) {
                [ $nm, $iban, $bic ] = self::payee( $r );
                if ( $iban === '' || ! TB_Security::validate_iban( $iban ) ) { $bad[] = $r->payee_name; continue; }
                $tx[] = [ 'id' => (int) $r->id, 'name' => $nm, 'iban' => $iban, 'bic' => $bic, 'amount' => (float) $r->amount, 'purpose' => (string) $r->purpose ];
            }
            if ( $bad ) self::back( [ 'err' => rawurlencode( 'Keine gültige IBAN hinterlegt für: ' . implode( ', ', array_unique( $bad ) ) . '. Bitte IBAN ergänzen oder den Posten löschen.' ) ] );
            if ( ! $tx ) self::back( [ 'err' => rawurlencode( 'Es gibt nichts zu exportieren.' ) ] );
            $batch = 'TB-UE-' . current_time( 'YmdHis' );
            $xml = self::build_xml( $tx, $batch, $date );
            $wpdb->query( "UPDATE {$t} SET status = 'exported', batch_id = '" . esc_sql( $batch ) . "', exported_at = '" . esc_sql( current_time( 'mysql' ) ) . "' WHERE id IN (" . implode( ',', array_column( $tx, 'id' ) ) . ")" );
            TB_Audit::log( 'export', 'payout', 0, $batch, [ 'Posten' => count( $tx ), 'Summe' => array_sum( array_column( $tx, 'amount' ) ), 'Ausführung' => $date ] );
            nocache_headers();
            header( 'Content-Type: application/xml; charset=UTF-8' );
            header( 'Content-Disposition: attachment; filename="sepa-ueberweisung-' . $batch . '.xml"' );
            echo $xml; exit;
        }
        self::back();
    }

    /** pain.001-Datei: Format passend zur Lastschrift-Einstellung (001.08 → pain.001.001.09, 003.02 → pain.001.003.03). */
    public static function build_xml( array $tx, $msg_id, $date ) {
        $name = TB_Database::get_setting( 'sepa_creditor_name', get_bloginfo( 'name' ) );
        $iban = preg_replace( '/\s+/', '', (string) TB_Database::get_setting( 'sepa_creditor_iban', '' ) );
        $bic  = TB_Database::get_setting( 'sepa_creditor_bic', '' );
        $new  = TB_Members::sepa_format() === '001.08';
        $agent = function ( $b ) use ( $new ) {
            $b = strtoupper( preg_replace( '/\s+/', '', (string) $b ) );
            if ( $new ) return '<FinInstnId>' . ( $b !== '' ? '<BICFI>' . htmlspecialchars( $b ) . '</BICFI>' : '<Othr><Id>NOTPROVIDED</Id></Othr>' ) . '</FinInstnId>';
            return '<FinInstnId><BIC>' . htmlspecialchars( $b !== '' ? $b : 'NOTPROVIDED' ) . '</BIC></FinInstnId>';
        };
        $n = count( $tx ); $sum = number_format( array_sum( array_column( $tx, 'amount' ) ), 2, '.', '' ); $nm = htmlspecialchars( TB_Security::sepa_text( $name ) );
        $x  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $x .= '<Document xmlns="urn:iso:std:iso:20022:tech:xsd:pain.001.' . ( $new ? '001.09' : '003.03' ) . '">' . "\n<CstmrCdtTrfInitn><GrpHdr>\n";
        $x .= "<MsgId>{$msg_id}</MsgId><CreDtTm>" . date( 'Y-m-d\TH:i:s' ) . "</CreDtTm><NbOfTxs>{$n}</NbOfTxs><CtrlSum>{$sum}</CtrlSum><InitgPty><Nm>{$nm}</Nm></InitgPty></GrpHdr>\n";
        $x .= "<PmtInf><PmtInfId>{$msg_id}-1</PmtInfId><PmtMtd>TRF</PmtMtd><BtchBookg>true</BtchBookg><NbOfTxs>{$n}</NbOfTxs><CtrlSum>{$sum}</CtrlSum>\n";
        $x .= "<PmtTpInf><SvcLvl><Cd>SEPA</Cd></SvcLvl></PmtTpInf>\n";
        $x .= $new ? "<ReqdExctnDt><Dt>{$date}</Dt></ReqdExctnDt>\n" : "<ReqdExctnDt>{$date}</ReqdExctnDt>\n";
        $x .= "<Dbtr><Nm>{$nm}</Nm></Dbtr><DbtrAcct><Id><IBAN>" . htmlspecialchars( $iban ) . "</IBAN></Id></DbtrAcct><DbtrAgt>" . $agent( $bic ) . "</DbtrAgt><ChrgBr>SLEV</ChrgBr>\n";
        foreach ( $tx as $r ) {
            $x .= "<CdtTrfTxInf><PmtId><EndToEndId>" . htmlspecialchars( substr( 'TB-UE-' . $r['id'], 0, 35 ) ) . "</EndToEndId></PmtId>"
                . '<Amt><InstdAmt Ccy="EUR">' . number_format( $r['amount'], 2, '.', '' ) . "</InstdAmt></Amt>"
                . ( $r['bic'] !== '' ? '<CdtrAgt>' . $agent( $r['bic'] ) . '</CdtrAgt>' : '' )
                . '<Cdtr><Nm>' . htmlspecialchars( TB_Security::sepa_text( $r['name'], 70 ) ) . '</Nm></Cdtr><CdtrAcct><Id><IBAN>' . htmlspecialchars( $r['iban'] ) . '</IBAN></Id></CdtrAcct>'
                . '<RmtInf><Ustrd>' . htmlspecialchars( TB_Security::sepa_text( $r['purpose'], 140 ) ) . "</Ustrd></RmtInf></CdtTrfTxInf>\n";
        }
        return $x . "</PmtInf></CstmrCdtTrfInitn></Document>\n";
    }
}
