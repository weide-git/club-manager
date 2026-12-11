<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Posteingang → WordPress-Blogbeitrag (optional, Standard AUS).
 *  - inbox_blog:    Mail aus dem Posteingang als Beitrag übernehmen (Entwurf oder Veröffentlichen per Klick, Vorschau im Editor)
 *  - inbox_blog_ai: Text per KI zu einem lesbaren Beitrag überarbeiten lassen (nur Vorschlag, wird erst nach Prüfung gespeichert)
 * Es wird nie von selbst veröffentlicht. Die KI erhält den Mailtext (ohne Bilder); Anbieter wählbar (auch eigener Server).
 */
class TB_Blogpost {

    const SYSTEM = 'Du bist Redakteur für die Website eines Sportvereins und machst aus Vereinsmails freundliche, gut lesbare Beiträge. Erfinde keine Fakten, Daten, Uhrzeiten, Orte oder Namen – verwende nur, was in der Mail steht.';

    public static function init() { add_action( 'admin_post_tb_blog', [ __CLASS__, 'handle' ] ); }

    public static function enabled()    { return class_exists( 'TB_Inbox' ) && TB_Inbox::enabled() && TB_Modules::enabled( 'inbox_blog' ); }
    public static function provider()   { $p = (string) TB_Database::get_setting( 'blog_ai_provider', '' ); return isset( TB_Meter_Reader::PROVIDERS[ $p ] ) ? $p : null; }
    public static function ai_ready()   { return self::enabled() && TB_Modules::enabled( 'inbox_blog_ai' ) && TB_Meter_Reader::ai_ready_for( self::provider() ); }
    public static function is_cloud()   { return TB_Meter_Reader::is_cloud( self::provider() ?: TB_Meter_Reader::provider() ); }
    public static function provider_name() { return TB_Meter_Reader::provider_label( self::provider() ?: TB_Meter_Reader::provider() ); }
    public static function category()   { return (int) TB_Database::get_setting( 'blog_category', 0 ); }
    public static function tone()       { $t = trim( (string) TB_Database::get_setting( 'blog_ai_tone', '' ) ); return $t !== '' ? $t : 'freundlich, sachlich, kurze Absätze, die Leser mit „ihr“ bzw. neutral ansprechen'; }

    /** Vorhandener Beitrag zu dieser Mail (Meta _tb_inbox_id), sonst null. */
    public static function existing_post( $inbox_id ) {
        $q = get_posts( [ 'post_type' => 'post', 'post_status' => [ 'publish', 'draft', 'pending', 'future', 'private' ], 'meta_key' => '_tb_inbox_id', 'meta_value' => (int) $inbox_id, 'numberposts' => 1, 'fields' => 'ids' ] );
        return $q ? (int) $q[0] : null;
    }

    private static function key( $mail_id ) { return 'tb_blogd_' . get_current_user_id() . '_' . (int) $mail_id; }
    public static function stored( $mail_id ) { $d = get_transient( self::key( $mail_id ) ); return is_array( $d ) ? $d : null; }
    public static function forget( $mail_id ) { delete_transient( self::key( $mail_id ) ); }

    /** Ausgangsentwurf aus der Mail: Betreff (ohne WG:), Inhalt ohne Weiterleitungskopf, Bilder in der Mediathek. */
    public static function draft_from_mail( $row ) {
        $p = TB_Inbox::prepare_compose( $row, true );
        $html = wp_kses_post( (string) $p['content'] );
        $html = preg_replace( '#</?(?:table|tbody|thead|tr|td|th|font)\b[^>]*>#i', '', $html );
        $html = preg_replace( '#\sstyle="[^"]*"#i', '', $html );
        return [ 'title' => $p['subject'], 'content' => trim( $html ), 'excerpt' => '', 'cat' => self::category() ];
    }

    /** Anhänge, die Bilder sind (zum Einfügen als Bilder am Ende des Beitrags). */
    public static function image_attachments( $row ) {
        return array_values( array_filter( TB_Inbox::attachments( $row->id ), fn( $a ) => strpos( (string) $a->mime, 'image/' ) === 0 ) );
    }

    private static function sideload( $m, $row ) {
        $done = get_option( 'tb_blog_att_' . $m->id );
        if ( $done && wp_get_attachment_url( (int) $done ) ) return (int) $done;
        require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
        $tmp = wp_tempnam( $m->original_name ); copy( TB_Media::path( $m ), $tmp );
        $att = media_handle_sideload( [ 'name' => sanitize_file_name( $m->original_name ), 'tmp_name' => $tmp ], 0, sanitize_text_field( $row->subject ) );
        if ( is_wp_error( $att ) ) { @unlink( $tmp ); return 0; }
        update_option( 'tb_blog_att_' . $m->id, (int) $att, false );
        return (int) $att;
    }

    // ── KI-Überarbeitung ─────────────────────────────────────────────
    /** Bis zu 3 Versuche: schwächere Modelle liefern gelegentlich leere oder unbrauchbare Antworten. */
    public static function ai_rewrite( $title, $html ) {
        $r = null;
        for ( $i = 0; $i < 3; $i++ ) {
            $r = self::ai_rewrite_once( $title, $html );
            if ( ! is_wp_error( $r ) || $r->get_error_code() === 'short' ) return $r;
        }
        return $r;
    }

    private static function ai_rewrite_once( $title, $html ) {
        // Bilder durch Platzhalter ersetzen (die KI sieht keine Bilder, setzt die Platzhalter aber sinnvoll)
        $imgs = []; $n = 0;
        $text = preg_replace_callback( '#<img\b[^>]*>#i', function ( $m ) use ( &$imgs, &$n ) { $n++; $imgs[ $n ] = $m[0]; return "\n[[BILD$n]]\n"; }, (string) $html );
        $text = wp_kses( $text, [ 'p' => [], 'br' => [], 'h1' => [], 'h2' => [], 'h3' => [], 'ul' => [], 'ol' => [], 'li' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'a' => [ 'href' => true ] ] );
        if ( mb_strlen( wp_strip_all_tags( $text ) ) < 20 ) return new WP_Error( 'short', 'Der Text ist zu kurz zum Überarbeiten.' );
        $prompt = "Mach aus dieser Vereinsmail einen Beitrag für die Vereinswebsite.\nTonfall: " . self::tone() . ".\n\nBetreff der Mail: " . $title . "\n\nMailtext (HTML):\n" . mb_substr( $text, 0, 12000 ) . "\n\n"
            . "Regeln:\n- Schreibe einen ansprechenden Titel (höchstens 70 Zeichen) und einen Kurztext (1–2 Sätze, höchstens 160 Zeichen).\n"
            . "- Der Beitrag ist HTML und benutzt nur <p>, <h2>, <h3>, <ul>, <li>, <strong>, <em> und <a href>. Beginne nicht mit einer Überschrift, die den Titel wiederholt.\n"
            . "- Termine, Orte und Uhrzeiten klar hervorheben (z. B. als Liste oder fett), aber nur, wenn sie in der Mail stehen.\n"
            . "- Platzhalter wie [[BILD1]] unverändert und jeweils allein in einer Zeile an passender Stelle stehen lassen.\n"
            . "- Entferne Anrede, Grußformeln, Signaturen, Weiterleitungs-Hinweise, Abmeldehinweise sowie E-Mail-Adressen, Telefonnummern und Privatadressen von Einzelpersonen.\n"
            . "- Keine Hinweise darauf, dass ein Text von einer KI stammt.\n"
            . "Antworte genau in diesem Format und sonst nichts:\nTITEL: <Titel>\nKURZTEXT: <Kurztext>\n---\n<Beitrag als HTML>";
        $a = TB_Meter_Reader::ask_text( $prompt, self::SYSTEM, 3000, self::provider() );
        if ( is_wp_error( $a ) ) return $a;
        $a = trim( (string) $a );
        $a = preg_replace( '/^```[a-z]*\s*|\s*```$/i', '', $a );          // Codezaun entfernen
        $j = json_decode( $a, true );                                      // manche Modelle antworten als JSON
        if ( ! is_array( $j ) && preg_match( '/\{.*\}/s', $a, $jm ) ) $j = json_decode( $jm[0], true );
        $jt = $je = '';
        if ( is_array( $j ) ) {
            foreach ( [ 'title', 'titel' ] as $kk ) if ( ! empty( $j[ $kk ] ) && is_string( $j[ $kk ] ) ) { $jt = $j[ $kk ]; break; }
            foreach ( [ 'short_text', 'kurztext', 'excerpt', 'summary' ] as $kk ) if ( ! empty( $j[ $kk ] ) && is_string( $j[ $kk ] ) ) { $je = $j[ $kk ]; break; }
            $a = '';
            foreach ( [ 'content', 'html', 'body', 'text', 'beitrag' ] as $kk ) if ( ! empty( $j[ $kk ] ) && is_string( $j[ $kk ] ) ) { $a = $j[ $kk ]; break; }
        }
        $a = preg_replace( '/[*_#]+\s*(TITEL|KURZTEXT)\s*[*_]*\s*:\s*[*_]*/iu', '$1: ', $a ); // **TITEL:** → TITEL:
        $excerpt = $je; if ( $jt !== '' ) $title = $jt;
        if ( preg_match( '/^\s*TITEL\s*:\s*(.+?)\s*$/imu', $a, $mt ) ) { $title = trim( $mt[1], " \t\"„“*" ); $a = str_replace( $mt[0], '', $a ); }
        if ( preg_match( '/^\s*KURZTEXT\s*:\s*(.+?)\s*$/imu', $a, $me ) ) { $excerpt = trim( $me[1] ); $a = str_replace( $me[0], '', $a ); }
        $body = trim( preg_replace( '/^\s*-{3,}\s*$/m', '', $a ) );
        if ( ! preg_match( '/<(p|h2|h3|ul|ol|li)\b/i', $body ) ) {        // reiner Text/Markdown → Absätze
            $body = trim( $body ); if ( $body === '' ) return new WP_Error( 'fmt', 'Die KI hat keinen Text geliefert. Bitte erneut versuchen.' );
            $body = '<p>' . implode( '</p><p>', array_map( 'trim', preg_split( '/\n{2,}/', esc_html( $body ) ) ) ) . '</p>';
        }
        $m = [ 1 => $title, 2 => $excerpt ];
        $body = preg_replace_callback( '/\[\[BILD(\d+)\]\]/', fn( $x ) => isset( $imgs[ (int) $x[1] ] ) ? '<figure class="wp-block-image size-large">' . $imgs[ (int) $x[1] ] . '</figure>' : '', $body );
        $body = preg_replace( '#<p>\s*(<figure.*?</figure>)\s*</p>#is', '$1', $body );
        return [ 'title' => mb_substr( sanitize_text_field( trim( $m[1], " \t\"„“" ) ), 0, 120 ), 'excerpt' => mb_substr( sanitize_text_field( trim( $m[2] ) ), 0, 200 ),
                 'content' => wp_kses_post( $body ), 'cat' => self::category() ];
    }

    // ── Formularaktionen ─────────────────────────────────────────────
    private static function back( $mail, array $a = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-email', 'view' => 'inbox', 'blog' => (int) $mail ], $a ), admin_url( 'admin.php' ) ) ); exit; }

    public static function handle() {
        if ( ! TB_Roles::user_can( 'tb_send_emails' ) || ! current_user_can( 'edit_posts' ) ) wp_die( 'Keine Berechtigung' );
        check_admin_referer( 'tb_blog' );
        $op = sanitize_key( $_POST['op'] ?? '' ); $mail = absint( $_POST['mail'] ?? 0 );
        if ( $op === 'settings' ) {
            if ( ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung' );
            TB_Database::update_setting( 'blog_category', absint( $_POST['blog_category'] ?? 0 ) );
            $p = sanitize_key( $_POST['blog_ai_provider'] ?? '' ); TB_Database::update_setting( 'blog_ai_provider', isset( TB_Meter_Reader::PROVIDERS[ $p ] ) ? $p : '' );
            TB_Database::update_setting( 'blog_ai_tone', mb_substr( sanitize_text_field( wp_unslash( $_POST['blog_ai_tone'] ?? '' ) ), 0, 200 ) );
            wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-email', 'view' => 'inbox', 'ok' => 1 ], admin_url( 'admin.php' ) ) ); exit;
        }
        if ( $op === 'reset' ) { self::forget( $mail ); self::back( $mail ); }
        $row = TB_Inbox::get( $mail ); if ( ! $row || ! self::enabled() ) self::back( $mail, [ 'err' => rawurlencode( 'Mail nicht gefunden oder Blogbeitrag nicht eingeschaltet.' ) ] );
        $d = [ 'title' => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ), 'content' => wp_kses_post( wp_unslash( $_POST['content'] ?? '' ) ),
               'excerpt' => sanitize_textarea_field( wp_unslash( $_POST['excerpt'] ?? '' ) ), 'cat' => absint( $_POST['cat'] ?? 0 ) ];
        if ( $op === 'ai' ) {
            if ( ! self::ai_ready() ) self::back( $mail, [ 'err' => rawurlencode( 'Die KI-Überarbeitung ist nicht eingeschaltet oder der KI-Zugang fehlt.' ) ] );
            $r = self::ai_rewrite( $d['title'], $d['content'] );
            if ( is_wp_error( $r ) ) { set_transient( self::key( $mail ), $d, DAY_IN_SECONDS ); self::back( $mail, [ 'err' => rawurlencode( $r->get_error_message() ) ] ); }
            $r['cat'] = $d['cat'] ?: $r['cat']; $r['ai'] = 1; set_transient( self::key( $mail ), $r, DAY_IN_SECONDS );
            self::back( $mail, [ 'ai' => 1 ] );
        }
        if ( $op === 'draft' || $op === 'publish' ) {
            if ( $d['title'] === '' || trim( wp_strip_all_tags( $d['content'], true ) ) === '' && strpos( $d['content'], '<img' ) === false ) { set_transient( self::key( $mail ), $d, DAY_IN_SECONDS ); self::back( $mail, [ 'err' => rawurlencode( 'Bitte Titel und Text ausfüllen.' ) ] ); }
            $status = ( $op === 'publish' && current_user_can( 'publish_posts' ) ) ? 'publish' : 'draft';
            $content = $d['content'];
            // gewählte Bild-Anhänge als Bilder anfügen
            $first_att = 0;
            foreach ( self::image_attachments( $row ) as $a ) {
                if ( empty( $_POST['att'][ $a->id ] ) ) continue;
                $aid = self::sideload( $a, $row ); if ( ! $aid ) continue;
                $first_att = $first_att ?: $aid;
                $content .= "\n" . '<figure class="wp-block-image size-large"><img src="' . esc_url( wp_get_attachment_url( $aid ) ) . '" alt="" class="wp-image-' . $aid . '"/></figure>';
            }
            $pid = wp_insert_post( [ 'post_type' => 'post', 'post_status' => $status, 'post_title' => $d['title'], 'post_content' => $content, 'post_excerpt' => $d['excerpt'],
                    'post_author' => get_current_user_id(), 'post_category' => $d['cat'] ? [ $d['cat'] ] : [] ], true );
            if ( is_wp_error( $pid ) ) { set_transient( self::key( $mail ), $d, DAY_IN_SECONDS ); self::back( $mail, [ 'err' => rawurlencode( $pid->get_error_message() ) ] ); }
            update_post_meta( $pid, '_tb_inbox_id', (int) $row->id );
            // Beitragsbild: erstes Bild im Text (Mediathek) oder erster gewählter Anhang
            $thumb = $first_att;
            if ( preg_match( '#<img[^>]+src="([^"]+)"#i', $d['content'], $mm ) ) { $tid = attachment_url_to_postid( $mm[1] ); if ( $tid ) $thumb = $tid; }
            if ( $thumb ) set_post_thumbnail( $pid, $thumb );
            if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'create', 'blog_post', $pid, ( $status === 'publish' ? 'Beitrag veröffentlicht' : 'Beitrag als Entwurf angelegt' ) . ' aus Posteingang-Mail #' . $row->id );
            self::forget( $mail );
            self::back( $mail, [ 'done' => $status, 'post' => $pid ] );
        }
        self::back( $mail );
    }
}
