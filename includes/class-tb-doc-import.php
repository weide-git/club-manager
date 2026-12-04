<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Wandelt Word- (DOCX) und Textdateien in einfaches, bearbeitbares HTML um – ohne Zusatzbibliothek.
 *
 * DOCX: Absätze, Überschriften (Formatvorlagen „Heading 1–4“ bzw. „Überschrift 1–4“ und „Title“/„Titel“),
 * Aufzählungen und nummerierte Listen (w:numPr, Art aus numbering.xml), fett, kursiv, unterstrichen,
 * Zeilenumbrüche, Tabulatoren, Tabellen (inkl. verbundener Zellen nebeneinander). Bilder, Kopf-/Fußzeilen,
 * Fußnoten und Kommentare werden nicht übernommen. TXT: Leerzeilen trennen Absätze, „- “/„* “/„• “ werden
 * Aufzählungen, „1. “ nummerierte Listen, Zeilen in GROSSBUCHSTABEN oder mit „TOP“ am Anfang Überschriften.
 * Das Ergebnis läuft immer durch wp_kses_post().
 */
class TB_Doc_Import {

    const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /** Datei umwandeln. Gibt [ 'html' => …, 'notes' => [Hinweise] ] oder WP_Error zurück. */
    public static function to_html( $path, $name ) {
        $ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
        if ( $ext === 'txt' ) return [ 'html' => self::txt( (string) file_get_contents( $path ) ), 'notes' => [] ];
        if ( $ext === 'docx' ) return self::docx( $path );
        return new WP_Error( 'type', 'Nur .docx und .txt können übernommen werden.' );
    }

    // ── TXT ───────────────────────────────────────────────────────────

    public static function txt( $raw ) {
        if ( substr( $raw, 0, 3 ) === "\xEF\xBB\xBF" ) $raw = substr( $raw, 3 );
        if ( ! mb_check_encoding( $raw, 'UTF-8' ) ) $raw = mb_convert_encoding( $raw, 'UTF-8', 'Windows-1252' );
        $raw = str_replace( [ "\r\n", "\r" ], "\n", $raw );
        $out = ''; $list = null; $para = [];
        $flush = function () use ( &$para, &$out ) { if ( $para ) { $out .= '<p>' . implode( '<br>', array_map( 'esc_html', $para ) ) . '</p>'; $para = []; } };
        $close = function () use ( &$list, &$out ) { if ( $list ) { $out .= '</' . $list . '>'; $list = null; } };
        foreach ( explode( "\n", $raw ) as $line ) {
            $t = trim( $line );
            if ( $t === '' ) { $flush(); $close(); continue; }
            if ( preg_match( '/^(?:[-*•–])\s+(.*)$/u', $t, $m ) || preg_match( '/^\d{1,3}[.)]\s+(.*)$/u', $t, $m2 ) ) {
                $type = isset( $m ) && $m ? 'ul' : 'ol'; $txt = $type === 'ul' ? $m[1] : $m2[1];
                $flush(); if ( $list !== $type ) { $close(); $out .= '<' . $type . '>'; $list = $type; }
                $out .= '<li>' . esc_html( $txt ) . '</li>'; $m = $m2 = null; continue;
            }
            $m = $m2 = null; $close();
            $letters = preg_replace( '/[^\p{L}]/u', '', $t );
            if ( preg_match( '/^TOP\s*\d+/iu', $t ) || ( mb_strlen( $letters ) >= 4 && mb_strtoupper( $letters ) === $letters && mb_strlen( $t ) <= 80 ) ) { $flush(); $out .= '<h3>' . esc_html( $t ) . '</h3>'; continue; }
            $para[] = $t;
        }
        $flush(); $close();
        return wp_kses_post( $out );
    }

    // ── DOCX ──────────────────────────────────────────────────────────

    public static function docx( $path ) {
        if ( ! class_exists( 'ZipArchive' ) || ! class_exists( 'DOMDocument' ) ) return new WP_Error( 'ext', 'Der Server kann keine DOCX-Dateien lesen (PHP-Erweiterungen ZIP/DOM fehlen).' );
        $z = new ZipArchive();
        if ( $z->open( $path ) !== true ) return new WP_Error( 'zip', 'Die Word-Datei lässt sich nicht öffnen.' );
        $xml = $z->getFromName( 'word/document.xml' ); $styles = $z->getFromName( 'word/styles.xml' ); $num = $z->getFromName( 'word/numbering.xml' );
        $has_images = false; for ( $i = 0; $i < $z->numFiles; $i++ ) if ( strpos( (string) $z->getNameIndex( $i ), 'word/media/' ) === 0 ) { $has_images = true; break; }
        $z->close();
        if ( ! $xml ) return new WP_Error( 'docx', 'Die Datei enthält keinen Word-Text.' );

        $heading_styles = self::heading_styles( $styles );
        $list_styles = self::list_styles( $styles );
        $ordered = self::ordered_lists( $num );
        $d = new DOMDocument(); $prev = libxml_use_internal_errors( true );
        $d->loadXML( $xml, LIBXML_NONET | LIBXML_COMPACT ); libxml_use_internal_errors( $prev );
        $xp = new DOMXPath( $d ); $xp->registerNamespace( 'w', self::W );
        $body = $xp->query( '/w:document/w:body' )->item( 0 );
        if ( ! $body ) return new WP_Error( 'docx', 'Die Word-Datei konnte nicht gelesen werden.' );

        $out = ''; $list = null; $counter = [];
        $close = function () use ( &$list, &$out ) { if ( $list ) { $out .= '</' . $list . '>'; $list = null; } };
        foreach ( $body->childNodes as $n ) {
            if ( ! $n instanceof DOMElement ) continue;
            if ( $n->localName === 'tbl' ) { $close(); $out .= self::table( $xp, $n, $heading_styles ); continue; }
            if ( $n->localName !== 'p' ) continue;
            [ $tag, $html, $numId, $sid ] = self::paragraph( $xp, $n, $heading_styles );
            if ( $numId === null && $tag === 'p' && $sid !== '' && isset( $list_styles[ $sid ] ) ) $numId = $list_styles[ $sid ];   // Liste über die Formatvorlage
            if ( $numId !== null ) {
                $type = $numId === 'ol' ? 'ol' : ( $numId === 'ul' ? 'ul' : ( ! empty( $ordered[ $numId ] ) ? 'ol' : 'ul' ) );
                // Häufig in Protokollen: Tagesordnungspunkte als fette, nummerierte Listenpunkte statt als Überschrift.
                // Ein komplett fetter, kurzer Punkt einer nummerierten Liste (oberste Ebene) wird deshalb zur Überschrift
                // „n. Titel“ – mit fortlaufender Nummer, auch wenn Text dazwischen steht.
                $ilvl = $xp->query( 'w:pPr/w:numPr/w:ilvl', $n )->item( 0 );
                $level = $ilvl ? (int) $ilvl->getAttributeNS( self::W, 'val' ) : 0;
                $plain = trim( html_entity_decode( strip_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
                if ( $type === 'ol' && $level === 0 && $plain !== '' && mb_strlen( $plain ) <= 150 && preg_match( '#^\s*<strong>.*</strong>\s*$#s', $html ) && substr_count( $html, '<strong>' ) === 1 ) {
                    $counter[ $numId ] = ( $counter[ $numId ] ?? 0 ) + 1;
                    $close();
                    $out .= '<h2>' . $counter[ $numId ] . '. ' . esc_html( rtrim( $plain, " :" ) ) . '</h2>';
                    continue;
                }
                if ( $list !== $type ) { $close(); $out .= '<' . $type . '>'; $list = $type; }
                if ( trim( strip_tags( $html ) ) !== '' ) $out .= '<li>' . $html . '</li>';
                continue;
            }
            $close();
            if ( trim( strip_tags( $html, '<br>' ) ) === '' ) continue;     // leere Absätze weglassen
            $out .= '<' . $tag . '>' . $html . '</' . $tag . '>';
        }
        $close();
        $notes = [];
        if ( $has_images ) $notes[] = 'Bilder aus der Word-Datei wurden nicht übernommen – das Original bleibt als Anlage gespeichert.';
        return [ 'html' => wp_kses_post( $out ), 'notes' => $notes ];
    }

    /** Formatvorlagen-IDs → Überschriftenebene. */
    private static function heading_styles( $styles ) {
        $map = [];
        if ( ! $styles ) return $map;
        $d = new DOMDocument(); $prev = libxml_use_internal_errors( true ); $d->loadXML( $styles, LIBXML_NONET ); libxml_use_internal_errors( $prev );
        $xp = new DOMXPath( $d ); $xp->registerNamespace( 'w', self::W );
        foreach ( $xp->query( '//w:style[@w:type="paragraph"]' ) as $st ) {
            $id = $st->getAttributeNS( self::W, 'styleId' );
            $nm = $xp->query( 'w:name', $st )->item( 0 ); $name = $nm ? strtolower( $nm->getAttributeNS( self::W, 'val' ) ) : '';
            $lvl = null;
            if ( preg_match( '/^(heading|überschrift|berschrift)\s*([1-6])$/u', $name, $m ) ) $lvl = (int) $m[2];
            elseif ( in_array( $name, [ 'title', 'titel' ], true ) ) $lvl = 0;   // Dokumenttitel: fett, aber keine Überschrift (wird kein Tagesordnungspunkt)
            else { $o = $xp->query( 'w:pPr/w:outlineLvl', $st )->item( 0 ); if ( $o ) $lvl = (int) $o->getAttributeNS( self::W, 'val' ) + 1; }
            if ( $lvl !== null ) $map[ $id ] = min( 4, $lvl );
        }
        // Gängige IDs auch ohne styles.xml
        foreach ( [ 'Heading1' => 1, 'Heading2' => 2, 'Heading3' => 3, 'berschrift1' => 1, 'berschrift2' => 2, 'berschrift3' => 3, 'Title' => 0, 'Titel' => 0 ] as $k => $v ) if ( ! isset( $map[ $k ] ) ) $map[ $k ] = $v;
        return $map;
    }

    /**
     * Formatvorlagen, die eine Liste sind: styleId → numId (aus der Vorlage) oder 'ul'/'ol' (am Namen erkannt,
     * z. B. „List Bullet“/„Aufzählungszeichen“, „List Number“/„Listennummer“).
     */
    private static function list_styles( $styles ) {
        $map = [];
        if ( ! $styles ) return $map;
        $d = new DOMDocument(); $prev = libxml_use_internal_errors( true ); $d->loadXML( $styles, LIBXML_NONET ); libxml_use_internal_errors( $prev );
        $xp = new DOMXPath( $d ); $xp->registerNamespace( 'w', self::W );
        foreach ( $xp->query( '//w:style[@w:type="paragraph"]' ) as $st ) {
            $id = $st->getAttributeNS( self::W, 'styleId' );
            $n = $xp->query( 'w:pPr/w:numPr/w:numId', $st )->item( 0 );
            if ( $n && $n->getAttributeNS( self::W, 'val' ) !== '0' ) { $map[ $id ] = $n->getAttributeNS( self::W, 'val' ); continue; }
            $nm = $xp->query( 'w:name', $st )->item( 0 ); $name = $nm ? strtolower( $nm->getAttributeNS( self::W, 'val' ) ) : '';
            if ( preg_match( '/^(list bullet|aufzählungszeichen|listenabsatz aufzählung)/u', $name ) ) $map[ $id ] = 'ul';
            elseif ( preg_match( '/^(list number|listennummer|nummerierung)/u', $name ) ) $map[ $id ] = 'ol';
        }
        return $map;
    }

    /** numId → nummerierte Liste (true) oder Aufzählung (false), aus numbering.xml (Ebene 0). */
    private static function ordered_lists( $num ) {
        $out = [];
        if ( ! $num ) return $out;
        $d = new DOMDocument(); $prev = libxml_use_internal_errors( true ); $d->loadXML( $num, LIBXML_NONET ); libxml_use_internal_errors( $prev );
        $xp = new DOMXPath( $d ); $xp->registerNamespace( 'w', self::W );
        $abs = [];
        foreach ( $xp->query( '//w:abstractNum' ) as $a ) {
            $f = $xp->query( 'w:lvl[@w:ilvl="0"]/w:numFmt', $a )->item( 0 );
            $abs[ $a->getAttributeNS( self::W, 'abstractNumId' ) ] = $f && ! in_array( $f->getAttributeNS( self::W, 'val' ), [ 'bullet', 'none' ], true );
        }
        foreach ( $xp->query( '//w:num' ) as $n ) {
            $a = $xp->query( 'w:abstractNumId', $n )->item( 0 );
            if ( $a ) $out[ $n->getAttributeNS( self::W, 'numId' ) ] = ! empty( $abs[ $a->getAttributeNS( self::W, 'val' ) ] );
        }
        return $out;
    }

    /** Absatz → [ Tag (p|h2|h3|h4), Inhalt-HTML, numId|null, Formatvorlagen-ID ]. */
    private static function paragraph( DOMXPath $xp, DOMElement $p, array $hs ) {
        $tag = 'p'; $numId = null;
        $st = $xp->query( 'w:pPr/w:pStyle', $p )->item( 0 );
        $is_title = false; $sid = '';
        if ( $st ) { $sid = $st->getAttributeNS( self::W, 'val' ); if ( isset( $hs[ $sid ] ) ) { if ( $hs[ $sid ] === 0 ) $is_title = true; else $tag = 'h' . min( 4, $hs[ $sid ] + 1 ); } }   // Überschrift 1 → h2 (h1 ist der Protokolltitel)
        $np = $xp->query( 'w:pPr/w:numPr/w:numId', $p )->item( 0 );
        if ( $np && $tag === 'p' ) { $v = $np->getAttributeNS( self::W, 'val' ); if ( $v !== '0' ) $numId = $v; }
        $html = '';
        foreach ( $xp->query( './/w:r', $p ) as $r ) {
            $rp = $xp->query( 'w:rPr', $r )->item( 0 );
            $on = function ( $tagname ) use ( $xp, $rp ) {
                if ( ! $rp ) return false;
                $e = $xp->query( 'w:' . $tagname, $rp )->item( 0 );
                if ( ! $e ) return false;
                $v = $e->getAttributeNS( self::W, 'val' );
                return ! in_array( $v, [ '0', 'false', 'none' ], true );
            };
            $txt = '';
            foreach ( $r->childNodes as $c ) {
                if ( ! $c instanceof DOMElement ) continue;
                if ( $c->localName === 't' ) $txt .= esc_html( $c->textContent );
                elseif ( $c->localName === 'tab' ) $txt .= ' &nbsp; ';
                elseif ( $c->localName === 'br' || $c->localName === 'cr' ) $txt .= '<br>';
            }
            if ( $txt === '' ) continue;
            if ( $on( 'u' ) ) $txt = '<u>' . $txt . '</u>';
            if ( $on( 'i' ) ) $txt = '<em>' . $txt . '</em>';
            if ( $on( 'b' ) && $tag === 'p' ) $txt = '<strong>' . $txt . '</strong>';
            $html .= $txt;
        }
        $html = preg_replace( '#</(strong|em|u)><\1>#', '', $html );   // benachbarte gleiche Formatierung zusammenführen
        if ( $is_title && trim( strip_tags( $html ) ) !== '' ) $html = '<strong>' . $html . '</strong>';
        return [ $tag, $html, $numId, $sid ];
    }

    private static function table( DOMXPath $xp, DOMElement $t, array $hs ) {
        $h = '<table>';
        foreach ( $xp->query( 'w:tr', $t ) as $i => $tr ) {
            $h .= '<tr>';
            foreach ( $xp->query( 'w:tc', $tr ) as $tc ) {
                $span = $xp->query( 'w:tcPr/w:gridSpan', $tc )->item( 0 );
                $cs = $span ? max( 1, (int) $span->getAttributeNS( self::W, 'val' ) ) : 1;
                $parts = [];
                foreach ( $xp->query( 'w:p', $tc ) as $p ) { [ , $html ] = self::paragraph( $xp, $p, $hs ); if ( trim( strip_tags( $html ) ) !== '' ) $parts[] = $html; }
                $cell = $i === 0 ? 'th' : 'td';
                $h .= '<' . $cell . ( $cs > 1 ? ' colspan="' . $cs . '"' : '' ) . '>' . implode( '<br>', $parts ) . '</' . $cell . '>';
            }
            $h .= '</tr>';
        }
        return $h . '</table>';
    }
}
