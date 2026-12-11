<?php
/**
 * TB_Members – Mitgliederverwaltung
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Members {

    // ── SEPA-Mandatsreferenz ─────────────────────────────────────

    /**
     * Erzeugt eine neue, eindeutige Mandatsreferenz nach dem vom Vorstand
     * vorgegebenen Schema: TCG-YYYX-NNN
     *   YYY = ersten drei Buchstaben des Nachnamens (Umlaute normalisiert)
     *   X   = erster Buchstabe des Vornamens
     *   NNN = 001 für den Jahresbeitrag, 010 für Arbeitsstunden
     *
     * Bei einer Kollision mit einer bereits vergebenen Referenz (z.B. zwei
     * Mitglieder mit gleichem Nachnamens-Präfix und Vornamens-Initiale)
     * wird die Vornamens-Initiale schrittweise um weitere Buchstaben des
     * Vornamens ergänzt (statt einer bedeutungslosen laufenden Nummer),
     * bis die Referenz eindeutig ist.
     *
     * @param string $first_name
     * @param string $last_name
     * @param string $suffix '001' (Jahresbeitrag) oder '010' (Arbeitsstunden)
     * @param int    $exclude_member_id Eigene ID beim Update ausschließen
     * @return string z.B. "TCG-GUTL-001"
     */
    public static function generate_sepa_mandate( $first_name, $last_name, $suffix = '001', $exclude_member_id = 0 ) {
        global $wpdb;

        $normalize = function( $s ) {
            $s = mb_strtoupper( trim( (string) $s ), 'UTF-8' );
            $s = strtr( $s, [ 'Ä' => 'AE', 'Ö' => 'OE', 'Ü' => 'UE', 'ß' => 'SS' ] );
            return preg_replace( '/[^A-Z]/', '', $s );
        };

        $last  = $normalize( $last_name );
        $first = $normalize( $first_name );
        if ( strlen( $last ) < 3 || strlen( $first ) < 1 ) {
            return ''; // Nicht genug Buchstaben für ein sinnvolles Schema
        }

        // sepa_mandate liegt verschlüsselt in der DB (siehe TB_Security::
        // sensitive_member_fields()) – ein SQL-WHERE auf den Klartext-Kandidaten
        // würde nie treffen. Daher hier einmal alle vorhandenen Referenzen
        // laden, entschlüsseln und in PHP auf Kollision prüfen.
        $table = $wpdb->prefix . 'tb_members';
        $sql   = "SELECT id, sepa_mandate FROM {$table} WHERE sepa_mandate != ''";
        $params = [];
        if ( $exclude_member_id ) {
            $sql .= " AND id != %d";
            $params[] = $exclude_member_id;
        }
        $rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );

        $existing = [];
        foreach ( $rows as $row ) {
            $plain = class_exists('TB_Security') ? TB_Security::decrypt( (string) $row->sepa_mandate ) : $row->sepa_mandate;
            if ( $plain ) $existing[ strtoupper( trim( $plain ) ) ] = true;
        }

        for ( $len = 1; $len <= strlen( $first ); $len++ ) {
            $candidate = 'TCG-' . substr( $last, 0, 3 ) . substr( $first, 0, $len ) . '-' . $suffix;
            if ( ! isset( $existing[ $candidate ] ) ) {
                return $candidate;
            }
        }

        // Ganzer Vorname ausgeschöpft und immer noch Kollision (sehr selten,
        // z.B. exakt gleicher Vor- und Nachname): laufende Nummer als letzter Ausweg.
        $n = 2;
        do {
            $candidate = 'TCG-' . substr( $last, 0, 3 ) . $first . $n . '-' . $suffix;
            $n++;
        } while ( isset( $existing[ $candidate ] ) );

        return $candidate;
    }

    // ── CRUD ─────────────────────────────────────────────────────

    public static function get( $id ) {
        global $wpdb;
        $member = $wpdb->get_row( $wpdb->prepare(
            "SELECT m.*, c.name as category_name, c.annual_fee, g.name as group_name
             FROM {$wpdb->prefix}tb_members m
             LEFT JOIN {$wpdb->prefix}tb_member_categories c ON c.id = m.category_id
             LEFT JOIN {$wpdb->prefix}tb_member_groups g ON g.id = m.group_id
             WHERE m.id = %d", $id
        ) );
        return TB_Security::decrypt_member($member);
    }

    /**
     * Schlägt mögliche "Bezahlt über"-Kandidaten für ein Mitglied ohne eigene
     * IBAN vor: andere Mitglieder mit gleichem Nachnamen ODER gleicher
     * Adresse (Straße+PLZ+Ort), die selbst eine Bankverbindung hinterlegt
     * haben. Adress-Übereinstimmung wird als stärkeres Signal zuerst gezeigt.
     * Rein heuristisch – keine automatische Zuordnung, nur ein Vorschlag,
     * den ein Admin bestätigen oder ablehnen muss.
     */
    public static function suggest_payers( $member_id ) {
        global $wpdb;
        $m = self::get( $member_id );
        if ( ! $m ) return [];

        $candidates = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, first_name, last_name, street, zip, city, iban
             FROM {$wpdb->prefix}tb_members
             WHERE id != %d AND status = 'active' AND iban != '' AND iban IS NOT NULL
               AND ( last_name = %s
                     OR ( street != '' AND street = %s AND zip = %s AND city = %s ) )",
            $member_id, $m->last_name, $m->street ?? '', $m->zip ?? '', $m->city ?? ''
        ) );

        // decrypt_member entfernt/entschlüsselt nur die bekannten sensiblen
        // Felder – hier reicht ein einfacher Boolean, wir zeigen keine IBAN an.
        $suggestions = [];
        foreach ( $candidates as $c ) {
            $same_address = ! empty($m->street) && $c->street === $m->street && $c->zip === $m->zip && $c->city === $m->city;
            $suggestions[] = [
                'id'           => $c->id,
                'name'         => trim($c->last_name . ', ' . $c->first_name),
                'reason'       => $same_address ? 'Gleiche Adresse' : 'Gleicher Nachname',
                'score'        => $same_address ? 2 : 1,
            ];
        }
        usort( $suggestions, fn($a,$b) => $b['score'] <=> $a['score'] );
        return $suggestions;
    }

    public static function get_list( $args = [] ) {
        global $wpdb;
        $defaults = [ 'status' => 'active', 'category_id' => null, 'category_ids' => null, 'group_id' => null, 'preset' => '',
                      'search' => '', 'field' => '', 'op' => '', 'value' => '', 'limit' => 100, 'offset' => 0, 'orderby' => 'last_name ASC, first_name ASC' ];
        $args  = wp_parse_args( $args, $defaults );
        $where = '1=1';
        $vals  = [];

        if ( $args['status'] !== '' ) { $where .= ' AND m.status = %s'; $vals[] = $args['status']; }
        if ( $args['category_id'] )   { $where .= ' AND m.category_id = %d'; $vals[] = $args['category_id']; }
        if ( ! empty($args['category_ids']) && is_array($args['category_ids']) ) {
            $ids_clean = array_filter( array_map('absint', $args['category_ids']) );
            if ( $ids_clean ) {
                $placeholders = implode(',', array_fill(0, count($ids_clean), '%d'));
                $where .= " AND m.category_id IN ($placeholders)";
                foreach ( $ids_clean as $cid ) $vals[] = $cid;
            }
        }
        if ( $args['group_id'] )      { $where .= ' AND m.group_id = %d'; $vals[] = $args['group_id']; }

        // Fester Preset-Filter für Fälle, die eine Kombination mehrerer
        // Bedingungen brauchen (das generische field/op-System weiter unten
        // unterstützt nur EIN Feld gleichzeitig). Aktuell nur für den
        // "Mitglieder ohne eigene Bankverbindung"-Hinweis auf der
        // Mitgliederliste, damit der "Anzeigen"-Link exakt dieselbe
        // Bedingung anwendet wie die dort angezeigte Anzahl.
        if ( ! empty($args['preset']) && $args['preset'] === 'planned_exit' ) {
            $where .= " AND m.planned_exit_date IS NOT NULL";
        }
        if ( ! empty($args['preset']) && $args['preset'] === 'invalid_iban' ) {
            $bad = array_map( fn( $r ) => (int) $r['id'], self::invalid_ibans() );
            $where .= $bad ? ' AND m.id IN (' . implode( ',', $bad ) . ')' : ' AND 1=0';
        }
        if ( ! empty($args['preset']) && $args['preset'] === 'missing_own_iban' ) {
            $where .= " AND (m.iban = '' OR m.iban IS NULL) AND m.paid_via_member_id IS NULL";
        }
        if ( $args['search'] ) {
            $like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where .= ' AND (m.first_name LIKE %s OR m.last_name LIKE %s OR m.email LIKE %s OR m.member_number LIKE %s)';
            $vals[] = $like; $vals[] = $like; $vals[] = $like; $vals[] = $like;
        }

        // Generischer Feld+Bedingung-Filter für die Mitgliederliste.
        // $args['field'] muss einer der erlaubten Schlüssel unten sein (kein
        // roher Spaltenname aus der Anfrage!), $args['op'] eine erlaubte
        // Bedingung für den jeweiligen Feldtyp, $args['value'] der Vergleichswert.
        //
        // WICHTIG: iban/sepa_mandate sind verschlüsselt gespeichert – "enthält
        // Freitext" (LIKE) auf einem verschlüsselten Feld würde im Chiffretext
        // suchen und nie sinnvoll treffen. Deshalb sind für diese Felder nur
        // 'empty'/'not_empty' erlaubt (funktioniert, weil leere Werte nie
        // verschlüsselt werden, s. TB_Security::encrypt_member_data()).
        $field_defs = [
            'iban'          => [ 'col' => 'iban',          'type' => 'encrypted' ],
            'sepa_mandate'  => [ 'col' => 'sepa_mandate',  'type' => 'encrypted' ],
            'email'         => [ 'col' => 'email',         'type' => 'text' ],
            'phone'         => [ 'col' => 'phone',         'type' => 'text' ],
            'member_number' => [ 'col' => 'member_number', 'type' => 'text' ],
            'notes'         => [ 'col' => 'notes',         'type' => 'text' ],
            'street'        => [ 'col' => 'street',        'type' => 'text' ],
            'city'          => [ 'col' => 'city',          'type' => 'text' ],
            'zip'           => [ 'col' => 'zip',           'type' => 'text' ],
            'birthdate'     => [ 'col' => 'birthdate',     'type' => 'date_age' ],
            'entry_date'    => [ 'col' => 'entry_date',    'type' => 'date' ],
            'exit_date'     => [ 'col' => 'exit_date',     'type' => 'date' ],
            'sepa_signed'   => [ 'col' => 'sepa_signed',   'type' => 'date' ],
            'paid_via'      => [ 'col' => 'paid_via_member_id', 'type' => 'ref' ],
            'gender'        => [ 'col' => 'gender',         'type' => 'enum' ],
            'is_dual_membership' => [ 'col' => 'is_dual_membership', 'type' => 'enum' ],
        ];
        $allowed_ops = [
            'encrypted' => [ 'empty', 'not_empty' ],
            'text'      => [ 'empty', 'not_empty', 'contains' ],
            'date'      => [ 'empty', 'not_empty', 'before', 'after' ],
            'date_age'  => [ 'empty', 'not_empty', 'before', 'after', 'age_gt', 'age_lt' ],
            'ref'       => [ 'empty', 'not_empty' ],
            'enum'      => [ 'empty', 'not_empty', 'equals' ],
        ];

        if ( ! empty($args['field']) && isset( $field_defs[ $args['field'] ] ) ) {
            $def  = $field_defs[ $args['field'] ];
            $col  = 'm.' . $def['col']; // fest aus der Allow-Liste, kein User-Input
            $op   = $args['op'] ?? 'empty';
            $val  = $args['value'] ?? '';

            if ( in_array( $op, $allowed_ops[ $def['type'] ], true ) ) {
                switch ( $op ) {
                    case 'empty':
                        $where .= $def['type'] === 'ref'
                            ? " AND {$col} IS NULL"
                            : " AND ({$col} = '' OR {$col} IS NULL)";
                        break;
                    case 'not_empty':
                        $where .= $def['type'] === 'ref'
                            ? " AND {$col} IS NOT NULL"
                            : " AND ({$col} != '' AND {$col} IS NOT NULL)";
                        break;
                    case 'contains':
                        if ( $val !== '' ) {
                            $where .= " AND {$col} LIKE %s";
                            $vals[] = '%' . $wpdb->esc_like( $val ) . '%';
                        }
                        break;
                    case 'equals':
                        if ( $val !== '' ) { $where .= " AND {$col} = %s"; $vals[] = $val; }
                        break;
                    case 'before':
                        if ( $val !== '' ) { $where .= " AND {$col} < %s"; $vals[] = $val; }
                        break;
                    case 'after':
                        if ( $val !== '' ) { $where .= " AND {$col} > %s"; $vals[] = $val; }
                        break;
                    case 'age_gt': // "älter als X Jahre" = Geburtsdatum liegt VOR heute-minus-X-Jahren
                        if ( $val !== '' ) { $where .= " AND {$col} < DATE_SUB(CURDATE(), INTERVAL %d YEAR)"; $vals[] = (int) $val; }
                        break;
                    case 'age_lt': // "jünger als X Jahre"
                        if ( $val !== '' ) { $where .= " AND {$col} > DATE_SUB(CURDATE(), INTERVAL %d YEAR)"; $vals[] = (int) $val; }
                        break;
                }
            }
        }

        $sql = "SELECT m.*, c.name as category_name, g.name as group_name,
                       CONCAT(p.first_name,' ',p.last_name) as paid_via_name
                FROM {$wpdb->prefix}tb_members m
                LEFT JOIN {$wpdb->prefix}tb_member_categories c ON c.id = m.category_id
                LEFT JOIN {$wpdb->prefix}tb_member_groups g ON g.id = m.group_id
                LEFT JOIN {$wpdb->prefix}tb_members p ON p.id = m.paid_via_member_id
                WHERE $where ORDER BY {$args['orderby']} LIMIT %d OFFSET %d";
        $vals[] = $args['limit'];
        $vals[] = $args['offset'];

        $members = empty($vals) ? $wpdb->get_results($sql) : $wpdb->get_results( $wpdb->prepare($sql, $vals) );
        return array_map([TB_Security::class, 'decrypt_member'], $members);
    }

    public static function count( $status = 'active' ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tb_members WHERE status = %s", $status
        ) );
    }

    // ── Dubletten-Erkennung & Zusammenführen ────────────────────────

    /**
     * Findet mögliche Dubletten-Gruppen anhand übereinstimmender Merkmale.
     * Sortiert nach Treffsicherheit: exakte Name+Geburtsdatum-Übereinstimmung
     * zuerst, dann reine Namensgleichheit (z.B. bei fehlendem Geburtsdatum
     * nach einem fehlerhaften Import).
     *
     * @return array Liste von Gruppen, jede Gruppe ist ein Array von Mitglieds-IDs
     */
    public static function find_duplicate_groups() {
        global $wpdb;
        $table = $wpdb->prefix . 'tb_members';

        // Gruppe 1: exakte Übereinstimmung bei Vorname+Nachname+Geburtsdatum
        $exact = $wpdb->get_results(
            "SELECT GROUP_CONCAT(id ORDER BY id) as ids, COUNT(*) as cnt
             FROM {$table}
             WHERE status != 'inactive' AND birthdate IS NOT NULL
             GROUP BY LOWER(first_name), LOWER(last_name), birthdate
             HAVING cnt > 1"
        );

        // Gruppe 2: gleicher Name, aber unterschiedliches/fehlendes Geburtsdatum
        // (typisch nach einem fehlerhaften Import, bei dem ein Duplikat mit
        // leerem Geburtsdatum neu angelegt wurde statt das Original zu aktualisieren)
        $by_name = $wpdb->get_results(
            "SELECT GROUP_CONCAT(id ORDER BY id) as ids, COUNT(*) as cnt
             FROM {$table}
             WHERE status != 'inactive'
             GROUP BY LOWER(first_name), LOWER(last_name)
             HAVING cnt > 1"
        );

        // Bewusst als "keine Dubletten" markierte Gruppen laden, um sie
        // unten herauszufiltern. Vergleich erfolgt über die exakte,
        // sortierte ID-Menge – kommt später ein drittes Mitglied mit
        // gleichem Namen dazu, ist das eine neue Situation und wird
        // wieder gemeldet (die ignorierte 2er-Gruppe matched dann nicht
        // mehr exakt die neue 3er-Gruppe).
        $ignored_keys = array_flip( $wpdb->get_col(
            "SELECT member_ids FROM {$wpdb->prefix}tb_duplicate_ignores"
        ) );

        $groups = [];
        $seen_ids = [];

        foreach ( array_merge($exact, $by_name) as $row ) {
            $ids = array_map('absint', explode(',', $row->ids));
            sort($ids);
            $key = implode(',', $ids);
            if ( isset($seen_ids[$key]) ) continue; // Gruppe schon erfasst
            if ( isset($ignored_keys[$key]) ) continue; // bewusst als "keine Dublette" markiert
            $seen_ids[$key] = true;
            $groups[] = $ids;
        }

        return $groups;
    }

    /**
     * Markiert eine Gruppe von Mitgliedern dauerhaft als "keine Dubletten"
     * (z.B. Vater/Sohn oder Zwillinge mit identischem Namen). Die Gruppe
     * wird danach von find_duplicate_groups() nicht mehr vorgeschlagen.
     */
    public static function ignore_duplicate_group( array $ids, $note = '' ) {
        global $wpdb;
        $ids = array_map('absint', $ids);
        sort($ids);
        $key = implode(',', $ids);

        // Nicht doppelt eintragen
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tb_duplicate_ignores WHERE member_ids = %s", $key
        ) );
        if ( $exists ) return (int) $exists;

        $wpdb->insert( $wpdb->prefix . 'tb_duplicate_ignores', [
            'member_ids' => $key,
            'ignored_by' => get_current_user_id(),
            'note'       => sanitize_text_field($note),
        ] );
        return $wpdb->insert_id;
    }

    /**
     * Entfernt eine zuvor gesetzte "keine Dubletten"-Markierung wieder,
     * z.B. falls sie versehentlich gesetzt wurde. Die Gruppe taucht dann
     * beim nächsten Aufruf wieder in der Dubletten-Übersicht auf.
     */
    public static function unignore_duplicate_group( $ignore_id ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'tb_duplicate_ignores', ['id' => absint($ignore_id)] );
    }

    /**
     * Liste aller aktuell ignorierten Gruppen mit Mitgliedsdetails,
     * für die Verwaltungsansicht im Backend.
     */
    public static function get_ignored_duplicate_groups() {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT i.*, u.display_name as ignored_by_name
             FROM {$wpdb->prefix}tb_duplicate_ignores i
             LEFT JOIN {$wpdb->users} u ON u.ID = i.ignored_by
             ORDER BY i.ignored_at DESC"
        );
        foreach ( $rows as $row ) {
            $ids = array_map('absint', explode(',', $row->member_ids));
            $row->members = self::get_duplicate_group_members( $ids );
        }
        return $rows;
    }

    /**
     * Lädt alle Mitglieder einer Dubletten-Gruppe mit vollständigen,
     * entschlüsselten Daten – für die Merge-Ansicht im Backend.
     */
    public static function get_duplicate_group_members( array $ids ) {
        $members = [];
        foreach ( $ids as $id ) {
            $m = self::get( $id );
            if ( $m ) $members[] = $m;
        }
        return $members;
    }

    /**
     * Felder, die beim Zusammenführen feldweise auswählbar sind.
     * (Technische/Meta-Felder wie id, created_at sind ausgeschlossen.)
     */
    public static function mergeable_fields() {
        return [
            'member_number'   => 'Mitglieds-Nr.',
            'first_name'      => 'Vorname',
            'last_name'       => 'Nachname',
            'email'           => 'E-Mail',
            'phone'           => 'Telefon',
            'mobile'          => 'Mobil',
            'birthdate'       => 'Geburtsdatum',
            'gender'          => 'Geschlecht',
            'street'          => 'Straße',
            'zip'             => 'PLZ',
            'city'            => 'Ort',
            'category_id'     => 'Kategorie',
            'group_id'        => 'Gruppe',
            'entry_date'      => 'Eintrittsdatum',
            'exit_date'       => 'Austrittsdatum',
            'entry_reason'    => 'Eintrittsgrund',
            'exit_reason'     => 'Austrittsgrund',
            'membership_type' => 'Mitgliedschaftsart',
            'status'          => 'Status',
            'iban'            => 'IBAN',
            'bic'             => 'BIC',
            'account_holder'  => 'Kontoinhaber',
            'sepa_mandate'    => 'SEPA-Mandats-Nr.',
            'sepa_signed'     => 'SEPA unterzeichnet',
            'notes'           => 'Notizen',
        ];
    }

    /**
     * Führt zwei (oder mehr) Mitgliedsdatensätze zusammen.
     *
     * @param int   $keep_id     ID des Datensatzes, der erhalten bleibt
     * @param array $remove_ids  IDs der Datensätze, die danach gelöscht werden
     * @param array $field_values Feldweise gewählte Werte, z.B. ['email' => 'a@b.de', ...]
     *                            Werte werden 1:1 in den keep_id-Datensatz übernommen.
     * @return true|WP_Error
     */
    public static function merge_members( $keep_id, array $remove_ids, array $field_values ) {
        global $wpdb;
        $keep_id = absint($keep_id);
        $remove_ids = array_filter(array_map('absint', $remove_ids), fn($id) => $id !== $keep_id);

        if ( ! $keep_id || empty($remove_ids) ) {
            return new WP_Error('invalid_merge', 'Ungültige Auswahl für die Zusammenführung.');
        }

        // Nur bekannte, zusammenführbare Felder übernehmen (keine fremden Keys einschleusen)
        $allowed = array_keys( self::mergeable_fields() );
        $update  = [];
        foreach ( $field_values as $field => $value ) {
            if ( in_array($field, $allowed, true) ) {
                $update[$field] = $value;
            }
        }

        // Sensible Felder vor dem Schreiben verschlüsseln (wie beim normalen Speichern)
        if ( ! empty($update) ) {
            $update = TB_Security::encrypt_member_data( $update );
            $wpdb->update( $wpdb->prefix . 'tb_members', $update, ['id' => $keep_id] );
        }

        // Verknüpfte Daten der zu entfernenden Datensätze auf den verbleibenden umhängen,
        // damit Buchungs-/Beitrags-/Arbeitsstunden-Historie nicht verloren geht.
        foreach ( $remove_ids as $rid ) {
            $wpdb->update( $wpdb->prefix . 'tb_bookings',     ['member_id' => $keep_id], ['member_id' => $rid] );
            $wpdb->update( $wpdb->prefix . 'tb_fee_records',  ['member_id' => $keep_id], ['member_id' => $rid] );
            $wpdb->update( $wpdb->prefix . 'tb_work_hours',   ['member_id' => $keep_id], ['member_id' => $rid] );
            $wpdb->update( $wpdb->prefix . 'tb_member_notes', ['member_id' => $keep_id], ['member_id' => $rid] );
            $wpdb->update( $wpdb->prefix . 'tb_join_submissions', ['member_id' => $keep_id], ['member_id' => $rid] );
        }

        // Doppelte Beitragsrecords desselben Jahres nach dem Umhängen bereinigen
        // (jeder Datensatz hatte vorher evtl. einen eigenen Jahresbeitrag-Eintrag)
        $dupe_years = $wpdb->get_col( $wpdb->prepare(
            "SELECT year FROM {$wpdb->prefix}tb_fee_records WHERE member_id = %d GROUP BY year HAVING COUNT(*) > 1",
            $keep_id
        ) );
        foreach ( $dupe_years as $year ) {
            // Den ältesten Eintrag behalten, restliche löschen
            $fee_ids = $wpdb->get_col( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}tb_fee_records WHERE member_id = %d AND year = %d ORDER BY id ASC",
                $keep_id, $year
            ) );
            array_shift($fee_ids); // ersten (ältesten) behalten
            if ( ! empty($fee_ids) ) {
                $placeholders = implode(',', array_fill(0, count($fee_ids), '%d'));
                $wpdb->query( $wpdb->prepare(
                    "DELETE FROM {$wpdb->prefix}tb_fee_records WHERE id IN ($placeholders)",
                    $fee_ids
                ) );
            }
        }

        // Entfernte Datensätze endgültig löschen
        foreach ( $remove_ids as $rid ) {
            self::hard_delete( $rid );
        }

        return true;
    }

    /** Plausibilitätsprüfung der Formulareingabe (Backend). Liefert Fehlertext oder ''. */
    public static function input_problem( array $d ) {
        $bd = trim( (string) ( $d['birthdate'] ?? '' ) );
        if ( $bd !== '' && ( $p = TB_Security::birthdate_problem( $bd ) ) ) return $p;
        $en = trim( (string) ( $d['entry_date'] ?? '' ) ); $ex = trim( (string) ( $d['exit_date'] ?? '' ) );
        if ( $en !== '' && $ex !== '' && $ex < $en ) return 'Das Austrittsdatum liegt vor dem Eintrittsdatum.';
        $zip = trim( (string) ( $d['zip'] ?? '' ) );
        if ( $zip !== '' && ! preg_match( '/^\d{5}$/', $zip ) ) return 'Die Postleitzahl muss aus genau 5 Ziffern bestehen.';
        return '';
    }

    /** Aktive Mitglieder, deren gespeicherte IBAN die Prüfung (Länge, Prüfziffer) nicht besteht: [['id'=>,'name'=>,'iban'=>maskiert,'len'=>]]. */
    public static function invalid_ibans() {
        global $wpdb; $out = [];
        $rows = $wpdb->get_results( "SELECT id, first_name, last_name, iban FROM {$wpdb->prefix}tb_members WHERE status = 'active' AND iban != '' AND iban IS NOT NULL" );
        foreach ( (array) $rows as $r ) {
            $iban = strtoupper( preg_replace( '/\s+/', '', (string) TB_Security::decrypt( (string) $r->iban ) ) );
            if ( $iban === '' || TB_Security::validate_iban( $iban ) ) continue;
            $out[] = [ 'id' => (int) $r->id, 'name' => trim( $r->first_name . ' ' . $r->last_name ), 'iban' => strlen( $iban ) > 8 ? substr( $iban, 0, 4 ) . '…' . substr( $iban, -3 ) : $iban, 'len' => strlen( $iban ) ];
        }
        return $out;
    }

    public static function create( $data ) {
        global $wpdb;
        $data = self::sanitize( $data );

        // Auto-Mitgliedsnummer wenn leer
        if ( empty($data['member_number']) ) {
            $max = (int) $wpdb->get_var("SELECT MAX(CAST(member_number AS UNSIGNED)) FROM {$wpdb->prefix}tb_members");
            $data['member_number'] = str_pad( $max + 1, 4, '0', STR_PAD_LEFT );
        }

        // Mandatsreferenz automatisch vergeben, wenn eine IBAN da ist, aber
        // noch keine Referenz mitgegeben wurde (z.B. neu erfasstes Mitglied
        // mit Bankverbindung ohne manuell eingetragene Mandatsreferenz).
        if ( ! empty($data['iban']) && empty($data['sepa_mandate']) ) {
            $generated = self::generate_sepa_mandate( $data['first_name'] ?? '', $data['last_name'] ?? '' );
            if ( $generated ) $data['sepa_mandate'] = $generated;
        }

        // Vorgabe des Vorstands: "Unterschrieben am" = Datum des Eintritts.
        // Nur setzen, wenn eine IBAN vorliegt (sonst kein Mandat) und noch
        // kein eigenes Unterschriftsdatum angegeben wurde.
        if ( ! empty($data['iban']) && empty($data['sepa_signed']) && ! empty($data['entry_date']) ) {
            $data['sepa_signed'] = $data['entry_date'];
        }

        // WP-User anlegen wenn E-Mail angegeben
        if ( ! empty($data['email']) && empty($data['wp_user_id']) ) {
            $existing = get_user_by('email', $data['email']);
            if ( $existing ) {
                $data['wp_user_id'] = $existing->ID;
                // Sicherstellen dass Rolle nur subscriber ist (keine Admin-Eskalation)
                $user = new WP_User( $existing->ID );
                if ( ! $user->has_cap('manage_options') ) {
                    $user->set_role('tb_member');
                }
            } else {
                $username = sanitize_user( strtolower($data['first_name']) . '.' . strtolower($data['last_name']) );
                $username = self::unique_username($username);
                $pw       = wp_generate_password(12);
                $uid      = wp_insert_user([
                    'user_login'   => $username,
                    'user_email'   => $data['email'],
                    'display_name' => $data['first_name'] . ' ' . $data['last_name'],
                    'first_name'   => $data['first_name'],
                    'last_name'    => $data['last_name'],
                    'user_pass'    => $pw,
                    'role'         => 'tb_member',
                ]);
                if ( ! is_wp_error($uid) ) {
                    $data['wp_user_id'] = $uid;
                    wp_new_user_notification( $uid, null, 'user' );
                }
            }
        }

        $data = TB_Security::encrypt_member_data($data);
        $wpdb->insert( $wpdb->prefix . 'tb_members', $data );
        $new_id = $wpdb->insert_id;
        if ( $new_id ) TB_Audit::log( 'create', 'member', $new_id, trim( ($data['last_name'] ?? '') . ', ' . ($data['first_name'] ?? '') ) );
        return $new_id ?: new WP_Error('db_error', 'Mitglied konnte nicht gespeichert werden.');
    }

    public static function update( $id, $data ) {
        global $wpdb;
        $data = self::sanitize( $data );

        if ( ! empty($data['iban']) && empty($data['sepa_mandate']) ) {
            $names = $wpdb->get_row( $wpdb->prepare(
                "SELECT first_name, last_name FROM {$wpdb->prefix}tb_members WHERE id = %d", $id
            ) );
            $first = $data['first_name'] ?? ( $names->first_name ?? '' );
            $last  = $data['last_name']  ?? ( $names->last_name  ?? '' );
            $generated = self::generate_sepa_mandate( $first, $last, '001', $id );
            if ( $generated ) $data['sepa_mandate'] = $generated;
        }

        // Vorgabe des Vorstands: "Unterschrieben am" = Datum des Eintritts.
        if ( ! empty($data['iban']) && empty($data['sepa_signed']) ) {
            $entry_date = $data['entry_date'] ?? null;
            if ( ! $entry_date ) {
                $entry_date = $wpdb->get_var( $wpdb->prepare(
                    "SELECT entry_date FROM {$wpdb->prefix}tb_members WHERE id = %d", $id
                ) );
            }
            if ( $entry_date ) $data['sepa_signed'] = $entry_date;
        }

        // Änderungen für das Protokoll VOR der Verschlüsselung ermitteln.
        $old_row     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_members WHERE id = %d", $id ) );
        $old_decoded = $old_row ? TB_Security::decrypt_member( $old_row ) : null;
        $audit_changes = $old_decoded ? TB_Audit::diff_member( $old_decoded, $data ) : [];

        $data = TB_Security::encrypt_member_data($data);
        $wpdb->update( $wpdb->prefix . 'tb_members', $data, ['id' => $id] );

        if ( $audit_changes && $old_decoded ) {
            TB_Audit::log( 'update', 'member', $id, trim( $old_decoded->last_name . ', ' . $old_decoded->first_name ), $audit_changes );
        }
        return $id;
    }

    public static function delete( $id ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT last_name, first_name FROM {$wpdb->prefix}tb_members WHERE id = %d", $id ) );
        $wpdb->update( $wpdb->prefix . 'tb_members',
            ['status' => 'inactive', 'exit_date' => date('Y-m-d')],
            ['id' => $id]
        );
        if ( $row ) TB_Audit::log( 'deactivate', 'member', $id, $row->last_name . ', ' . $row->first_name );
    }

    /**
     * Endgültiges Löschen – entfernt Mitglied und alle verknüpften Daten.
     */
    public static function hard_delete( $id ) {
        global $wpdb;
        $id = absint($id);
        if ( ! $id ) return;

        $row = $wpdb->get_row( $wpdb->prepare( "SELECT last_name, first_name, member_number FROM {$wpdb->prefix}tb_members WHERE id = %d", $id ) );
        if ( $row ) TB_Audit::log( 'delete', 'member', $id, $row->last_name . ', ' . $row->first_name, [ 'Mitgliedsnummer' => $row->member_number, 'Hinweis' => 'Endgültig gelöscht inkl. Beiträge, Arbeitsstunden, Notizen' ] );

        // Verknüpfte Daten zuerst löschen
        $wpdb->delete( $wpdb->prefix . 'tb_fee_records',   ['member_id' => $id] );
        $wpdb->delete( $wpdb->prefix . 'tb_work_hours',    ['member_id' => $id] );
        $wpdb->delete( $wpdb->prefix . 'tb_member_notes',  ['member_id' => $id] );

        // Buchungen: nicht löschen, aber member_id auf NULL setzen
        $wpdb->update( $wpdb->prefix . 'tb_bookings',
            ['member_id' => null],
            ['member_id' => $id]
        );

        // Mitglied löschen
        $wpdb->delete( $wpdb->prefix . 'tb_members', ['id' => $id] );
    }

    /**
     * Vergibt allen Mitgliedern fortlaufende 4-stellige Nummern (0001, 0002, …)
     * sortiert nach last_name, first_name.
     * Gibt die Anzahl aktualisierter Datensätze zurück.
     */
    public static function reassign_numbers() {
        global $wpdb;
        $members = $wpdb->get_results(
            "SELECT id FROM {$wpdb->prefix}tb_members ORDER BY last_name ASC, first_name ASC, id ASC"
        );
        $count = 0;
        foreach ( $members as $i => $m ) {
            $number = str_pad( $i + 1, 4, '0', STR_PAD_LEFT );
            $wpdb->update( $wpdb->prefix . 'tb_members',
                ['member_number' => $number],
                ['id' => $m->id]
            );
            $count++;
        }
        return $count;
    }

    // ── Import ───────────────────────────────────────────────────

    /**
     * Importiert/Aktualisiert Mitglieder aus einer TCRW-Excel-Datei.
     * Verwendet PhpSpreadsheet wenn verfügbar, sonst CSV-Fallback.
     *
     * @param string $filepath  Pfad zur .xlsx Datei (tmp_name)
     * @param string $mode      'update' oder 'new_only'
     * @param bool   $fees      Jahresbeiträge importieren
     * @param bool   $workhours Arbeitsstunden importieren
     */
    /**
     * Erkennt typische Anzeichen einer Excel-Spaltenverschiebung beim Import:
     * - "Nachname" sieht aus wie eine IBAN (zwei Buchstaben + viele Ziffern)
     * - "E-Mail" enthält kein @-Zeichen, sieht aber wie eine Adresse aus
     */
    private static function looks_like_shifted_row( $last_name, $first_name, $email ) {
        // IBAN-Muster: 2 Buchstaben (Ländercode) + 2 Ziffern + weitere alphanumerische Zeichen, min. 15 Zeichen gesamt
        if ( preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,}/', strtoupper(str_replace(' ', '', $last_name))) ) {
            return true;
        }
        // E-Mail-Feld ohne @, aber mit typischen Adress-Mustern (Hausnummer am Ende)
        if ( $email !== '' && strpos($email, '@') === false && preg_match('/\d+\s*$/', trim($email)) ) {
            return true;
        }
        return false;
    }

    public static function import_excel( $filepath, $mode = 'update', $fees = true, $workhours = true, $map = null ) {
        // PhpSpreadsheet ist in vielen WP-Hosts nicht verfügbar
        // Wir nutzen eine native XLSX-Lesefunktion
        if ( is_array( $map ) && ( $map['ext'] ?? '' ) === 'csv' ) {
            $raw = self::read_csv_raw( $filepath );
            $rows = is_wp_error( $raw ) ? $raw : self::map_rows( $raw['rows'], $map );
        } else {
            $rows = self::read_xlsx( $filepath, $map );
        }
        if ( is_wp_error($rows) ) return $rows;

        global $wpdb;
        $table   = $wpdb->prefix . 'tb_members';
        $cat_tbl = $wpdb->prefix . 'tb_member_categories';
        $fee_tbl = $wpdb->prefix . 'tb_fee_records';
        $wh_tbl  = $wpdb->prefix . 'tb_work_hours';
        $year    = (int) date('Y');

        // Kategorie-Map
        $cat_map = [];
        foreach ( $wpdb->get_results("SELECT id, name FROM {$cat_tbl}") as $c ) {
            $cat_map[$c->name] = (int)$c->id;
        }

        $imported = 0; $updated = 0; $skipped = 0; $errors = [];

        foreach ( $rows as $m ) {
            $first = (string)($m['first_name'] ?? '');
            $last  = (string)($m['last_name']  ?? '');
            if ( !$first || !$last ) { $skipped++; continue; }

            // Plausibilitätsprüfung: erkennt Zeilen, bei denen Excel-Spalten
            // verschoben gelesen wurden (z.B. IBAN im Nachname-Feld, Adresse
            // im E-Mail-Feld). Solche Zeilen werden übersprungen statt
            // fehlerhafte Daten anzulegen – besser eine manuelle Nacharbeit
            // als stillschweigend falsche Mitgliedsdaten in der DB.
            if ( self::looks_like_shifted_row( $last, $first, (string)($m['email'] ?? '') ) ) {
                $errors[] = "{$last}, {$first}: Zeile übersprungen – Spalten scheinen verschoben (IBAN/Adresse im falschen Feld). Bitte Excel-Zeile manuell prüfen.";
                $skipped++;
                continue;
            }

            $category_id = $cat_map[$m['membership_type'] ?? ''] ?? null;
            // Assistent: eigene Zuordnung „Wert in der Datei → Mitgliedsart“ hat Vorrang
            if ( is_array( $map ) && isset( $map['categories'] ) && (string) ( $m['membership_type'] ?? '' ) !== '' ) {
                $cid = (int) ( $map['categories'][ (string) $m['membership_type'] ] ?? 0 );
                $category_id = $cid > 0 ? $cid : null;
            }
            $birthdate   = (string)($m['birthdate'] ?? '');

            // Existing member?
            // WICHTIG: Bei leerer member_number in der Importzeile (z.B. eine
            // Update-Datei, die gar keine Mitgliedsnummer mitliefert) darf
            // NICHT gegen member_number='' verglichen werden – sonst matcht
            // das fälschlich jedes bestehende Mitglied mit ebenfalls leerer
            // Mitgliedsnummer, unabhängig vom tatsächlichen Namen.
            $row_member_number = (string)($m['member_number'] ?? '');
            if ( $row_member_number !== '' ) {
                $existing_id = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE (first_name=%s AND last_name=%s AND (birthdate=%s OR birthdate IS NULL))
                        OR member_number=%s LIMIT 1",
                    $first, $last, $birthdate ?: '0000-00-00', $row_member_number
                ) );
            } else {
                $existing_id = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE first_name=%s AND last_name=%s AND (birthdate=%s OR birthdate IS NULL) LIMIT 1",
                    $first, $last, $birthdate ?: '0000-00-00'
                ) );
            }

            $data = [
                'first_name'      => $first,
                'last_name'       => $last,
                'email'           => (string)($m['email']          ?? ''),
                'phone'           => (string)($m['phone']          ?? ''),
                'birthdate'       => $birthdate ?: null,
                'gender'          => (string)($m['gender']         ?? ''),
                'street'          => (string)($m['street']         ?? ''),
                'zip'             => (string)($m['zip']            ?? ''),
                'city'            => (string)($m['city']           ?? ''),
                'entry_date'      => (string)($m['entry_date']     ?? '') ?: null,
                'exit_date'       => (string)($m['exit_date']      ?? '') ?: null,
                'entry_reason'    => (string)($m['entry_reason']   ?? ''),
                'exit_reason'     => (string)($m['exit_reason']    ?? ''),
                'membership_type' => (string)($m['membership_type']?? ''),
                'status'          => (string)($m['status']         ?? 'active'),
                'category_id'     => $category_id,
                'notes'           => (string)($m['notes']          ?? ''),
            ];

            // Encrypt IBAN if present
            $iban = strtoupper( preg_replace( '/\s+/', '', (string)($m['iban'] ?? '') ) );
            if ( $iban !== '' && ! TB_Security::validate_iban( $iban ) ) {
                $errors[] = sprintf( '%s: IBAN ungültig (Länge/Prüfziffer) – nicht übernommen.', trim( $first . ' ' . $last ) );
                $iban = '';
            }

            // Mandatsreferenz automatisch vergeben, wenn die Import-Datei
            // eine IBAN aber keine Mandatsreferenz mitliefert.
            $sepa_mandate_value = (string)($m['sepa_mandate'] ?? '');
            if ( $iban && ! $sepa_mandate_value ) {
                $generated = self::generate_sepa_mandate( $first, $last, '001', (int) $existing_id );
                if ( $generated ) $sepa_mandate_value = $generated;
            }

            if ( $iban && class_exists('TB_Security') ) {
                $data['iban']           = TB_Security::encrypt($iban);
                $data['bic']            = ! empty($m['bic'])            ? TB_Security::encrypt((string)$m['bic'])            : '';
                $data['account_holder'] = ! empty($m['account_holder']) ? TB_Security::encrypt((string)$m['account_holder']) : '';
                $data['sepa_mandate']   = $sepa_mandate_value ? TB_Security::encrypt($sepa_mandate_value) : '';
            } elseif ( $iban ) {
                $data['iban']           = $iban;
                $data['bic']            = (string)($m['bic']            ?? '');
                $data['account_holder'] = (string)($m['account_holder'] ?? '');
                $data['sepa_mandate']   = $sepa_mandate_value;
            }
            $data['sepa_signed'] = (string)($m['sepa_signed'] ?? '') ?: null;

            // Vorgabe des Vorstands: "Unterschrieben am" = Datum des Eintritts,
            // falls die Import-Zeile kein eigenes Unterschriftsdatum mitliefert.
            if ( $iban && ! $data['sepa_signed'] ) {
                $entry_date_fallback = $data['entry_date'] ?? null;
                if ( ! $entry_date_fallback && $existing_id ) {
                    $entry_date_fallback = $wpdb->get_var( $wpdb->prepare(
                        "SELECT entry_date FROM {$table} WHERE id = %d", $existing_id
                    ) );
                }
                if ( $entry_date_fallback ) $data['sepa_signed'] = $entry_date_fallback;
            }

            if ( $existing_id && in_array( $mode, ['update', 'update_only'], true ) ) {
                // KRITISCH: Nur tatsächlich in der Import-Zeile befüllte Felder
                // überschreiben. Vorher wurde hier das komplette $data-Array
                // geschrieben – eine Zeile, die z.B. nur IBAN+Mandatsreferenz
                // nachträgt und Status/E-Mail/Geburtsdatum/Kategorie leer lässt,
                // hat diese vorhandenen Werte stillschweigend auf leer/NULL
                // zurückgesetzt (z.B. ein aktives Mitglied verlor seinen Status
                // und tauchte danach nicht mehr in der Standardansicht auf).
                $raw_nonempty = [
                    'email'           => (string)($m['email']           ?? '') !== '',
                    'phone'           => (string)($m['phone']           ?? '') !== '',
                    'birthdate'       => (string)($m['birthdate']       ?? '') !== '',
                    'gender'          => (string)($m['gender']          ?? '') !== '',
                    'street'          => (string)($m['street']          ?? '') !== '',
                    'zip'             => (string)($m['zip']             ?? '') !== '',
                    'city'            => (string)($m['city']            ?? '') !== '',
                    'entry_date'      => (string)($m['entry_date']      ?? '') !== '',
                    'exit_date'       => (string)($m['exit_date']       ?? '') !== '',
                    'entry_reason'    => (string)($m['entry_reason']    ?? '') !== '',
                    'exit_reason'     => (string)($m['exit_reason']     ?? '') !== '',
                    'membership_type' => (string)($m['membership_type'] ?? '') !== '',
                    'category_id'     => (string)($m['membership_type'] ?? '') !== '',
                    'status'          => (string)($m['status']          ?? '') !== '',
                    'notes'           => (string)($m['notes']           ?? '') !== '',
                    'sepa_signed'     => (string)($m['sepa_signed']     ?? '') !== '' || ! empty( $entry_date_fallback ?? null ),
                ];
                $update_data = $data;
                foreach ( $raw_nonempty as $field => $keep ) {
                    if ( ! $keep ) unset( $update_data[ $field ] );
                }
                $wpdb->update( $table, $update_data, ['id' => $existing_id] );
                $member_id = (int)$existing_id;
                $updated++;
            } elseif ( ! $existing_id && $mode === 'update_only' ) {
                // Sicherheitsnetz für schmale "Patch-Dateien" (z.B. nur
                // Name+Geschlecht oder nur Name+IBAN): Kein Treffer heißt
                // hier bewusst "überspringen", nicht "neuen fast leeren
                // Datensatz anlegen". Verhindert Karteileichen mit leerer
                // Adresse/Kontaktdaten, falls das Matching (Name+Geburtsdatum)
                // z.B. wegen eines abweichenden Geburtsdatums fehlschlägt.
                $skipped++;
                continue;
            } elseif ( ! $existing_id ) {
                $data['member_number'] = (string)($m['member_number'] ?? '');
                $data['imported_at']   = current_time('mysql');
                if ( ! $wpdb->insert($table, $data) ) {
                    $errors[] = "$last, $first: " . ($wpdb->last_error ?: 'DB-Fehler');
                    continue;
                }
                $member_id = (int)$wpdb->insert_id;
                $imported++;
            } else {
                $skipped++;
                continue;
            }

            // Beiträge
            if ( $fees ) {
                $fee_plan = (float)($m['annual_fee_plan'] ?? 0);
                $fee_is   = (float)($m['annual_fee_is']   ?? 0);
                if ( $fee_plan > 0 ) {
                    $exists_fee = $wpdb->get_var($wpdb->prepare(
                        "SELECT id FROM {$fee_tbl} WHERE member_id=%d AND year=%d", $member_id, $year));
                    $fee_status = ($fee_is >= $fee_plan) ? 'paid' : 'open';
                    if ( $exists_fee ) {
                        $wpdb->update($fee_tbl, ['amount'=>$fee_plan,'status'=>$fee_status], ['id'=>$exists_fee]);
                    } else {
                        $wpdb->insert($fee_tbl, [
                            'member_id'=>$member_id,'category_id'=>$category_id,'year'=>$year,
                            'amount'=>$fee_plan,'due_date'=>$year.'-03-31',
                            'paid_date'=>($fee_status==='paid'?$year.'-03-06':null),
                            'status'=>$fee_status,'payment_method'=>'sepa',
                        ]);
                    }
                }
            }

            // Arbeitsstunden
            if ( $workhours ) {
                $wh_done = (float)($m['work_hours_done'] ?? 0);
                if ( $wh_done > 0 ) {
                    $exists_wh = $wpdb->get_var($wpdb->prepare(
                        "SELECT id FROM {$wh_tbl} WHERE member_id=%d AND date='%s' AND description='Import Mitgliederliste %d'",
                        $member_id, $year.'-01-01', $year));
                    if ( ! $exists_wh ) {
                        $wpdb->insert($wh_tbl, [
                            'member_id'=>$member_id,'date'=>$year.'-01-01',
                            'hours'=>$wh_done,'description'=>"Import Mitgliederliste {$year}",
                            'confirmed_by'=>get_current_user_id(),'confirmed_at'=>current_time('mysql'),
                        ]);
                    }
                }
            }
        }

        return compact('imported','updated','skipped','errors');
    }

    /** Rohdaten für den Import-Assistenten: [ 'headers' => [...], 'rows' => [ [Überschrift => Wert] ] ] (XLSX oder CSV). */
    public static function read_raw( $filepath, $ext ) {
        return strtolower( $ext ) === 'csv' ? self::read_csv_raw( $filepath ) : self::read_xlsx( $filepath, 'raw' );
    }

    /** CSV lesen: Trennzeichen (; , Tab) und Zeichensatz (UTF-8 / Windows-1252) werden erkannt. */
    private static function read_csv_raw( $filepath ) {
        if ( ! file_exists( $filepath ) ) return new WP_Error( 'no_file', 'Datei nicht gefunden.' );
        $content = file_get_contents( $filepath );
        if ( $content === false || trim( $content ) === '' ) return new WP_Error( 'empty', 'Die Datei ist leer.' );
        if ( substr( $content, 0, 3 ) === "\xEF\xBB\xBF" ) $content = substr( $content, 3 );
        if ( ! preg_match( '//u', $content ) ) $content = function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( $content, 'UTF-8', 'Windows-1252' ) : utf8_encode( $content );
        $first = strtok( $content, "\n" ); $best = ';'; $bn = -1;
        foreach ( [ ';', ',', "\t" ] as $d ) { $n = substr_count( (string) $first, $d ); if ( $n > $bn ) { $bn = $n; $best = $d; } }
        $h = fopen( 'php://temp', 'r+' ); fwrite( $h, $content ); rewind( $h );
        $headers = fgetcsv( $h, 0, $best ); if ( ! $headers ) { fclose( $h ); return new WP_Error( 'empty', 'Die Datei enthält keine Kopfzeile.' ); }
        $headers = array_map( function ( $v ) { return trim( (string) $v ); }, $headers ); $rows = [];
        while ( ( $r = fgetcsv( $h, 0, $best ) ) !== false ) {
            if ( count( $r ) === 1 && trim( (string) $r[0] ) === '' ) continue;
            $assoc = []; foreach ( $headers as $i => $hd ) $assoc[ $hd ] = isset( $r[ $i ] ) ? trim( (string) $r[ $i ] ) : '';
            $rows[] = $assoc;
        }
        fclose( $h );
        return [ 'headers' => $headers, 'rows' => $rows ];
    }

    /**
     * Liest eine XLSX-Datei ohne externe Library (ZIP + XML parsing).
     * Gibt Array von assoziativen Arrays zurück (erste Zeile = Header).
     */
    private static function read_xlsx( $filepath, $map = null ) {
        if ( ! file_exists($filepath) ) return new WP_Error('no_file','Datei nicht gefunden.');

        // XLSX ist ein ZIP-Archiv
        $zip = new ZipArchive();
        if ( $zip->open($filepath) !== true ) {
            return new WP_Error('bad_zip','Datei konnte nicht geöffnet werden (kein gültiges XLSX).');
        }

        // Shared strings (für String-Zellen)
        // KRITISCH: Jeder <si>-Eintrag kann mehrere <r>-Runs mit jeweils
        // eigenem <t>-Tag enthalten (Rich Text, z.B. teilweise fett
        // formatierter Text). Ein <si> = EIN logischer String-Eintrag im
        // Index, unabhängig davon wie viele <t>-Tags er enthält. Früher
        // wurden alle <t>-Tags flach gezählt – sobald irgendwo in der
        // Datei ein Rich-Text-Eintrag mit 2 <t>-Tags vorkam, verschoben
        // sich ALLE nachfolgenden Indizes um 1, wodurch z.B. Vorname und
        // Nachname systematisch vertauscht/verschoben wurden.
        $shared_strings = [];
        $ss_xml = $zip->getFromName('xl/sharedStrings.xml');
        if ( $ss_xml ) {
            $ss_dom = new DOMDocument();
            @$ss_dom->loadXML($ss_xml);
            foreach ( $ss_dom->getElementsByTagName('si') as $si ) {
                $text = '';
                foreach ( $si->getElementsByTagName('t') as $t ) {
                    $text .= $t->textContent;
                }
                $shared_strings[] = $text;
            }
        }

        // Workbook auslesen, um die rId des "Mitglieder"-Sheets zu finden
        $wb_xml   = $zip->getFromName('xl/workbook.xml');
        $wb_dom   = new DOMDocument();
        @$wb_dom->loadXML($wb_xml);
        $target_rid = null;
        foreach ( $wb_dom->getElementsByTagName('sheet') as $s ) {
            if ( strtolower(trim($s->getAttribute('name'))) === 'mitglieder' ) {
                // r:id steht im "r"-Namespace, manche Parser liefern es nur über getAttributeNS
                $target_rid = $s->getAttribute('r:id') ?: $s->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                break;
            }
        }

        // rId → tatsächliche Sheet-Datei über die Relationships-Datei auflösen
        // (die rId-Nummer entspricht NICHT zwangsläufig der Dateinummer sheetN.xml).
        $sheet_file = 'sheet1.xml'; // Fallback: erstes Sheet
        if ( $target_rid ) {
            $rels_xml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if ( $rels_xml ) {
                $rels_dom = new DOMDocument();
                @$rels_dom->loadXML($rels_xml);
                foreach ( $rels_dom->getElementsByTagName('Relationship') as $rel ) {
                    if ( $rel->getAttribute('Id') === $target_rid ) {
                        $target = $rel->getAttribute('Target'); // z.B. "worksheets/sheet2.xml"
                        $sheet_file = basename( $target );
                        break;
                    }
                }
            }
        }

        $sheet_xml = $zip->getFromName("xl/worksheets/{$sheet_file}");
        $zip->close();

        if ( ! $sheet_xml ) return new WP_Error('no_sheet','Sheet "Mitglieder" nicht gefunden.');

        $dom = new DOMDocument();
        @$dom->loadXML($sheet_xml);

        $rows_data = [];
        $headers   = [];

        foreach ( $dom->getElementsByTagName('row') as $row ) {
            $row_idx     = (int)$row->getAttribute('r') - 1;
            $cells       = [];
            $next_col    = 0; // Fortlaufender Spalten-Zeiger als Fallback

            foreach ( $row->getElementsByTagName('c') as $cell ) {
                $cell_ref = $cell->getAttribute('r');
                $col_idx  = null;

                // Spalten-Index primär aus der Zelladresse (z.B. "C5" → Spalte C) lesen.
                // KRITISCH: Früher fiel ein fehlendes/unlesbares r-Attribut auf Spalte A
                // zurück, wodurch nachfolgende Zellen frühere überschrieben und sich
                // alle Felder einer Zeile systematisch verschoben (IBAN landete im
                // Namensfeld, Adresse im E-Mail-Feld etc.). Jetzt: nur verwenden,
                // wenn tatsächlich ein gültiger Spaltenbuchstabe gefunden wurde.
                if ( $cell_ref && preg_match('/^([A-Z]+)\d+$/', $cell_ref, $m_col) ) {
                    $col_letters = $m_col[1];
                    $parsed_idx  = 0;
                    foreach ( str_split($col_letters) as $ch ) {
                        $parsed_idx = $parsed_idx * 26 + (ord($ch) - ord('A') + 1);
                    }
                    $col_idx = $parsed_idx - 1;
                }

                // Fallback: Wenn kein gültiges r-Attribut vorhanden ist, die
                // Spalte aus der bisherigen Lese-Reihenfolge ableiten (XLSX
                // listet Zellen einer Zeile praktisch immer in Spalten-Reihenfolge).
                if ( $col_idx === null ) {
                    $col_idx = $next_col;
                }

                $type  = $cell->getAttribute('t');

                // Inline Strings (<c t="inlineStr"><is><t>...</t></is></c>) kommen
                // ohne <v>-Tag aus - z.B. von openpyxl oder anderen Tools erzeugte
                // XLSX-Dateien schreiben Text standardmäßig so statt über die
                // sharedStrings.xml. Ohne diesen Fall lasen alle Textzellen als
                // leerer String ein, wodurch der komplette Import stillschweigend
                // 0 Zeilen verarbeitete (0 importiert/aktualisiert/übersprungen).
                if ( $type === 'inlineStr' ) {
                    $is_tag = $cell->getElementsByTagName('is')->item(0);
                    $value  = $is_tag ? $is_tag->textContent : '';
                } else {
                    $v_tag = $cell->getElementsByTagName('v')->item(0);
                    $value = $v_tag ? $v_tag->textContent : '';
                    if ( $type === 's' ) {
                        $value = $shared_strings[(int)$value] ?? '';
                    }
                }

                $cells[$col_idx] = $value;
                $next_col = $col_idx + 1; // Zeiger für die nächste Zelle ohne r-Attribut
            }

            if ( $row_idx === 0 ) {
                $headers = $cells;
            } else {
                if ( empty($cells) ) continue;
                $assoc = [];
                foreach ( $headers as $col => $header ) {
                    $assoc[ trim((string)$header) ] = $cells[$col] ?? '';
                }
                $rows_data[] = $assoc;
            }
        }

        // Assistent: Rohdaten (Kopfzeile + Zeilen) für die Spaltenzuordnung zurückgeben
        if ( $map === 'raw' ) {
            return [ 'headers' => array_values( array_map( function ( $h ) { return trim( (string) $h ); }, $headers ) ), 'rows' => $rows_data ];
        }
        return self::map_rows( $rows_data, is_array( $map ) ? $map : null );
    }

    /**
     * Wandelt Rohzeilen (Spaltenüberschrift => Wert) in interne Felder um und normalisiert Datumswerte.
     * $map = null: bisheriges Verhalten (feste Zuordnung über map_tcrw_row, Sonderzeilen werden übersprungen).
     * $map = [ 'columns' => [ Überschrift => internes Feld ] ]: Zuordnung aus dem Import-Assistenten.
     */
    public static function map_rows( $rows_data, $map = null ) {
        $result = [];
        foreach ( $rows_data as $row ) {
            if ( $map !== null ) {
                $mapped = [];
                foreach ( $row as $hdr => $val ) {
                    $f = $map['columns'][ trim( (string) $hdr ) ] ?? '';
                    if ( $f !== '' ) $mapped[ $f ] = is_string( $val ) ? trim( $val ) : $val;
                }
            } else {
                $mapped = self::map_tcrw_row($row);
            }
            $last   = trim((string)($mapped['last_name']  ?? ''));
            $first  = trim((string)($mapped['first_name'] ?? ''));
            if ( !$last || !$first || ( $map === null && in_array($last, ['Herren 65','Eltern oder nur Zahler:'], true) ) ) continue;

            // Convert Excel date serial to Y-m-d
            foreach ( ['birthdate','entry_date','exit_date','sepa_signed'] as $df ) {
                $val = $mapped[$df] ?? '';
                if ( is_numeric($val) && (float)$val >= 1900 && (float)$val <= 2100 ) {
                    // Reine Jahreszahl (z.B. TCRW-Spalte "Eintritt" enthält oft nur
                    // das Jahr, kein volles Datum). WICHTIG: Diese Prüfung muss VOR
                    // der Excel-Serial-Umrechnung laufen – sonst wird z.B. "1988"
                    // als Serial-Nummer interpretiert und ergibt den 10.06.1905
                    // statt des Jahres 1988 (genau dieser Bug führte dazu, dass
                    // reihenweise Eintrittsdaten auf ~1905 standen).
                    $mapped[$df] = (int)$val . '-01-01';
                } elseif ( is_numeric($val) && (float)$val > 20000 ) {
                    // Echte Excel-Datumsseriennummer (Tage seit 1899-12-30).
                    // Schwelle 20000 ≈ Jahr 1954 – reale Excel-Datumswerte für
                    // Geburts-/Eintritts-/Austrittsdatum liegen so gut wie immer
                    // darüber, reine Jahreszahlen (s.o.) immer darunter.
                    $unix = ((float)$val - 25569) * 86400;
                    $mapped[$df] = date('Y-m-d', (int)$unix);
                } elseif ( $val && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$val) ) {
                    $ts = strtotime((string)$val);
                    $mapped[$df] = $ts ? date('Y-m-d', $ts) : null;
                }
            }

            $result[] = $mapped;
        }

        return $result;
    }

    /**
     * Unterstützt TCRW-Spaltenformat: Nachname, Vorname, Geb.Datum, Geschlecht,
     * Straße, PLZ, Ort, Telefon, e-mail, IBAN, Eintritt, Austritt,
     * Grund Eintritt, Grund Austritt, Mitgliedschaft, Kommentar etc.
     * Auch generisches Format: first_name, last_name, email, ...
     */
    private static function map_tcrw_row( $data ) {
        // Map TCRW column names → internal field names
        $map = [
            'nachname'         => 'last_name',
            'vorname'          => 'first_name',
            'geb.datum'        => 'birthdate',
            'geburtsdatum'     => 'birthdate',
            'geschlecht'       => 'gender',
            'straße'           => 'street',
            'strasse'          => 'street',
            'plz'              => 'zip',
            'ort'              => 'city',
            'telefon'          => 'phone',
            'e-mail'           => 'email',
            'email'            => 'email',
            'iban'             => 'iban',
            'konto inhaber'    => 'account_holder',
            'eintritt'         => 'entry_date',
            'austritt'         => 'exit_date',
            'grund eintritt'   => 'grund_eintritt',
            'grund austritt'   => 'grund_austritt',
            'mitgliedschaft'   => 'membership_type',
            'kommentar'        => 'notes',
            'id / verketten'   => 'member_number',
            'lastschrift seit' => 'sepa_signed',
        ];
        $result = [];
        foreach ($data as $key => $value) {
            $normalized = strtolower(trim($key));
            $field      = $map[$normalized] ?? $normalized;
            $result[$field] = $value;
        }
        return $result;
    }

    public static function import_csv( $filepath ) {
        if ( ! file_exists($filepath) ) return new WP_Error('no_file', 'Datei nicht gefunden.');

        $handle = fopen( $filepath, 'r' );
        if ( ! $handle ) return new WP_Error('cant_open', 'Datei konnte nicht geöffnet werden.');

        // BOM entfernen
        $bom = fread($handle, 3);
        if ( $bom !== "\xEF\xBB\xBF" ) rewind($handle);

        $headers = fgetcsv( $handle, 0, ';' );
        if ( ! $headers ) { fclose($handle); return new WP_Error('empty', 'CSV ist leer.'); }
        $headers = array_map('trim', array_map('strtolower', $headers));

        $imported = 0; $skipped = 0; $errors = [];

        while ( ($row = fgetcsv($handle, 0, ';')) !== false ) {
            if ( count($row) < 2 ) continue;
            $data = array_combine( $headers, array_map('trim', $row) );

            if ( empty($data['first_name']) || empty($data['last_name']) ) {
                $skipped++; continue;
            }

            // Duplikat-Check per E-Mail
            if ( ! empty($data['email']) ) {
                global $wpdb;
                $exists = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}tb_members WHERE email = %s", $data['email']
                ) );
                if ( $exists ) { $skipped++; continue; }
            }

            // Handle extra TCRW fields
            if (!empty($data['membership_type'])) {
                // Map membership_type to category_id if empty
                if (empty($data['category_id'])) {
                    global $wpdb;
                    $cat = $wpdb->get_var($wpdb->prepare(
                        "SELECT id FROM {$wpdb->prefix}tb_member_categories WHERE name = %s LIMIT 1",
                        $data['membership_type']
                    ));
                    if ($cat) $data['category_id'] = $cat;
                }
            }
            // Store entry/exit reason as notes if present
            $extra_notes = [];
            if (!empty($data['grund_eintritt'])) $extra_notes[] = 'Eintrittsgrund: '.$data['grund_eintritt'];
            if (!empty($data['grund_austritt'])) $extra_notes[] = 'Austrittsgrund: '.$data['grund_austritt'];
            if (!empty($extra_notes) && empty($data['notes'])) $data['notes'] = implode(' | ', $extra_notes);
            // Store fields in member extra columns
            if (!empty($data['grund_eintritt'])) $data['entry_reason'] = $data['grund_eintritt'];
            if (!empty($data['grund_austritt'])) $data['exit_reason']  = $data['grund_austritt'];
            unset($data['membership_type'], $data['grund_eintritt'], $data['grund_austritt']);

            $result = self::create( $data );
            if ( is_wp_error($result) ) { $errors[] = $data['last_name'] . ': ' . $result->get_error_message(); }
            else $imported++;
        }
        fclose($handle);
        return compact('imported', 'skipped', 'errors');
    }

    // ── CSV-Export ───────────────────────────────────────────────

    public static function export_csv( $args = [] ) {
        $members = self::get_list( array_merge(['limit' => 9999], $args) );
        $rows = [];
        $rows[] = ['Nr','Vorname','Nachname','E-Mail','Telefon','Geschlecht','Geburtsdatum','Straße','PLZ','Ort','Kategorie','Gruppe','Status','Eintrittsdatum','Austrittsdatum','IBAN','BIC','Kontoinhaber','SEPA-Mandat','Bezahlt über'];
        foreach ( $members as $m ) {
            $rows[] = [
                $m->member_number, $m->first_name, $m->last_name, $m->email, $m->phone, $m->gender,
                $m->birthdate, $m->street, $m->zip, $m->city, $m->category_name, $m->group_name, $m->status,
                $m->entry_date, $m->exit_date, $m->iban, $m->bic, $m->account_holder, $m->sepa_mandate,
                $m->paid_via_name ?? '',
            ];
        }
        return $rows;
    }

    // ── Kategorien ───────────────────────────────────────────────

    public static function get_categories( $active_only = true ) {
        global $wpdb;
        $where = $active_only ? 'WHERE is_active = 1' : '';
        return $wpdb->get_results("SELECT * FROM {$wpdb->prefix}tb_member_categories $where ORDER BY sort_order ASC");
    }

    public static function get_groups() {
        global $wpdb;
        return $wpdb->get_results("SELECT * FROM {$wpdb->prefix}tb_member_groups ORDER BY sort_order ASC");
    }

    // ── Eintritts-/Austrittsgründe (zentral gepflegte Auswahllisten) ──

    public static function get_reasons( $type ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT id, type, reason AS label FROM {$wpdb->prefix}tb_member_reasons WHERE type = %s ORDER BY reason ASC", $type
        ) );
    }

    public static function save_reason( $type, $label ) {
        global $wpdb;
        $type  = in_array($type, ['entry','exit'], true) ? $type : 'entry';
        $label = sanitize_text_field( $label );
        if ( $label === '' ) return new WP_Error('empty_label', 'Bezeichnung darf nicht leer sein.');
        $exists = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tb_member_reasons WHERE type = %s AND reason = %s", $type, $label
        ) );
        if ( $exists ) return (int) $exists;
        $wpdb->insert( $wpdb->prefix . 'tb_member_reasons', ['type' => $type, 'reason' => $label] );
        return $wpdb->insert_id;
    }

    public static function delete_reason( $id ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'tb_member_reasons', ['id' => absint($id)] );
    }

    // ── Altersstufen (zentral gepflegt, für die Statistik) ────────────

    public static function get_age_brackets() {
        global $wpdb;
        // Nach Alter sortiert (nicht nach Anlege-Reihenfolge), damit neue Stufen an der richtigen Stelle erscheinen
        return $wpdb->get_results("SELECT * FROM {$wpdb->prefix}tb_age_brackets ORDER BY min_age ASC, (max_age IS NULL) ASC, max_age ASC");
    }

    public static function save_age_bracket( $data ) {
        global $wpdb;
        $id      = absint( $data['id'] ?? 0 );
        $label   = sanitize_text_field( $data['label'] ?? '' );
        $min_age = absint( $data['min_age'] ?? 0 );
        $max_raw = trim( (string) ($data['max_age'] ?? '') );
        $max_age = $max_raw === '' ? null : absint($max_raw);

        if ( $label === '' ) return new WP_Error('empty_label', 'Bezeichnung darf nicht leer sein.');
        if ( $max_age !== null && $max_age < $min_age ) return new WP_Error('invalid_range', 'Bis-Alter darf nicht kleiner als Von-Alter sein.');
        // Keine Überschneidung mit anderen Stufen (sonst würde ein Mitglied nur in der ersten passenden gezählt)
        foreach ( self::get_age_brackets() as $b ) {
            if ( (int) $b->id === $id ) continue;
            $b_max = $b->max_age === null ? PHP_INT_MAX : (int) $b->max_age;
            $n_max = $max_age === null ? PHP_INT_MAX : $max_age;
            if ( $min_age <= $b_max && (int) $b->min_age <= $n_max ) {
                return new WP_Error( 'overlap', sprintf( 'Die Stufe überschneidet sich mit „%s“ (%d bis %s). Bitte die Grenzen anpassen.', $b->label, (int) $b->min_age, $b->max_age === null ? 'offen' : (int) $b->max_age ) );
            }
        }

        $row = ['label' => $label, 'min_age' => $min_age, 'max_age' => $max_age];
        if ( $id ) {
            $wpdb->update( $wpdb->prefix . 'tb_age_brackets', $row, ['id' => $id] );
            return $id;
        }
        $max_order = (int) $wpdb->get_var("SELECT MAX(sort_order) FROM {$wpdb->prefix}tb_age_brackets");
        $row['sort_order'] = $max_order + 1;
        $wpdb->insert( $wpdb->prefix . 'tb_age_brackets', $row );
        return $wpdb->insert_id;
    }

    public static function delete_age_bracket( $id ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'tb_age_brackets', ['id' => absint($id)] );
    }

    /**
     * Setzt ein Mitglied ordentlich auf "ausgetreten" – im Gegensatz zum
     * reinen Soft-Delete (status='inactive') wird hier zusätzlich Datum
     * und Grund des Austritts erfasst, damit der Austrittsgründe-Bericht
     * tatsächlich Daten hat.
     */
    /**
     * Regel für den Austrittstermin: Kündigung bis zum Stichtag (MM-DD, Standard
     * 30.11.) → Austritt zum 31.12. desselben Jahres, sonst zum 31.12. des
     * Folgejahres. Leerer Stichtag = immer zum nächsten 31.12.
     */
    public static function get_exit_deadline() {
        $v = TB_Database::get_setting( 'exit_notice_deadline', '11-30' );
        return preg_match( '/^\d{2}-\d{2}$/', (string) $v ) ? $v : '';
    }

    public static function calculate_planned_exit( $cancellation_date ) {
        $ts = strtotime( $cancellation_date ) ?: time();
        $y  = (int) date( 'Y', $ts );
        $deadline = self::get_exit_deadline();
        if ( $deadline && date( 'Y-m-d', $ts ) > $y . '-' . $deadline ) $y++;
        return $y . '-12-31';
    }

    /**
     * Merkt eine Kündigung vor: Mitglied bleibt bis zum geplanten Austritt
     * aktiv (und beitragspflichtig); die tägliche Prüfung setzt es danach
     * automatisch auf inaktiv. Liegt der Termin schon in der Vergangenheit,
     * wird sofort ausgetreten.
     */
    public static function schedule_exit( $id, $cancellation_date, $planned_date, $exit_reason ) {
        global $wpdb;
        $id     = absint( $id );
        $valid  = fn( $d ) => (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d );
        $cancel = $valid( $cancellation_date ) ? $cancellation_date : current_time( 'Y-m-d' );
        $plan   = $valid( $planned_date ) && $planned_date >= $cancel ? $planned_date : self::calculate_planned_exit( $cancel );
        $reason = sanitize_text_field( $exit_reason );

        $wpdb->update( $wpdb->prefix . 'tb_members', [ 'cancellation_date' => $cancel ], [ 'id' => $id ] );
        if ( $plan <= current_time( 'Y-m-d' ) ) {
            self::exit_member( $id, $plan, $reason );
            return;
        }
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT last_name, first_name FROM {$wpdb->prefix}tb_members WHERE id = %d", $id ) );
        $wpdb->update( $wpdb->prefix . 'tb_members', [ 'planned_exit_date' => $plan, 'exit_reason' => $reason ], [ 'id' => $id ] );
        if ( $row ) TB_Audit::log( 'exit_planned', 'member', $id, $row->last_name . ', ' . $row->first_name,
            [ 'Kündigung eingegangen am' => $cancel, 'Austritt geplant zum' => $plan, 'Austrittsgrund' => $reason ] );
    }

    /** Täglich: geplante Austritte, deren Termin vorbei ist, wirksam setzen. */
    public static function process_planned_exits() {
        global $wpdb;
        if ( ! TB_Modules::enabled( 'members' ) ) return;
        $today = current_time( 'Y-m-d' );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, last_name, first_name, planned_exit_date FROM {$wpdb->prefix}tb_members
             WHERE status = 'active' AND planned_exit_date IS NOT NULL AND planned_exit_date < %s", $today ) );
        foreach ( $rows as $r ) {
            $wpdb->update( $wpdb->prefix . 'tb_members', [ 'status' => 'inactive', 'exit_date' => $r->planned_exit_date ], [ 'id' => $r->id ] );
            TB_Audit::log( 'exit', 'member', $r->id, $r->last_name . ', ' . $r->first_name,
                [ 'Austrittsdatum' => $r->planned_exit_date, 'Hinweis' => 'Automatisch zum vorgemerkten Termin' ] );
        }
    }

    public static function exit_member( $id, $exit_date, $exit_reason ) {
        global $wpdb;
        $exit_date = $exit_date ?: date('Y-m-d');
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT last_name, first_name FROM {$wpdb->prefix}tb_members WHERE id = %d", $id ) );
        if ( $row ) TB_Audit::log( 'exit', 'member', $id, $row->last_name . ', ' . $row->first_name, [ 'Austrittsdatum' => $exit_date, 'Austrittsgrund' => sanitize_text_field( $exit_reason ) ] );
        $wpdb->update( $wpdb->prefix . 'tb_members', [
            'status'      => 'inactive',
            'exit_date'   => $exit_date,
            'exit_reason' => sanitize_text_field( $exit_reason ),
        ], ['id' => absint($id)] );
    }

    // ── Arbeitsstunden ───────────────────────────────────────────

    public static function get_work_hours( $member_id, $year = null ) {
        global $wpdb;
        $year  = $year ?: date('Y');
        $hours = $wpdb->get_var( $wpdb->prepare(
            "SELECT SUM(hours) FROM {$wpdb->prefix}tb_work_hours
             WHERE member_id = %d AND YEAR(date) = %d", $member_id, $year
        ) );
        return (float) ($hours ?? 0);
    }

    public static function get_work_requirement( $category_id, $year = null ) {
        global $wpdb;
        $year = $year ?: date('Y');
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_work_requirements
             WHERE (category_id = %d OR category_id IS NULL) AND year = %d
             ORDER BY category_id DESC, id DESC LIMIT 1",
            $category_id, $year
        ) );
    }

    public static function get_work_balance( $member_id, $year = null ) {
        $year   = $year ?: (int) date('Y');
        $member = self::get($member_id);
        $empty  = ['done' => 0.0, 'required' => 0.0, 'missing' => 0.0, 'penalty' => 0.0];
        if ( ! $member ) return $empty;
        $done     = self::get_work_hours($member_id, $year);
        $req      = self::get_work_requirement( (int)($member->category_id ?? 0), $year );
        $required = $req ? (float)$req->required_hours  : 0.0;
        $required = self::apply_work_hours_reductions( $required, $member, $year );
        $missing  = max(0.0, $required - $done);
        $penalty  = $req ? $missing * (float)$req->penalty_per_hour : 0.0;
        return compact('done', 'required', 'missing', 'penalty');
    }

    /**
     * Wendet die kategorie-spezifischen Ermäßigungen auf die Arbeitsstunden-
     * Pflicht an: erst die Alters-Ermäßigung (ab konfiguriertem Alter halbe
     * Stunden, ab höherem Alter ganz erlassen), danach den prozentualen
     * Zweitmitgliedschafts-Rabatt auf das Ergebnis. Alter wird zum 31.12.
     * des jeweiligen Jahres berechnet (Standard-Konvention: wer in diesem
     * Jahr das Alter erreicht, gilt für das ganze Jahr als "so alt").
     */
    private static function apply_work_hours_reductions( $required, $member, $year ) {
        if ( $required <= 0 || empty($member->category_id) ) return $required;
        $ov = self::override_for( $member, 'work', $year );   // individuelle Befreiung / Sonder-Soll geht vor allen Ermäßigungen
        if ( $ov !== null ) return round( (float) $ov, 2 );

        global $wpdb;
        $cat = $wpdb->get_row( $wpdb->prepare(
            "SELECT work_hours_halve_age, work_hours_waive_age, dual_membership_hours_discount
             FROM {$wpdb->prefix}tb_member_categories WHERE id = %d",
            $member->category_id
        ) );
        if ( ! $cat ) return $required;

        if ( ! empty($member->birthdate) ) {
            $age_at_year_end = (int) $year - (int) date('Y', strtotime($member->birthdate));
            if ( $cat->work_hours_waive_age !== null && $age_at_year_end >= (int) $cat->work_hours_waive_age ) {
                $required = 0.0;
            } elseif ( $cat->work_hours_halve_age !== null && $age_at_year_end >= (int) $cat->work_hours_halve_age ) {
                $required = $required / 2;
            }
        }

        if ( ! empty($member->is_dual_membership) && (float)$cat->dual_membership_hours_discount > 0 ) {
            $required = $required * ( 1 - min(100, (float)$cat->dual_membership_hours_discount) / 100 );
        }

        return round( $required, 2 );
    }

    // ── Beiträge ─────────────────────────────────────────────────

    /**
     * Individuelle Regelung eines Mitglieds: null = keine; sonst Betrag (Beitrag, €) bzw. Stunden-Soll (Arbeitsdienst); 0 = ganz befreit.
     * Gilt für das Jahr, wenn „bis Jahr“ leer ist oder das Jahr nicht darüber liegt.
     */
    public static function override_for( $m, $kind, $year = null ) {
        $k = $kind === 'work' ? 'work_override' : 'fee_override';
        if ( ! $m || ! isset( $m->$k ) || $m->$k === null || $m->$k === '' ) return null;
        $until = $m->{ $k . '_until' } ?? null; $year = (int) ( $year ?: date( 'Y' ) );
        if ( $until !== null && $until !== '' && $year > (int) $until ) return null;
        return max( 0.0, (float) $m->$k );
    }

    /** Beitrag eines einzelnen Postens als „erlassen“ abschließen (Begründung wird protokolliert). */
    public static function waive_fee( $fee_id, $reason = '' ) {
        global $wpdb; $t = $wpdb->prefix . 'tb_fee_records';
        $r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d AND status = 'open' AND sepa_export_id IS NULL", (int) $fee_id ) );
        if ( ! $r ) return false;
        if ( class_exists( 'TB_Bank' ) && TB_Bank::fees_locked( $r->year ) ) return false;
        $note = trim( 'Erlassen' . ( $reason !== '' ? ': ' . $reason : '' ) . ' (' . wp_get_current_user()->display_name . ', ' . current_time( 'd.m.Y' ) . ')' . ( $r->notes ? ' | ' . $r->notes : '' ) );
        $wpdb->update( $t, [ 'status' => 'waived', 'notes' => $note ], [ 'id' => $r->id ] );
        TB_Audit::log( 'update', 'member', (int) $r->member_id, 'Beitragsposten erlassen', [ 'Jahr' => $r->year, 'Betrag' => $r->amount, 'Grund' => $reason ] );
        return true;
    }

    /** Jahresbeitrag eines Mitglieds nach aktueller Kategorie und ggf. Zweitmitgliedschafts-Rabatt. */
    public static function fee_amount_for( $m, $year = null ) {
        global $wpdb;
        $ov = self::override_for( $m, 'fee', $year );
        if ( $ov !== null ) return round( (float) $ov, 2 );
        $cat = $wpdb->get_row( $wpdb->prepare( "SELECT annual_fee, dual_membership_fee_discount FROM {$wpdb->prefix}tb_member_categories WHERE id = %d", (int) $m->category_id ) );
        $amount = $cat ? (float) $cat->annual_fee : 0;
        if ( ! empty( $m->is_dual_membership ) && $cat && (float) $cat->dual_membership_fee_discount > 0 ) {
            $amount = round( $amount * ( 1 - min( 100, (float) $cat->dual_membership_fee_discount ) / 100 ), 2 );
        }
        return $amount;
    }

    /**
     * Noch OFFENE, nicht exportierte Beitragsposten an die aktuelle Kategorie/den aktuellen Tarif anpassen (Betrag und Kategorie).
     * Bezahlte, erlassene, stornierte und bereits exportierte Posten bleiben unberührt. Läuft beim Erzeugen der Beiträge und vor
     * jedem SEPA-Probelauf/-Export (Beitrag). Gibt die Zahl geänderter Posten zurück.
     */
    public static function refresh_open_fee_records( $year ) {
        global $wpdb;
        $n = 0;
        if ( class_exists( 'TB_Bank' ) && TB_Bank::fees_locked( $year ) ) return 0;
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, member_id, category_id, amount FROM {$wpdb->prefix}tb_fee_records WHERE year = %d AND status = 'open' AND sepa_export_id IS NULL", (int) $year ) );
        foreach ( (array) $rows as $r ) {
            $m = self::get( (int) $r->member_id );
            if ( ! $m ) continue;
            $amt = self::fee_amount_for( $m, $year );
            if ( self::override_for( $m, 'fee', $year ) === 0.0 ) {   // individuell befreit: offenen Posten als erlassen abschließen
                $wpdb->update( $wpdb->prefix . 'tb_fee_records', [ 'status' => 'waived', 'notes' => 'Individuell befreit: ' . ( $m->fee_override_reason ?: 'ohne Angabe' ) ], [ 'id' => $r->id ] ); $n++;
                TB_Audit::log( 'update', 'member', (int) $m->id, 'Offener Beitragsposten erlassen (individuell befreit)', [ 'Jahr' => $year, 'Betrag' => $r->amount ] );
                continue;
            }
            if ( abs( $amt - (float) $r->amount ) > 0.001 || (int) $r->category_id !== (int) $m->category_id ) {
                $wpdb->update( $wpdb->prefix . 'tb_fee_records', [ 'amount' => $amt, 'category_id' => (int) $m->category_id ], [ 'id' => $r->id ] ); $n++;
                TB_Audit::log( 'update', 'member', (int) $m->id, 'Offener Beitragsposten angepasst', [ 'Jahr' => $year, 'alt' => $r->amount, 'neu' => $amt ] );
            }
        }
        return $n;
    }

    public static function generate_fee_records( $year ) {
        global $wpdb;
        if ( class_exists( 'TB_Bank' ) && TB_Bank::fees_locked( $year ) ) return 0;
        self::refresh_open_fee_records( $year );
        $members = self::get_list(['status' => 'active', 'limit' => 9999]);
        $created = 0;
        foreach ( $members as $m ) {
            // Austritt bereits vor Beginn des Beitragsjahres wirksam → kein Beitrag mehr.
            if ( ! empty($m->planned_exit_date) && $m->planned_exit_date < $year . '-01-01' ) continue;
            // Prüfen ob schon vorhanden
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}tb_fee_records WHERE member_id = %d AND year = %d",
                $m->id, $year
            ) );
            if ( $exists ) continue;

            if ( self::override_for( $m, 'fee', $year ) === 0.0 ) continue;   // individuell befreit: kein Beitragsposten
            $amount = self::fee_amount_for( $m, $year );

            $wpdb->insert( $wpdb->prefix . 'tb_fee_records', [
                'member_id'   => $m->id,
                'category_id' => $m->category_id,
                'year'        => $year,
                'amount'      => $amount,
                'due_date'    => $year . '-03-31',
                'status'      => 'open',
            ] );
            $created++;
        }
        return $created;
    }

    /**
     * Füllt iban/bic/account_holder/sepa_mandate/sepa_signed eines Beitrags-
     * oder Arbeitsstunden-Datensatzes aus den Bankdaten des verknüpften
     * Zahlers (paid_via_member_id), falls das Mitglied selbst keine eigene
     * IBAN hat – z.B. ein Kind, dessen Beitrag über das Elternkonto läuft.
     * Die payer_*-Felder kommen roh (verschlüsselt) aus dem JOIN in
     * get_fee_records()/get_work_hours_dues() und werden hier erst
     * entschlüsselt, weil TB_Security::decrypt_member() nur die festen
     * Feldnamen iban/bic/account_holder/sepa_mandate kennt.
     */
    private static function resolve_payer_bank_details( $record ) {
        if ( empty( $record->iban ) && ! empty( $record->payer_iban ) ) {
            $record->iban           = TB_Security::decrypt( (string) $record->payer_iban );
            $record->bic            = TB_Security::decrypt( (string) ($record->payer_bic ?? '') );
            $record->account_holder = TB_Security::decrypt( (string) ($record->payer_account_holder ?? '') ) ?: $record->payer_name;
            if ( empty( $record->sepa_mandate ) ) {
                $record->sepa_mandate = TB_Security::decrypt( (string) ($record->payer_sepa_mandate ?? '') );
            }
            if ( empty( $record->sepa_signed ) ) {
                $record->sepa_signed = $record->payer_sepa_signed ?? null;
            }
            $record->paid_via_payer = true; // Für die Anzeige/Archiv: "eingezogen über X"
        }
        return $record;
    }

    public static function get_fee_records( $args = [] ) {
        global $wpdb;
        $year   = $args['year']   ?? date('Y');
        $status = $args['status'] ?? '';
        $where  = 'f.year = %d';
        $vals   = [(int)$year];
        if ( $status ) { $where .= ' AND f.status = %s'; $vals[] = $status; }
        $records = $wpdb->get_results( $wpdb->prepare(
            "SELECT f.*, CONCAT(m.first_name,' ',m.last_name) as member_name,
                    m.member_number, m.iban, m.bic, m.account_holder, m.email,
                    m.sepa_mandate, m.sepa_signed,
                    p.iban as payer_iban, p.bic as payer_bic, p.account_holder as payer_account_holder,
                    p.sepa_mandate as payer_sepa_mandate, p.sepa_signed as payer_sepa_signed,
                    CONCAT(p.first_name,' ',p.last_name) as payer_name
             FROM {$wpdb->prefix}tb_fee_records f
             JOIN {$wpdb->prefix}tb_members m ON m.id = f.member_id
             LEFT JOIN {$wpdb->prefix}tb_members p ON p.id = m.paid_via_member_id
             WHERE $where ORDER BY m.last_name ASC, m.first_name ASC",
            $vals
        ) );

        // Diese Abfrage liest iban/bic/account_holder/sepa_mandate/sepa_signed
        // per eigenem JOIN direkt aus tb_members, statt über
        // TB_Members::get()/get_list() zu laufen – deshalb hier explizit
        // entschlüsseln (sonst landet der rohe Chiffretext in der Anzeige UND
        // im SEPA-XML-Export). NB: sepa_mandate/sepa_signed fehlten hier bisher
        // komplett in der SELECT-Liste, wodurch export_sepa_xml() nie die
        // echte Mandatsreferenz/Unterschriftsdatum genutzt hat, sondern immer
        // den Platzhalter-Fallback ('M'+member_id / Ausführungsdatum).
        $records = array_map( [TB_Security::class, 'decrypt_member'], $records );
        return array_map( [self::class, 'resolve_payer_bank_details'], $records );
    }

    public static function mark_fee_paid( $fee_id, $confirmed_by = null ) {
        global $wpdb;
        if ( class_exists( 'TB_Bank' ) && TB_Bank::fees_locked( (int) $wpdb->get_var( $wpdb->prepare( "SELECT year FROM {$wpdb->prefix}tb_fee_records WHERE id = %d", (int) $fee_id ) ) ) ) return false;
        $wpdb->update( $wpdb->prefix . 'tb_fee_records', [
            'status'    => 'paid',
            'paid_date' => date('Y-m-d'),
            'paid_by'   => $confirmed_by ?: get_current_user_id(),
        ], ['id' => $fee_id] );
    }

    /**
     * Erzeugt eine SEPA-XML-Datei (pain.008.003.02) für den Lastschrifteinzug.
     */
    public static function export_sepa_xml( $year ) {
        // Beibehalten für Rückwärtskompatibilität (alter, gemeinsamer Export).
        // Neue Aufrufer sollten export_sepa_beitrag_xml()/export_sepa_arbeitsstunden_xml()
        // verwenden – die beiden Läufe (März Jahresbeitrag / November
        // Arbeitsstunden) sind organisatorisch getrennt und sollen das jetzt
        // auch technisch sein, inkl. eigenem Export-Archiv.
        return self::export_sepa_beitrag_xml( $year );
    }

    /**
     * Erzeugt Arbeitsstunden-Fälligkeiten für ein Jahr (analog generate_fee_records()).
     * Nur Kategorien mit einer hinterlegten Arbeitsstunden-Pflicht (tb_work_requirements)
     * erzeugen eine Fälligkeit, und nur wenn tatsächlich Stunden fehlen.
     */
    /**
     * Noch OFFENE, nicht exportierte Arbeitsstunden-Posten an die aktuelle Kategorie anpassen: Wechselt ein Mitglied die Kategorie
     * (z. B. von „Familie“ zu „Familienmitglied / Partner“ ohne Pflicht), wird ein früher berechneter Posten korrigiert oder entfernt.
     * Läuft beim Erzeugen der Nachzahlungen und vor jedem SEPA-Probelauf/-Export. Gibt die Zahl der geänderten Posten zurück.
     */
    public static function refresh_open_work_dues( $year ) {
        if ( class_exists( 'TB_Bank' ) && TB_Bank::fees_locked( $year ) ) return 0;
        global $wpdb;
        $n = 0;
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, member_id, amount FROM {$wpdb->prefix}tb_work_hours_dues WHERE year = %d AND status = 'open' AND sepa_export_id IS NULL", (int) $year ) );
        foreach ( (array) $rows as $open ) {
            $m = self::get( (int) $open->member_id );
            if ( ! $m ) continue;
            $bal = self::get_work_requirement( (int) $m->category_id, (int) $year ) ? self::get_work_balance( $m->id, (int) $year ) : [ 'missing' => 0, 'penalty' => 0 ];
            $amt = round( (float) $bal['penalty'], 2 );
            if ( $amt <= 0 || $bal['missing'] <= 0 ) {
                $wpdb->delete( $wpdb->prefix . 'tb_work_hours_dues', [ 'id' => $open->id ] ); $n++;
                TB_Audit::log( 'delete', 'member', (int) $m->id, 'Offener Arbeitsstunden-Posten entfernt (keine Pflicht mehr)', [ 'Jahr' => $year, 'Betrag' => $open->amount ] );
            } elseif ( abs( $amt - (float) $open->amount ) > 0.001 ) {
                $wpdb->update( $wpdb->prefix . 'tb_work_hours_dues', [ 'amount' => $amt, 'missing_hours' => $bal['missing'] ], [ 'id' => $open->id ] ); $n++;
                TB_Audit::log( 'update', 'member', (int) $m->id, 'Offener Arbeitsstunden-Posten angepasst', [ 'Jahr' => $year, 'alt' => $open->amount, 'neu' => $amt ] );
            }
        }
        return $n;
    }

    public static function generate_work_hours_dues( $year ) {
        global $wpdb;
        if ( class_exists( 'TB_Bank' ) && TB_Bank::fees_locked( $year ) ) return 0;
        $members = self::get_list(['status' => 'active', 'limit' => 9999]);
        $created = 0;
        self::refresh_open_work_dues( $year );
        foreach ( $members as $m ) {
            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}tb_work_hours_dues WHERE member_id = %d AND year = %d",
                $m->id, $year
            ) );
            if ( $exists ) continue;

            // Nutzt dieselbe zentrale Berechnung wie die Beiträge-Ansicht
            // (get_work_balance) – berücksichtigt damit automatisch die
            // kategorie-eigene Alters-Ermäßigung und den Zweitmitgliedschafts-
            // Rabatt, statt die Logik hier ein zweites Mal zu duplizieren.
            if ( ! self::get_work_requirement( (int) $m->category_id, $year ) ) continue;

            $bal     = self::get_work_balance( $m->id, $year );
            $missing = $bal['missing'];
            if ( $missing <= 0 ) continue;

            $amount = round( (float) $bal['penalty'], 2 );   // identisch mit der Anzeige „Nachzahlung“
            if ( $amount <= 0 ) continue;

            $wpdb->insert( $wpdb->prefix . 'tb_work_hours_dues', [
                'member_id'     => $m->id,
                'year'          => $year,
                'missing_hours' => $missing,
                'amount'        => $amount,
                'due_date'      => $year . '-11-30',
                'status'        => 'open',
            ] );
            $created++;
        }
        return $created;
    }

    public static function get_work_hours_dues( $args = [] ) {
        global $wpdb;
        $year   = $args['year']   ?? date('Y');
        $status = $args['status'] ?? '';
        $where  = 'w.year = %d';
        $vals   = [(int)$year];
        if ( $status ) { $where .= ' AND w.status = %s'; $vals[] = $status; }
        $records = $wpdb->get_results( $wpdb->prepare(
            "SELECT w.*, CONCAT(m.first_name,' ',m.last_name) as member_name,
                    m.member_number, m.iban, m.bic, m.account_holder, m.email,
                    m.sepa_mandate, m.sepa_signed,
                    p.iban as payer_iban, p.bic as payer_bic, p.account_holder as payer_account_holder,
                    p.sepa_mandate as payer_sepa_mandate, p.sepa_signed as payer_sepa_signed,
                    CONCAT(p.first_name,' ',p.last_name) as payer_name
             FROM {$wpdb->prefix}tb_work_hours_dues w
             JOIN {$wpdb->prefix}tb_members m ON m.id = w.member_id
             LEFT JOIN {$wpdb->prefix}tb_members p ON p.id = m.paid_via_member_id
             WHERE $where ORDER BY m.last_name ASC, m.first_name ASC",
            $vals
        ) );
        $records = array_map( [TB_Security::class, 'decrypt_member'], $records );
        return array_map( [self::class, 'resolve_payer_bank_details'], $records );
    }

    /**
     * Gemeinsamer pain.008-XML-Builder für beide SEPA-Exports.
     * $records brauchen: id, amount, iban, bic, account_holder, sepa_mandate,
     * sepa_signed, member_id, member_name.
     */
    /**
     * Posten je Konto bündeln: Familienmitglieder, die über einen Zahler abgerechnet werden („Bezahlt über“), landen mit ihren Beträgen
     * in EINER Lastschrift beim Zahler. Gleiche IBAN + gleiche Mandatsreferenz = eine Zeile. Liefert Objekte mit
     * ->amount (Summe), ->ids (Posten-IDs), ->names (Mitglieder), ->count (Anzahl Posten), sonst Felder des ersten Postens.
     */
    public static function sepa_bundle( array $records ) {
        $groups = [];
        foreach ( $records as $r ) {
            $key = strtoupper( preg_replace( '/\s+/', '', (string) $r->iban ) ) . '|' . (string) ( $r->sepa_mandate ?? '' );
            if ( ! isset( $groups[ $key ] ) ) {
                $g = clone $r; $g->amount = 0.0; $g->ids = []; $g->names = []; $g->count = 0;
                $groups[ $key ] = $g;
            }
            $g = $groups[ $key ];
            $g->amount = round( $g->amount + (float) $r->amount, 2 );
            $g->ids[] = (int) $r->id; $g->names[] = (string) $r->member_name; $g->count++;
        }
        return array_values( $groups );
    }

    private static function build_sepa_pain008( $records, $msg_id, $rmt_info, array $opts = [] ) {
        $creditor_id   = TB_Database::get_setting('sepa_creditor_id', '');
        $creditor_name = TB_Database::get_setting('sepa_creditor_name', get_bloginfo('name'));
        $creditor_iban = preg_replace('/\s+/', '', (string) TB_Database::get_setting('sepa_creditor_iban', ''));
        $creditor_bic  = TB_Database::get_setting('sepa_creditor_bic', '');
        $now           = date('Y-m-d\TH:i:s');
        $exec_date     = ! empty( $opts['exec_date'] ) ? $opts['exec_date'] : date('Y-m-d', strtotime('+14 days'));
        $seq_tp        = in_array( $opts['seq'] ?? 'RCUR', [ 'RCUR', 'FRST', 'OOFF' ], true ) ? ( $opts['seq'] ?? 'RCUR' ) : 'RCUR';
        $fmt           = in_array( $opts['format'] ?? '', [ '001.08', '003.02' ], true ) ? $opts['format'] : self::sepa_format();
        // Bank-Angabe: 001.08 = <BICFI>, ohne BIC <Othr><Id>NOTPROVIDED</Id></Othr>; 003.02 = <BIC>, ohne BIC NOTPROVIDED
        $agent = function ( $bic ) use ( $fmt ) {
            $bic = strtoupper( preg_replace( '/\s+/', '', (string) $bic ) );
            if ( $fmt === '001.08' ) return '<FinInstnId>' . ( $bic !== '' ? '<BICFI>' . htmlspecialchars( $bic ) . '</BICFI>' : '<Othr><Id>NOTPROVIDED</Id></Othr>' ) . '</FinInstnId>';
            return '<FinInstnId><BIC>' . htmlspecialchars( $bic !== '' ? $bic : 'NOTPROVIDED' ) . '</BIC></FinInstnId>';
        };

        // Nur Datensätze mit IBAN können tatsächlich exportiert werden.
        $records = array_values( array_filter( $records, fn( $r ) => ! empty( $r->iban ) ) );
        $total   = array_sum( array_column( $records, 'amount' ) );
        $bundles = self::sepa_bundle( $records );   // eine Lastschrift je Konto/Mandat
        $count   = count( $bundles );

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<Document xmlns="urn:iso:std:iso:20022:tech:xsd:pain.008.' . $fmt . '">' . "\n";
        $xml .= "<CstmrDrctDbtInitn><GrpHdr>\n";
        $xml .= "<MsgId>{$msg_id}</MsgId><CreDtTm>{$now}</CreDtTm>\n";
        $xml .= "<NbOfTxs>{$count}</NbOfTxs><CtrlSum>" . number_format($total,2,'.','') . "</CtrlSum>\n";
        $xml .= "<InitgPty><Nm>" . htmlspecialchars(TB_Security::sepa_text($creditor_name)) . "</Nm></InitgPty></GrpHdr>\n";
        $xml .= "<PmtInf><PmtInfId>{$msg_id}-1</PmtInfId><PmtMtd>DD</PmtMtd>\n";
        $xml .= "<NbOfTxs>{$count}</NbOfTxs><CtrlSum>" . number_format($total,2,'.','') . "</CtrlSum>\n";
        $xml .= "<PmtTpInf><SvcLvl><Cd>SEPA</Cd></SvcLvl><LclInstrm><Cd>CORE</Cd></LclInstrm><SeqTp>{$seq_tp}</SeqTp></PmtTpInf>\n";
        $xml .= "<ReqdColltnDt>{$exec_date}</ReqdColltnDt>\n";
        $xml .= "<Cdtr><Nm>" . htmlspecialchars(TB_Security::sepa_text($creditor_name)) . "</Nm></Cdtr>\n";
        // Eigenes Vereinskonto, auf das die eingezogenen Beträge gutgeschrieben
        // werden sollen – ohne diese beiden Blöcke ist die Datei laut
        // pain.008-Schema unvollständig und wird von Banken i.d.R. abgelehnt.
        $xml .= "<CdtrAcct><Id><IBAN>" . htmlspecialchars($creditor_iban) . "</IBAN></Id></CdtrAcct>\n";
        $xml .= "<CdtrAgt>" . $agent( $creditor_bic ) . "</CdtrAgt>\n";
        $xml .= "<ChrgBr>SLEV</ChrgBr>\n";
        $xml .= "<CdtrSchmeId><Id><PrvtId><Othr><Id>" . htmlspecialchars($creditor_id) . "</Id><SchmeNm><Prtry>SEPA</Prtry></SchmeNm></Othr></PrvtId></Id></CdtrSchmeId>\n";

        foreach ( $bundles as $r ) {
            $multi = $r->count > 1;
            $e2e   = $multi ? substr( 'TB-' . $r->ids[0] . 'x' . $r->count, 0, 35 ) : ( $r->end_to_end ?? ( 'TB-' . $r->id ) );
            $rmt   = $multi ? $rmt_info . ' (' . implode( ', ', array_unique( $r->names ) ) . ')' : $rmt_info;
            // Pflichtwerte absichern: leere Elemente (z. B. leerer Name oder Verwendungszweck) lehnt die Bank als „invaliden Wert“ ab
            $mid  = substr( trim( (string) ( $r->sepa_mandate ?? '' ) ), 0, 35 );   // Mandatsreferenz unverändert übernehmen
            if ( trim( $mid ) === '' ) $mid = 'M' . (int) $r->member_id;
            $sgn  = (string) ( $r->sepa_signed ?? '' );
            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $sgn ) || $sgn === '0000-00-00' ) $sgn = $exec_date;
            $dn   = TB_Security::sepa_text( $r->account_holder ?: $r->member_name );
            if ( $dn === '' ) $dn = TB_Security::sepa_text( $r->member_name );
            if ( $dn === '' ) $dn = 'Mitglied ' . (int) $r->member_id;
            $ust  = TB_Security::sepa_text( $rmt, 140 );
            if ( $ust === '' ) $ust = 'Mitgliedsbeitrag';
            $xml .= "<DrctDbtTxInf>\n";
            $xml .= "<PmtId><EndToEndId>" . htmlspecialchars( $e2e ) . "</EndToEndId></PmtId>\n";
            $xml .= "<InstdAmt Ccy=\"EUR\">" . number_format((float)$r->amount,2,'.','') . "</InstdAmt>\n";
            $xml .= "<DrctDbtTx><MndtRltdInf><MndtId>" . htmlspecialchars( $mid ) . "</MndtId>";
            $xml .= "<DtOfSgntr>" . htmlspecialchars( $sgn ) . "</DtOfSgntr></MndtRltdInf></DrctDbtTx>\n";
            $xml .= "<DbtrAgt>" . $agent( $r->bic ) . "</DbtrAgt>\n";
            $xml .= "<Dbtr><Nm>" . htmlspecialchars( $dn ) . "</Nm></Dbtr>\n";
            $xml .= "<DbtrAcct><Id><IBAN>" . strtoupper( preg_replace('/\s+/','',(string)($r->iban ?? '')) ) . "</IBAN></Id></DbtrAcct>\n";
            $xml .= "<RmtInf><Ustrd>" . htmlspecialchars( $ust ) . "</Ustrd></RmtInf>\n";
            $xml .= "</DrctDbtTxInf>\n";
        }

        $xml .= "</PmtInf></CstmrDrctDbtInitn></Document>\n";
        return [ 'xml' => $xml, 'records' => $records, 'total' => $total, 'count' => $count ];
    }

    /** Dateiformat der Lastschrift: '001.08' (aktuell, Standard) oder '003.02' (älteres deutsches Format). */
    public static function sepa_format() {
        $f = (string) TB_Database::get_setting( 'sepa_format', '' );
        return in_array( $f, [ '001.08', '003.02' ], true ) ? $f : '001.08';
    }

    /** Fehlende Gläubiger-Angaben des Vereins (ohne sie lehnt die Bank jede Lastschriftdatei ab). */
    public static function sepa_creditor_problems() {
        $p = [];
        if ( trim( (string) TB_Database::get_setting( 'sepa_creditor_id', '' ) ) === '' ) $p[] = 'Gläubiger-Identifikationsnummer';
        if ( trim( (string) TB_Database::get_setting( 'sepa_creditor_name', '' ) ) === '' ) $p[] = 'Name des Zahlungsempfängers (Verein)';
        $iban = preg_replace( '/\s+/', '', (string) TB_Database::get_setting( 'sepa_creditor_iban', '' ) );
        if ( $iban === '' ) $p[] = 'IBAN des Vereinskontos'; elseif ( ! TB_Security::validate_iban( $iban ) ) $p[] = 'gültige IBAN des Vereinskontos (Prüfziffer stimmt nicht)';
        return $p;
    }

    /**
     * Testlastschrift: eine einzige Lastschrift (z. B. 0,01 €) mit demselben Format wie der echte Einzug, um die Datei
     * bei der Bank auszuprobieren. Wird NICHT im SEPA-Archiv gespeichert, verändert keine Beiträge, speichert keine IBAN.
     * Gibt [ xml, msg_id ] oder WP_Error zurück.
     */
    public static function export_sepa_test_xml( array $d ) {
        if ( $p = self::sepa_creditor_problems() ) return new WP_Error( 'creditor', 'Bitte zuerst in den Einstellungen ergänzen: ' . implode( ', ', $p ) . '.' );
        $iban = strtoupper( preg_replace( '/\s+/', '', (string) ( $d['iban'] ?? '' ) ) );
        if ( ! TB_Security::validate_iban( $iban ) ) return new WP_Error( 'iban', 'Die IBAN ist ungültig (Prüfziffer stimmt nicht).' );
        $name = trim( sanitize_text_field( $d['name'] ?? '' ) );
        if ( $name === '' ) return new WP_Error( 'name', 'Bitte den Namen des Kontoinhabers angeben.' );
        $amount = TB_Meters::parse_value( (string) ( $d['amount'] ?? '0,01' ) );
        if ( $amount === null || $amount < 0.01 || $amount > 10 ) return new WP_Error( 'amount', 'Der Testbetrag muss zwischen 0,01 € und 10,00 € liegen.' );
        $bic = strtoupper( preg_replace( '/\s+/', '', (string) ( $d['bic'] ?? '' ) ) );
        if ( $bic !== '' && ! preg_match( '/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic ) ) return new WP_Error( 'bic', 'Die BIC hat kein gültiges Format (8 oder 11 Zeichen).' );
        $exec = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $d['exec_date'] ?? '' ) ) ? $d['exec_date'] : date( 'Y-m-d', strtotime( '+5 days', current_time( 'timestamp' ) ) );
        if ( $exec < date( 'Y-m-d', strtotime( '+1 day', current_time( 'timestamp' ) ) ) ) return new WP_Error( 'date', 'Das Fälligkeitsdatum muss in der Zukunft liegen (Banken verlangen meist einen Vorlauf von 1–2 Bankarbeitstagen).' );
        $mandate = trim( preg_replace( '/[^A-Za-z0-9+?\/\-:().,\' ]/', '', (string) ( $d['mandate'] ?? '' ) ) ) ?: 'TEST-' . current_time( 'Ymd' );
        $signed = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $d['signed'] ?? '' ) ) ? $d['signed'] : current_time( 'Y-m-d' );
        $rmt = trim( sanitize_text_field( $d['purpose'] ?? '' ) ) ?: 'Test SEPA-Lastschrift ' . TB_Database::get_setting( 'sepa_creditor_name', get_bloginfo( 'name' ) );
        $msg_id = 'TCG-TEST-' . current_time( 'Ymd-His' );
        $rec = (object) [ 'id' => 0, 'end_to_end' => 'TEST-' . current_time( 'YmdHis' ), 'amount' => round( $amount, 2 ), 'iban' => $iban, 'bic' => $bic, 'account_holder' => $name, 'member_name' => $name,
                          'sepa_mandate' => mb_substr( $mandate, 0, 35 ), 'sepa_signed' => $signed, 'member_id' => 0 ];
        $built = self::build_sepa_pain008( [ $rec ], $msg_id, mb_substr( $rmt, 0, 140 ), [ 'exec_date' => $exec, 'seq' => strtoupper( (string) ( $d['seq'] ?? 'RCUR' ) ), 'format' => (string) ( $d['format'] ?? '' ) ] );
        TB_Audit::log( 'create', 'member', 0, 'SEPA-Testlastschrift erzeugt', [ 'Betrag' => number_format( $amount, 2, ',', '.' ) . ' €', 'IBAN' => substr( $iban, 0, 4 ) . ' … ' . substr( $iban, -4 ), 'Fällig' => $exec ] );
        return [ $built['xml'], $msg_id ];
    }

    /**
     * Posten für einen SEPA-Einzug prüfen: [ enthalten, nicht enthalten ]. Nicht enthalten sind Posten, die schon in
     * einem (nicht zurückgenommenen) Export stecken – Schutz vor doppeltem Einzug –, ohne IBAN, mit ungültiger IBAN
     * (Prüfziffer) oder mit Betrag 0. Jeder nicht enthaltene Posten bekommt einen Grund ($r->skip_reason).
     */
    public static function sepa_candidates( $type, $year ) {
        // keine veralteten Beträge einziehen
        if ( $type === 'arbeitsstunden' ) self::refresh_open_work_dues( (int) $year ); else self::refresh_open_fee_records( (int) $year );
        $recs = $type === 'arbeitsstunden' ? self::get_work_hours_dues( [ 'year' => $year, 'status' => 'open' ] ) : self::get_fee_records( [ 'year' => $year, 'status' => 'open' ] );
        $in = []; $out = [];
        foreach ( $recs as $r ) {
            $iban = strtoupper( preg_replace( '/\s+/', '', (string) ( $r->iban ?? '' ) ) );
            if ( ! empty( $r->sepa_export_id ) )             $r->skip_reason = sprintf( 'schon in Export #%d', (int) $r->sepa_export_id );
            elseif ( (float) $r->amount <= 0 )               $r->skip_reason = 'Betrag 0';
            elseif ( $iban === '' )                          $r->skip_reason = 'keine IBAN';
            elseif ( ! TB_Security::validate_iban( $iban ) ) $r->skip_reason = 'IBAN fehlerhaft (Prüfziffer)';
            else { $r->iban = $iban; $in[] = $r; continue; }
            $out[] = $r;
        }
        return [ $in, $out ];
    }

    /** Probedatei: gleicher Inhalt wie der echte Export, aber nicht archiviert und nichts markiert. */
    public static function export_sepa_probe_xml( $type, $year, $format = '' ) {
        [ $in ] = self::sepa_candidates( $type, $year );
        $rmt = TB_Database::get_setting( 'sepa_creditor_name', get_bloginfo( 'name' ) ) . ( $type === 'arbeitsstunden' ? " Arbeitsstunden {$year}" : " Mitgliedsbeitrag {$year}" );
        return self::build_sepa_pain008( $in, 'TCG-PROBE-' . date( 'Ymd-His' ), $rmt, in_array( $format, [ '001.08', '003.02' ], true ) ? [ 'format' => $format ] : [] );
    }

    /** Export aus dem Archiv erneut erzeugen – gleicher Inhalt, gleiche Nachrichten-ID (die Bank erkennt eine doppelt eingereichte Datei). */
    public static function rebuild_sepa_export( $export_id, $format = '' ) {
        global $wpdb;
        $e = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_sepa_exports WHERE id = %d", $export_id ) );
        if ( ! $e || $e->withdrawn_at ) return new WP_Error( 'export', 'Export nicht gefunden oder zurückgenommen.' );
        $recs = $e->type === 'arbeitsstunden' ? self::get_work_hours_dues( [ 'year' => $e->year ] ) : self::get_fee_records( [ 'year' => $e->year ] );
        $recs = array_values( array_filter( $recs, fn( $r ) => (int) ( $r->sepa_export_id ?? 0 ) === (int) $e->id ) );
        $rmt = TB_Database::get_setting( 'sepa_creditor_name', get_bloginfo( 'name' ) ) . ( $e->type === 'arbeitsstunden' ? " Arbeitsstunden {$e->year}" : " Mitgliedsbeitrag {$e->year}" );
        return self::build_sepa_pain008( $recs, $e->message_id, $rmt, in_array( $format, [ '001.08', '003.02' ], true ) ? [ 'format' => $format ] : [] ) + [ 'export' => $e ];
    }

    /** Export zurücknehmen (z. B. Bank hat die Datei abgelehnt): Posten werden wieder für einen neuen Export frei. */
    public static function withdraw_sepa_export( $export_id ) {
        global $wpdb;
        $e = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_sepa_exports WHERE id = %d", $export_id ) );
        if ( ! $e || $e->withdrawn_at ) return new WP_Error( 'export', 'Export nicht gefunden oder schon zurückgenommen.' );
        $table = $e->type === 'arbeitsstunden' ? 'tb_work_hours_dues' : 'tb_fee_records';
        $n = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}{$table} SET sepa_export_id = NULL WHERE sepa_export_id = %d", $e->id ) );
        $wpdb->update( $wpdb->prefix . 'tb_sepa_exports', [ 'withdrawn_at' => current_time( 'mysql' ) ], [ 'id' => $e->id ] );
        TB_Audit::log( 'update', 'member', 0, 'SEPA-Export #' . $e->id . ' zurückgenommen', [ 'Art' => $e->type, 'Posten wieder frei' => $n ] );
        return $n;
    }

    /**
     * SEPA-Export Jahresbeitrag. Exportiert alle offenen tb_fee_records eines
     * Jahres mit vorhandener IBAN, markiert sie mit der neuen sepa_export_id
     * und legt einen Archiv-Eintrag an (tb_sepa_exports), damit nachvollziehbar
     * bleibt, welche Beträge über welchen Export eingezogen wurden.
     */
    public static function export_sepa_beitrag_xml( $year ) {
        global $wpdb;
        [ $records ] = self::sepa_candidates( 'beitrag', $year );   // nur neue Posten mit gültiger IBAN (Schutz vor doppeltem Einzug)
        $msg_id   = 'TCG-BEITRAG-' . $year . '-' . date('Ymd-His');
        $rmt      = TB_Database::get_setting('sepa_creditor_name', get_bloginfo('name')) . " Mitgliedsbeitrag {$year}";
        $built    = self::build_sepa_pain008( $records, $msg_id, $rmt );

        if ( $built['count'] > 0 ) {
            $wpdb->insert( $wpdb->prefix . 'tb_sepa_exports', [
                'type'          => 'beitrag',
                'year'          => $year,
                'message_id'    => $msg_id,
                'record_count'  => $built['count'],
                'total_amount'  => $built['total'],
                'exported_by'   => get_current_user_id(),
            ] );
            $export_id = (int) $wpdb->insert_id;
            $ids = array_column( $built['records'], 'id' );
            if ( $ids ) {
                $wpdb->query(
                    "UPDATE {$wpdb->prefix}tb_fee_records SET sepa_export_id = {$export_id}
                     WHERE id IN (" . implode(',', array_map('intval', $ids)) . ")"
                );
            }
        }

        return $built['xml'];
    }

    /**
     * SEPA-Export Arbeitsstunden. Gleiches Prinzip wie oben, aber aus
     * tb_work_hours_dues statt tb_fee_records.
     */
    public static function export_sepa_arbeitsstunden_xml( $year ) {
        global $wpdb;
        [ $records ] = self::sepa_candidates( 'arbeitsstunden', $year );   // nur neue Posten mit gültiger IBAN
        $msg_id   = 'TCG-ARBEIT-' . $year . '-' . date('Ymd-His');
        $rmt      = TB_Database::get_setting('sepa_creditor_name', get_bloginfo('name')) . " Arbeitsstunden {$year}";
        $built    = self::build_sepa_pain008( $records, $msg_id, $rmt );

        if ( $built['count'] > 0 ) {
            $wpdb->insert( $wpdb->prefix . 'tb_sepa_exports', [
                'type'          => 'arbeitsstunden',
                'year'          => $year,
                'message_id'    => $msg_id,
                'record_count'  => $built['count'],
                'total_amount'  => $built['total'],
                'exported_by'   => get_current_user_id(),
            ] );
            $export_id = (int) $wpdb->insert_id;
            $ids = array_column( $built['records'], 'id' );
            if ( $ids ) {
                $wpdb->query(
                    "UPDATE {$wpdb->prefix}tb_work_hours_dues SET sepa_export_id = {$export_id}
                     WHERE id IN (" . implode(',', array_map('intval', $ids)) . ")"
                );
            }
        }

        return $built['xml'];
    }

    /** Archiv-Übersicht: bisherige SEPA-Exports, neueste zuerst. */
    public static function get_sepa_exports( $type = null ) {
        global $wpdb;
        $where = '1=1';
        $vals  = [];
        if ( $type ) { $where = 'type = %s'; $vals[] = $type; }
        $sql = "SELECT * FROM {$wpdb->prefix}tb_sepa_exports WHERE $where ORDER BY exported_at DESC";
        return $vals ? $wpdb->get_results( $wpdb->prepare( $sql, $vals ) ) : $wpdb->get_results( $sql );
    }

    /**
     * Details zu einem einzelnen Export: welche Mitglieder/Beträge waren
     * enthalten, und welchen Status haben die zugehörigen Datensätze JETZT
     * (z.B. um zu sehen, ob zwischenzeitlich als "paid" markiert wurde, oder
     * ob die Lastschrift zurückkam und der Status "open"/"cancelled" ist).
     */
    public static function get_sepa_export_detail( $export_id, $type ) {
        global $wpdb;
        $table = $type === 'arbeitsstunden' ? 'tb_work_hours_dues' : 'tb_fee_records';
        $records = $wpdb->get_results( $wpdb->prepare(
            "SELECT r.*, CONCAT(m.first_name,' ',m.last_name) as member_name, m.member_number
             FROM {$wpdb->prefix}{$table} r
             JOIN {$wpdb->prefix}tb_members m ON m.id = r.member_id
             WHERE r.sepa_export_id = %d
             ORDER BY m.last_name ASC, m.first_name ASC",
            $export_id
        ) );
        return $records;
    }

    // ── Helpers ──────────────────────────────────────────────────

    private static function sanitize( $data ) {
        $clean = [];
        $text_fields  = ['first_name','last_name','email','email2','phone','mobile','street','zip','city',
                         'member_number','iban','bic','account_holder','sepa_mandate','notes','gender',
                         'entry_reason','exit_reason'];
        $date_fields  = ['birthdate','entry_date','exit_date','sepa_signed','cancellation_date','planned_exit_date'];
        $int_fields   = ['category_id','group_id','wp_user_id'];
        $enum_status  = ['active','inactive','pending'];

        foreach ( $text_fields as $f ) {
            if ( array_key_exists($f, $data) ) $clean[$f] = sanitize_text_field($data[$f]);
        }
        foreach ( $date_fields as $f ) {
            if ( ! empty($data[$f]) ) {
                $ts = strtotime($data[$f]);
                $clean[$f] = $ts ? date('Y-m-d', $ts) : null;
            }
        }
        // Eigene Behandlung statt generischem int_fields-Loop: hier muss auch
        // "0"/leer explizit gespeichert werden können (= Verknüpfung aufheben),
        // der generische Loop unten überspringt sonst falsy-Werte komplett.
        if ( array_key_exists('paid_via_member_id', $data) ) {
            $clean['paid_via_member_id'] = ! empty($data['paid_via_member_id']) ? absint($data['paid_via_member_id']) : null;
        }
        // BSB-Abteilungen (Codes, kommagetrennt) – nur wenn das Formular das Feld mitgeschickt hat
        if ( ! empty( $data['departments_present'] ) && class_exists( 'TB_BSB' ) ) {
            $all = TB_BSB::all_depts(); $codes = [];
            foreach ( (array) ( $data['departments'] ?? [] ) as $c ) { $c = absint( $c ); if ( isset( $all[ $c ] ) ) $codes[ $c ] = $c; }
            $clean['departments'] = $codes ? implode( ',', $codes ) : null;
        }
        // Checkbox: nur gesetzt, wenn im Formular als Checkbox-Feld überhaupt
        // vorhanden war (siehe is_dual_membership_field_present-Marker unten,
        // von save_member() gesetzt) – sonst würde ein Formular, das dieses
        // Feld gar nicht kennt (z.B. TCRW-Import), es fälschlich auf 0 setzen.
        if ( array_key_exists('is_dual_membership', $data) ) {
            $clean['is_dual_membership'] = ! empty($data['is_dual_membership']) ? 1 : 0;
        }
        // Individuelle Befreiung / Sonderregelung (nur, wenn das Formular die Felder mitschickt)
        if ( ! empty( $data['override_present'] ) ) {
            foreach ( [ 'fee' => 'fee_override', 'work' => 'work_override' ] as $p => $col ) {
                $mode = $data[ $p . '_mode' ] ?? '';
                if ( $mode === 'free' )        $clean[ $col ] = 0;
                elseif ( $mode === 'custom' && $data[ $p . '_value' ] !== '' && $data[ $p . '_value' ] !== null ) $clean[ $col ] = max( 0, round( (float) str_replace( ',', '.', (string) $data[ $p . '_value' ] ), 2 ) );
                else                           $clean[ $col ] = null;
                $y = absint( $data[ $p . '_until' ] ?? 0 );
                $clean[ $col . '_until' ]  = ( $clean[ $col ] !== null && $y >= 2000 && $y <= 2100 ) ? $y : null;
                $rs = sanitize_text_field( $data[ $p . '_reason' ] ?? '' );
                $clean[ $col . '_reason' ] = $clean[ $col ] !== null && $rs !== '' ? mb_substr( $rs, 0, 200 ) : null;
            }
        }
        foreach ( $int_fields as $f ) {
            if ( ! empty($data[$f]) ) $clean[$f] = absint($data[$f]);
        }
        if ( ! empty($data['status']) && in_array($data['status'], $enum_status, true) ) {
            $clean['status'] = $data['status'];
        }
        // IBAN: Leerzeichen entfernen, Großbuchstaben (Prüfung beim Speichern im Formular, beim Import und in der Liste „IBAN prüfen“)
        if ( ! empty($clean['iban']) ) $clean['iban'] = strtoupper( preg_replace( '/\s+/', '', $clean['iban'] ) );
        return $clean;
    }

    private static function unique_username( $base ) {
        $username = $base;
        $i = 1;
        while ( username_exists($username) ) {
            $username = $base . $i++;
        }
        return $username;
    }
}
