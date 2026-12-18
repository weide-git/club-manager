<?php
/**
 * TB_JoinForm – Öffentliches Beitrittsformular mit Freigabe-Workflow
 *
 * Ablauf:
 *  1. Interessent füllt [club_join] aus
 *  2. Datensatz wird mit status='pending_approval' angelegt
 *  3. E-Mail mit Freigabe-Link geht an die in den Einstellungen
 *     hinterlegte Freigeber-Adresse
 *  4. Freigeber klickt Link → status wird 'active', Mitgliedsnummer
 *     vergeben, Willkommensmail (editierbar) geht an das neue Mitglied
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_JoinForm {

    public function __construct() {
        add_shortcode( 'tennis_beitritt', [ $this, 'render_form' ] );
        add_shortcode( 'club_join', [ $this, 'render_form' ] );

        add_action( 'wp_ajax_tb_submit_join',        [ $this, 'ajax_submit' ] );
        add_action( 'wp_ajax_nopriv_tb_submit_join', [ $this, 'ajax_submit' ] );

        add_action( 'init', [ $this, 'maybe_handle_approval' ] );

        // Styles/Scripts korrekt im richtigen Hook laden statt im Shortcode-Callback
        // (Shortcodes laufen mitten im Seitenaufbau – zu spät für enqueue-Funktionen)
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    /**
     * Lädt CSS + Captcha-Script. Läuft immer auf wp_enqueue_scripts,
     * damit WordPress keine "called incorrectly"-Notices wirft.
     * Das Beitrittsformular ist meist auf einer eigenen Unterseite,
     * daher ist das Laden auf jeder Seite ein vertretbarer Kompromiss
     * (CSS/JS sind klein und gecacht).
     */
    public function enqueue_assets() {
        wp_enqueue_style(
            'tb-frontend',
            TB_PLUGIN_URL . 'public/css/frontend.css',
            [], TB_VERSION
        );
        // Das Captcha-Skript wird nicht mehr global geladen, sondern erst in TB_Captcha::render() (nur Seiten mit Formular).
    }

    /**
     * Robuste Geburtsdatum-Erkennung: akzeptiert TT.MM.JJJJ und TT/MM/JJJJ,
     * mit oder ohne führende Nullen, toleriert Leerzeichen am Rand.
     * Gibt Y-m-d zurück, oder null bei ungültigem Datum.
     */
    private static function parse_birthdate( $raw ) {
        $raw = trim( (string) $raw );
        if ( $raw === '' ) return null;

        // Erlaubt . oder / als Trenner, 1-2-stellige Tag/Monat-Angaben
        if ( preg_match('#^(\d{1,2})[./](\d{1,2})[./](\d{4})$#', $raw, $m) ) {
            $day = (int) $m[1]; $month = (int) $m[2]; $year = (int) $m[3];
            if ( checkdate($month, $day, $year) ) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        // Fallback: bereits im Format Y-m-d (z.B. aus älteren Clients)
        if ( preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $raw, $m) ) {
            if ( checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ) {
                return $raw;
            }
        }

        return null;
    }

    /**
     * Speichert einen unveränderten Rohdaten-Snapshot des eingereichten
     * Formulars in der Archiv-Tabelle. Läuft VOR jeglicher Weiterverarbeitung
     * (Verschlüsselung, Kategorie-Mapping etc.), damit im Streitfall immer
     * nachvollziehbar ist, was genau eingereicht wurde.
     *
     * @param string $type        'main' oder 'family_member'
     * @param string $first_name
     * @param string $last_name
     * @param string $email
     * @param array  $raw_fields  Die rohen Formularfelder (bereits sanitized)
     * @param int    $member_id   Optional: bereits bekannte Mitglieds-ID
     * @param string $family_group_id Optional
     */
    private static function archive_submission( $type, $first_name, $last_name, $email, $raw_fields, $member_id = null, $family_group_id = null ) {
        global $wpdb;

        // Sensible/technische Felder aus dem Snapshot entfernen, die nicht
        // archiviert werden müssen (Nonce, Captcha-Token, Action-Name)
        $clean_fields = $raw_fields;
        unset(
            $clean_fields['nonce'],
            $clean_fields['action'],
            $clean_fields['g-recaptcha-response'],
            $clean_fields['h-captcha-response']
        );

        $wpdb->insert( $wpdb->prefix . 'tb_join_submissions', [
            'member_id'       => $member_id,
            'family_group_id' => $family_group_id,
            'submission_type' => $type,
            'first_name'      => $first_name,
            'last_name'       => $last_name,
            'email'           => $email,
            'raw_data'        => wp_json_encode( $clean_fields, JSON_UNESCAPED_UNICODE ),
            'ip_address'      => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
            'submitted_at'    => current_time('mysql'),
        ] );
    }

    /**
     * Verknüpft den zuletzt für diese E-Mail/Familie archivierten Eintrag
     * mit der erzeugten Mitglieds-ID (wird erst NACH dem INSERT bekannt).
     */
    private static function link_latest_archive_to_member( $member_id, $email, $family_group_id ) {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wpdb->prefix}tb_join_submissions
             SET member_id = %d
             WHERE email = %s AND submission_type = 'main' AND member_id IS NULL
             ORDER BY id DESC LIMIT 1",
            $member_id, $email
        ) );
    }

    // ── Mitgliedschaftsarten (entspricht dem bisherigen Formular) ──

    /** Bisherige feste Zuordnung (Standard, solange keine eigene gespeichert ist): Bezeichnung => Kategoriename. */
    public static function legacy_types() {
        return [
            'Familienmitgliedschaft'            => 'Familie & Ehepaare',
            'Einzelmitgliedschaft - Erwachsene' => 'Erwachsene',
            'Einzelmitgliedschaft - Studenten'  => __( 'Jugendliche, Schüler, Stud., Azubis Ü18', 'club-manager' ),
            'Einzelmitgliedschaft - Schüler'    => __( 'Jugendliche, Schüler, Stud., Azubis unter 18', 'club-manager' ),
            'Fördermitgliedschaft'              => 'Passiv',
        ];
    }

    /**
     * Eigene Auswahl im Formular (Einstellung join_types, JSON): [ [label, category_id, family], … ].
     * Leer/ungültig = null → es gilt das bisherige Verhalten.
     */
    public static function custom_types() {
        $raw = TB_Database::get_setting( 'join_types', '' );
        $arr = $raw ? json_decode( (string) $raw, true ) : null;
        if ( ! is_array( $arr ) ) return null;
        $out = [];
        foreach ( $arr as $t ) {
            $l = trim( (string) ( $t['label'] ?? '' ) );
            if ( $l === '' ) continue;
            $out[ $l ] = [ 'category_id' => (int) ( $t['category_id'] ?? 0 ), 'family' => ! empty( $t['family'] ) ];
        }
        return $out ?: null;
    }

    /** Zusatz-Haken zu den Arbeitsstunden (Standard: aus). */
    public static function work_consent_on() { return TB_Database::get_setting( 'join_work_consent', '0' ) === '1'; }
    public static function default_work_text() { return __( 'Mir ist bekannt, dass die Arbeitsstunden bereits im ersten Mitgliedsjahr abzuleisten sind.', 'club-manager' ); }
    public static function work_text() { $t = trim( (string) TB_Database::get_setting( 'join_work_text', '' ) ); return $t !== '' ? $t : self::default_work_text(); }

    public static function membership_options() {
        $c = self::custom_types();
        return $c ? array_keys( $c ) : array_keys( self::legacy_types() );
    }

    /** Ist diese Auswahl eine Familienmitgliedschaft (Angehörige erfassen, gemeinsame Gruppe)? */
    public static function is_family( $label ) {
        $c = self::custom_types();
        return $c ? ! empty( $c[ $label ]['family'] ) : ( $label === 'Familienmitgliedschaft' );
    }

    /**
     * Maximale Anzahl zusätzlicher Familienmitglieder im Formular
     * (zusätzlich zur Hauptperson, die das Formular ausfüllt).
     */
    const MAX_FAMILY_MEMBERS = 6;

    /**
     * Mappt die Formular-Mitgliedschaftsart auf eine bestehende Kategorie,
     * damit Beitrag und Statistik korrekt funktionieren.
     */
    private static function map_to_category_id( $membership_label ) {
        global $wpdb;
        $c = self::custom_types();
        if ( $c ) {
            $id = (int) ( $c[ $membership_label ]['category_id'] ?? 0 );
            // Nur zurückgeben, wenn die Kategorie noch existiert
            return $id && $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_member_categories WHERE id = %d", $id ) ) ? $id : null;
        }
        $cat_name = self::legacy_types()[ $membership_label ] ?? null;
        if ( ! $cat_name ) return null;
        return $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tb_member_categories WHERE name = %s LIMIT 1", $cat_name
        ) ) ?: null;
    }

    // ── Frontend: Formular rendern ──────────────────────────────────

    public function render_form( $atts ) {
        $nonce = wp_create_nonce('tb_join_nonce');
        $options = self::membership_options();
        $club_name = TB_Database::get_setting('club_name', get_bloginfo('name'));

        ob_start();
        ?>
        <div class="tb-wrap tb-join-form-wrap">
        <form id="tb-join-form" class="tb-join-form" autocomplete="on">
            <input type="hidden" name="action" value="tb_submit_join">
            <input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>">

            <div class="tb-field">
                <label for="tb-j-membership"><?php _e('Art der Mitgliedschaft','club-manager'); ?> *</label>
                <select id="tb-j-membership" name="membership_type" required>
                    <?php foreach ($options as $opt): ?>
                    <option value="<?php echo esc_attr($opt); ?>"><?php echo esc_html($opt); ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color:var(--tb-gray);font-size:12px"><?php _e('Bitte wählen Sie hier die Art der gewünschten Mitgliedschaft aus dem Dropdown aus','club-manager'); ?></small>
            </div>

            <!-- Familienmitglieder (nur sichtbar bei "Familienmitgliedschaft") -->
            <div class="tb-field tb-family-section" id="tb-family-section" hidden>
                <label><?php _e('Weitere Familienmitglieder','club-manager'); ?></label>
                <small style="display:block;color:var(--tb-gray);font-size:12px;margin-bottom:10px">
                    <?php _e('Trage hier alle weiteren Personen ein, die über die Familienmitgliedschaft beitreten sollen. Felder können leer bleiben, wenn nicht benötigt.','club-manager'); ?>
                </small>

                <div id="tb-family-rows"></div>

                <button type="button" id="tb-family-add" class="tb-btn tb-btn--ghost" style="font-size:13px;padding:6px 14px;margin-top:4px">
                    + <?php _e('Weitere Person hinzufügen','club-manager'); ?>
                </button>
            </div>

            <div class="tb-field">
                <label><?php _e('Name','club-manager'); ?> *</label>
                <div style="display:flex;gap:10px">
                    <div style="flex:1">
                        <input type="text" name="first_name" placeholder="<?php esc_attr_e('Vorname','club-manager'); ?>" required>
                        <small style="color:var(--tb-gray);font-size:11px"><?php _e('Vorname','club-manager'); ?></small>
                    </div>
                    <div style="flex:1">
                        <input type="text" name="last_name" placeholder="<?php esc_attr_e('Nachname','club-manager'); ?>" required>
                        <small style="color:var(--tb-gray);font-size:11px"><?php _e('Nachname','club-manager'); ?></small>
                    </div>
                </div>
            </div>

            <div class="tb-field">
                <label for="tb-j-birthdate"><?php _e('Geburtsdatum (TT.MM.JJJJ)','club-manager'); ?> *</label>
                <input type="text" id="tb-j-birthdate" name="birthdate" placeholder="TT.MM.JJJJ" pattern="\d{2}\.\d{2}\.\d{4}" required>
            </div>

            <div class="tb-field">
                <label for="tb-j-gender"><?php _e('Geschlecht','club-manager'); ?></label>
                <select id="tb-j-gender" name="gender">
                    <option value="">—</option>
                    <option value="m"><?php _e('Männlich','club-manager'); ?></option>
                    <option value="f"><?php _e('Weiblich','club-manager'); ?></option>
                    <option value="d"><?php _e('Divers','club-manager'); ?></option>
                </select>
            </div>

            <div class="tb-field">
                <label for="tb-j-street"><?php _e('Strasse und Hausnummer','club-manager'); ?> *</label>
                <input type="text" id="tb-j-street" name="street" required>
            </div>

            <div class="tb-field">
                <label for="tb-j-zipcity"><?php _e('PLZ, Wohnort','club-manager'); ?> *</label>
                <input type="text" id="tb-j-zipcity" name="zip_city" placeholder="12345 Musterstadt" required>
            </div>

            <div class="tb-field">
                <label><?php _e('E-Mail','club-manager'); ?> *</label>
                <div style="display:flex;gap:10px">
                    <div style="flex:1">
                        <input type="email" id="tb-j-email" name="email" placeholder="<?php esc_attr_e('E-Mail-Adresse','club-manager'); ?>" required>
                        <small style="color:var(--tb-gray);font-size:11px"><?php _e('E-Mail-Adresse','club-manager'); ?></small>
                    </div>
                    <div style="flex:1">
                        <input type="email" name="email_confirm" placeholder="<?php esc_attr_e('E-Mail bestätigen','club-manager'); ?>" required>
                        <small style="color:var(--tb-gray);font-size:11px"><?php _e('E-Mail bestätigen','club-manager'); ?></small>
                    </div>
                </div>
            </div>

            <div class="tb-field tb-checkbox-field">
                <label style="display:flex;gap:8px;align-items:flex-start;cursor:pointer">
                    <input type="checkbox" name="consent_join" required style="margin-top:3px">
                    <span><?php printf(__('Ich/Wir wünschen unter Anerkennung der Satzung und der Vereinsordnungen ab sofort meinen/unseren Beitritt zum %s.','club-manager'), esc_html($club_name)); ?>
                        <?php if ( class_exists('TB_Documents') && ( $tb_statute = TB_Documents::join_document() ) ): ?> (<a href="<?php echo esc_url( TB_Documents::view_url( $tb_statute->id, 0, false ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( sprintf( __('%s lesen','club-manager'), $tb_statute->title ) ); ?></a>)<?php endif; ?> *</span>
                </label>
            </div>

            <div class="tb-field tb-checkbox-field">
                <label style="display:flex;gap:8px;align-items:flex-start;cursor:pointer">
                    <input type="checkbox" name="consent_sepa" required style="margin-top:3px">
                    <span><?php _e('Den laufenden Jahresbeitrag bitte ich mittels Lastschrift von meinem Girokonto bei Fälligkeit einzuziehen.','club-manager'); ?> *</span>
                </label>
            </div>

            <?php if ( self::work_consent_on() ): ?>
            <div class="tb-field tb-checkbox-field">
                <label style="display:flex;gap:8px;align-items:flex-start;cursor:pointer">
                    <input type="checkbox" name="consent_work" required style="margin-top:3px">
                    <span><?php echo esc_html( self::work_text() ); ?> *</span>
                </label>
            </div>
            <?php endif; ?>

            <div class="tb-field tb-checkbox-field">
                <label style="display:flex;gap:8px;align-items:flex-start;cursor:pointer">
                    <input type="checkbox" name="consent_dsgvo" required style="margin-top:3px">
                    <span><?php _e('Ich willige ein, dass diese Website meine übermittelten Informationen speichert, sodass meine Anfrage beantwortet werden kann.','club-manager'); ?> *</span>
                </label>
            </div>

            <div class="tb-field">
                <label for="tb-j-iban"><?php _e('IBAN','club-manager'); ?> *</label>
                <input type="text" id="tb-j-iban" name="iban" placeholder="DE00 0000 0000 0000 0000 00" required autocomplete="off"><small id="tb-j-iban-msg" style="display:block;margin-top:4px"></small>
            </div>

            <div class="tb-field">
                <label for="tb-j-bank"><?php _e('Bank','club-manager'); ?> *</label>
                <input type="text" id="tb-j-bank" name="bank" required>
            </div>

            <?php echo TB_Captcha::render(); ?>

            <div class="tb-modal__error" id="tb-j-error" role="alert" hidden></div>

            <button type="submit" class="tb-btn tb-btn--primary" id="tb-j-submit" style="width:100%;justify-content:center;margin-top:10px">
                <?php _e('Beitrittsantrag senden','club-manager'); ?>
            </button>
        </form>

        <!-- Erfolgsmeldung bewusst AUSSERHALB des <form> platziert: würde sie
             innerhalb liegen, würde "form.style.display='none'" beim Absenden
             auch sie mit verstecken, da sie ein Kind-Element des Formulars wäre. -->
        <div class="tb-join-success" id="tb-j-success" hidden>
            <div class="tb-success-icon">✓</div>
            <p><?php _e('Vielen Dank für deinen Beitrittsantrag! Wir prüfen deine Angaben und melden uns in Kürze.','club-manager'); ?></p>
        </div>
        </div>

        <style>
        .tb-join-form-wrap { max-width: 560px; margin: 0 auto; }
        .tb-join-form .tb-field { margin-bottom: 18px; }
        .tb-join-form label { font-weight: 700; }
        .tb-checkbox-field span { font-size: 14px; line-height: 1.5; }
        .tb-join-success { text-align: center; padding: 20px; }
        /* Weitere Personen: gleiche Felder und Beschriftungen wie der übrige Antrag, nur ohne eigenen Kasten */
        .tb-family-section { background: none; border: 0; padding: 0; }
        .tb-family-row { margin: 0 0 6px; padding-top: 14px; border-top: 1px solid var(--tb-border, #ddd8cf); }
        .tb-family-row:first-child { border-top: 0; padding-top: 0; }
        .tb-family-row .tb-fam-name { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .tb-family-row .tb-field { margin-bottom: 14px; }
        .tb-family-row .tb-fam-title { font-weight: 700; margin: 0 0 8px; }
        .tb-family-remove { background: none; border: 0; padding: 0; margin: 0 0 8px; color: var(--tb-gray, #6b7280); text-decoration: underline; cursor: pointer; font-size: 13px; font-family: inherit; }
        .tb-family-remove:hover { color: #b32d2e; }
        @media (max-width: 560px) { .tb-family-row .tb-fam-name { grid-template-columns: 1fr; gap: 0; } }
        </style>

        <?php echo TB_Security::email_typo_script('tb-j-email'); ?>
        <script>
        (function(){
            const form = document.getElementById('tb-join-form');
            if (!form) return;

            // ── IBAN sofort prüfen (Länge + Prüfziffer) ─────────────
            (function(){
                const f = document.getElementById('tb-j-iban'), m = document.getElementById('tb-j-iban-msg');
                if (!f || !m) return;
                function ok(v){
                    v = v.replace(/\s+/g,'').toUpperCase();
                    if (!/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/.test(v)) return false;
                    if (v.indexOf('DE') === 0 && v.length !== 22) return false;
                    const r = v.slice(4) + v.slice(0,4); let rem = 0;
                    for (const c of r){ const n = /[A-Z]/.test(c) ? String(c.charCodeAt(0)-55) : c; for (const d of n) rem = (rem*10 + (+d)) % 97; }
                    return rem === 1;
                }
                function chk(){
                    const v = f.value.replace(/\s+/g,'').toUpperCase();
                    if (!v){ m.textContent=''; f.setCustomValidity(''); return; }
                    if (ok(v)){ m.style.color='#1a7f37'; m.textContent='✓ IBAN sieht gut aus'; f.setCustomValidity(''); }
                    else { const l = (v.indexOf('DE')===0 && v.length!==22) ? 'Eine deutsche IBAN hat 22 Stellen (eingegeben: '+v.length+').' : 'Prüfziffer stimmt nicht – bitte auf Tippfehler prüfen.'; m.style.color='#b32d2e'; m.textContent='⚠ '+l; f.setCustomValidity(l); }
                }
                f.addEventListener('blur', chk); f.addEventListener('input', function(){ if (m.textContent) chk(); });
            })();

            // ── Familienmitglieder: Sektion ein-/ausblenden ─────────
            const membershipSelect = document.getElementById('tb-j-membership');
            const familySection    = document.getElementById('tb-family-section');
            const familyRows       = document.getElementById('tb-family-rows');
            const familyAddBtn     = document.getElementById('tb-family-add');
            const maxFamily        = <?php echo (int) self::MAX_FAMILY_MEMBERS; ?>;
            let familyCount = 0;

            function isFamilySelected() {
                return <?php echo wp_json_encode( array_values( array_filter( self::membership_options(), [ __CLASS__, 'is_family' ] ) ) ); ?>.indexOf(membershipSelect.value) !== -1;
            }

            function updateFamilyVisibility() {
                const show = isFamilySelected();
                familySection.hidden = !show;
                if (show && familyCount === 0) addFamilyRow();
                if (!show) { familyRows.innerHTML = ''; familyCount = 0; }
                familyAddBtn.style.display = (familyCount >= maxFamily) ? 'none' : '';
            }

            function addFamilyRow() {
                if (familyCount >= maxFamily) return;
                familyCount++;
                const idx = familyCount;
                const row = document.createElement('div');
                row.className = 'tb-family-row';
                row.dataset.idx = idx;
                row.innerHTML =
                    '<p class="tb-fam-title"><?php echo esc_js(__('Weitere Person','club-manager')); ?> ' + idx + '</p>' +
                    '<div class="tb-fam-name">' +
                    '<div class="tb-field"><label><?php echo esc_js(__('Vorname','club-manager')); ?></label>' +
                    '<input type="text" name="family[' + idx + '][first_name]"></div>' +
                    '<div class="tb-field"><label><?php echo esc_js(__('Nachname','club-manager')); ?></label>' +
                    '<input type="text" name="family[' + idx + '][last_name]"></div></div>' +
                    '<div class="tb-field"><label><?php echo esc_js(__('Geburtsdatum (TT.MM.JJJJ)','club-manager')); ?></label>' +
                    '<input type="text" name="family[' + idx + '][birthdate]" placeholder="TT.MM.JJJJ" pattern="\\d{2}\\.\\d{2}\\.\\d{4}"></div>' +
                    '<div class="tb-field"><label><?php echo esc_js(__('Geschlecht','club-manager')); ?></label>' +
                    '<select name="family[' + idx + '][gender]">' +
                    '<option value="">—</option>' +
                    '<option value="m"><?php echo esc_js(__('Männlich','club-manager')); ?></option>' +
                    '<option value="f"><?php echo esc_js(__('Weiblich','club-manager')); ?></option>' +
                    '<option value="d"><?php echo esc_js(__('Divers','club-manager')); ?></option>' +
                    '</select></div>' +
                    '<button type="button" class="tb-family-remove"><?php echo esc_js(__('Person entfernen','club-manager')); ?></button>';

                row.querySelector('.tb-family-remove').addEventListener('click', function(){
                    row.remove();
                    familyCount--;
                    familyAddBtn.style.display = '';
                });

                familyRows.appendChild(row);
                if (familyCount >= maxFamily) familyAddBtn.style.display = 'none';
            }

            membershipSelect.addEventListener('change', updateFamilyVisibility);
            familyAddBtn.addEventListener('click', addFamilyRow);
            updateFamilyVisibility();

            // ── Formular absenden ────────────────────────────────────
            form.addEventListener('submit', function(e){
                e.preventDefault();
                const errEl = document.getElementById('tb-j-error');
                const okEl  = document.getElementById('tb-j-success');
                const btn   = document.getElementById('tb-j-submit');
                errEl.hidden = true;

                const data = new FormData(form);
                const email = data.get('email'), email2 = data.get('email_confirm');
                if (email !== email2) {
                    errEl.textContent = '<?php echo esc_js(__('Die E-Mail-Adressen stimmen nicht überein.','club-manager')); ?>';
                    errEl.hidden = false;
                    return;
                }
                const captchaField = '<?php echo esc_js(TB_Captcha::response_field_name()); ?>';
                const captchaGlobal = '<?php echo esc_js(TB_Captcha::js_global()); ?>';
                if (window[captchaGlobal] && typeof window[captchaGlobal].getResponse === 'function') {
                    try { data.set(captchaField, window[captchaGlobal].getResponse()); } catch(e){}
                }

                btn.disabled = true;
                btn.textContent = '<?php echo esc_js(__('Wird gesendet…','club-manager')); ?>';

                fetch('<?php echo esc_js(admin_url('admin-ajax.php')); ?>', {
                    method: 'POST',
                    body: data,
                }).then(r => {
                    return r.text().then(text => {
                        let json;
                        try {
                            json = JSON.parse(text);
                        } catch (e) {
                            // Server lieferte kein valides JSON (z.B. PHP-Notice/Fatal-Error
                            // vor der eigentlichen Antwort) – Rohtext zur Diagnose anzeigen
                            console.error('Ungültige Server-Antwort:', text);
                            throw new Error('invalid_json: ' + text.substring(0, 300));
                        }
                        return json;
                    });
                }).then(res => {
                    if (res.success) {
                        form.style.display = 'none';
                        okEl.hidden = false;
                    } else {
                        errEl.textContent = (res.data && res.data.message) || '<?php echo esc_js(__('Ein Fehler ist aufgetreten.','club-manager')); ?>';
                        errEl.hidden = false;
                        btn.disabled = false;
                        btn.textContent = '<?php echo esc_js(__('Beitrittsantrag senden','club-manager')); ?>';
                    }
                }).catch((err) => {
                    console.error('Beitritts-Formular Fehler:', err);
                    errEl.textContent = '<?php echo esc_js(__('Verbindungsfehler. Bitte versuche es erneut.','club-manager')); ?>'
                        + (err && err.message ? ' (' + err.message.substring(0, 150) + ')' : '');
                    errEl.hidden = false;
                    btn.disabled = false;
                    btn.textContent = '<?php echo esc_js(__('Beitrittsantrag senden','club-manager')); ?>';
                });
            });
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    // ── AJAX: Formular absenden ──────────────────────────────────────

    public function ajax_submit() {
        // Verhindert, dass PHP-Notices/Warnings (z.B. durch Drittanbieter-Plugins
        // oder Theme-Hooks) vor der JSON-Antwort ausgegeben werden und diese damit
        // ungültig machen ("Verbindungsfehler" im Browser, weil fetch().json()
        // an gemischtem Text+JSON scheitert). Betrifft nur diesen einen Request.
        @ini_set( 'display_errors', '0' );

        check_ajax_referer('tb_join_nonce', 'nonce');

        // Rate-Limiting gegen Spam: prüft nur, erhöht den Zähler NICHT hier.
        // Der Zähler wird weiter unten gezielt nur bei tatsächlichen
        // Fehlversuchen (Captcha falsch, Validierung fehlgeschlagen) erhöht –
        // ein normaler erfolgreicher Klick zählt nicht mit. Limit bewusst
        // grosszügig (10 statt 5), da auch Tippfehler beim ersten Versuch
        // (z.B. Mail-Bestätigung stimmt nicht überein) nicht sofort sperren sollen.
        if ( class_exists('TB_Security') && TB_Security::is_rate_limited('join_form', 10, 600) ) {
            wp_send_json_error(['message' => __('Zu viele Anfragen. Bitte warte einige Minuten.', 'club-manager')], 429);
        }

        // Captcha
        $captcha_token  = $_POST[ TB_Captcha::response_field_name() ] ?? '';
        $captcha_result = TB_Captcha::verify( $captcha_token );
        if ( is_wp_error($captcha_result) ) {
            if ( class_exists('TB_Security') ) TB_Security::increment_rate_limit('join_form', 600);
            wp_send_json_error(['message' => $captcha_result->get_error_message()]);
        }

        $first_name = sanitize_text_field( $_POST['first_name'] ?? '' );
        $last_name  = sanitize_text_field( $_POST['last_name']  ?? '' );
        $email      = sanitize_email( $_POST['email'] ?? '' );
        $birthdate_raw = sanitize_text_field( $_POST['birthdate'] ?? '' );
        $gender     = sanitize_text_field( $_POST['gender'] ?? '' );
        if ( ! in_array( $gender, ['m','f','d'], true ) ) $gender = '';
        $street     = sanitize_text_field( $_POST['street']   ?? '' );
        $zip_city   = sanitize_text_field( $_POST['zip_city'] ?? '' );
        $iban       = sanitize_text_field( $_POST['iban'] ?? '' );
        $bank       = sanitize_text_field( $_POST['bank'] ?? '' );
        $membership = sanitize_text_field( $_POST['membership_type'] ?? '' );

        if ( ! $first_name || ! $last_name )  wp_send_json_error(['message' => __( 'Bitte Vor- und Nachname angeben.', 'club-manager' )]);
        if ( ! is_email($email) )              wp_send_json_error(['message' => __( 'Bitte eine gültige E-Mail-Adresse angeben.', 'club-manager' )]);
        if ( empty($_POST['consent_join']) || empty($_POST['consent_sepa']) || empty($_POST['consent_dsgvo']) || ( self::work_consent_on() && empty($_POST['consent_work']) ) ) {
            wp_send_json_error(['message' => __( 'Bitte alle Einverständniserklärungen bestätigen.', 'club-manager' )]);
        }
        if ( ! in_array($membership, self::membership_options(), true) ) {
            wp_send_json_error(['message' => __( 'Ungültige Mitgliedschaftsart.', 'club-manager' )]);
        }
        // IBAN vollständig prüfen (Prüfziffer) – ein Zahlendreher fiele sonst erst als Rücklastschrift auf
        $iban = strtoupper( preg_replace( '/\s+/', '', $iban ) );
        if ( $iban !== '' && ! TB_Security::validate_iban( $iban ) ) {
            $why = ( strpos( $iban, 'DE' ) === 0 && strlen( $iban ) !== 22 ) ? sprintf( __( 'Eine deutsche IBAN hat 22 Stellen, deine Eingabe hat %d.', 'club-manager' ), strlen( $iban ) ) : __( 'Die Prüfziffer stimmt nicht.', 'club-manager' );
            wp_send_json_error(['message' => __( 'Die IBAN scheint nicht zu stimmen. ', 'club-manager' ) . $why . __( ' Bitte noch einmal mit der Bankkarte oder dem Kontoauszug vergleichen.', 'club-manager' )]);
        }

        // Geburtsdatum: tolerant parsen (TT.MM.JJJJ oder TT/MM/JJJJ)
        $birthdate = self::parse_birthdate( $birthdate_raw );
        if ( ! $birthdate ) wp_send_json_error(['message' => __( 'Bitte ein gültiges Geburtsdatum im Format TT.MM.JJJJ angeben.', 'club-manager' )]);
        if ( $bd_prob = TB_Security::birthdate_problem( $birthdate ) ) wp_send_json_error(['message' => $bd_prob . __( ' Bitte das Geburtsdatum prüfen.', 'club-manager' )]);

        // PLZ + Ort trennen ("12345 Musterstadt")
        $zip = ''; $city = $zip_city;
        if ( trim( $zip_city ) !== '' && ! preg_match('/^\d{5}\s+\S+/', trim( $zip_city ) ) ) {
            wp_send_json_error(['message' => __( 'Bitte Postleitzahl (5 Ziffern) und Ort angeben, z. B. „69181 Leimen“.', 'club-manager' )]);
        }
        if ( preg_match('/^(\d{4,5})\s+(.+)$/', $zip_city, $m) ) {
            $zip  = $m[1];
            $city = $m[2];
        }

        // ── Antrag archivieren (Rohdaten, unabhängig von der weiteren Verarbeitung) ──
        // Speichert exakt das, was eingereicht wurde – als Sicherheitsnetz für
        // den Fall, dass beim späteren Anlegen/Freigeben des Mitglieds etwas
        // schiefgeht oder Daten verloren gehen. Wird separat vom eigentlichen
        // Mitgliedsdatensatz aufbewahrt und kann im Backend eingesehen werden.
        self::archive_submission( 'main', $first_name, $last_name, $email, $_POST );

        $category_id = self::map_to_category_id( $membership );

        // IBAN/Konto verschlüsseln
        $iban_enc = $iban;
        $bic_enc  = '';
        if ( class_exists('TB_Security') && $iban ) {
            $iban_enc = TB_Security::encrypt($iban);
        }

        // Mandatsreferenz automatisch nach Vorstands-Schema vergeben
        // (TCG-YYYX-001), sobald eine IBAN angegeben wurde.
        $sepa_mandate_enc = '';
        if ( $iban && class_exists('TB_Members') ) {
            $generated = TB_Members::generate_sepa_mandate( $first_name, $last_name );
            if ( $generated ) {
                $sepa_mandate_enc = class_exists('TB_Security') ? TB_Security::encrypt($generated) : $generated;
            }
        }

        global $wpdb;
        $token = wp_generate_password(40, false);

        // Bei Familienmitgliedschaft: gemeinsame Gruppen-ID für Hauptperson + Angehörige
        $family_group_id = self::is_family( $membership )
            ? wp_generate_password(16, false)
            : null;

        $insert = $wpdb->insert( $wpdb->prefix . 'tb_members', [
            'first_name'             => $first_name,
            'last_name'              => $last_name,
            'email'                  => $email,
            'street'                 => $street,
            'zip'                    => $zip,
            'city'                   => $city,
            'birthdate'              => $birthdate,
            'gender'                 => $gender,
            'membership_type'        => $membership,
            'category_id'            => $category_id,
            'status'                 => 'pending_approval',
            'iban'                   => $iban_enc,
            'account_holder'         => $first_name . ' ' . $last_name,
            'sepa_mandate'           => $sepa_mandate_enc,
            'sepa_signed'            => null, // wird bei Freigabe = Eintrittsdatum gesetzt (Vorgabe Vorstand)
            'notes'                  => 'Bank: ' . $bank,
            'family_group_id'        => $family_group_id,
            'approval_token'         => $token,
            'approval_requested_at'  => current_time('mysql'),
        ] );

        if ( ! $insert ) {
            wp_send_json_error(['message' => __( 'Der Antrag konnte nicht gespeichert werden. Bitte versuche es später erneut.', 'club-manager' )]);
        }

        $member_id = (int) $wpdb->insert_id;

        // Archiv-Eintrag nachträglich mit der erzeugten Mitglieds-ID verknüpfen
        self::link_latest_archive_to_member( $member_id, $email, $family_group_id );

        // ── Weitere Familienmitglieder (nur bei Familienmitgliedschaft) ──
        $family_members = [];
        if ( $family_group_id && ! empty($_POST['family']) && is_array($_POST['family']) ) {
            foreach ( $_POST['family'] as $fam ) {
                $f_first = sanitize_text_field( $fam['first_name'] ?? '' );
                $f_last  = sanitize_text_field( $fam['last_name']  ?? '' );
                $f_bdate_raw = sanitize_text_field( $fam['birthdate'] ?? '' );
                $f_gender = sanitize_text_field( $fam['gender'] ?? '' );
                if ( ! in_array( $f_gender, ['m','f','d'], true ) ) $f_gender = '';

                // Zeile überspringen, wenn komplett leer
                if ( ! $f_first && ! $f_last && ! $f_bdate_raw ) continue;
                // Mindestens Vor- und Nachname nötig, sonst überspringen statt Fehler
                if ( ! $f_first || ! $f_last ) continue;

                $f_birthdate = self::parse_birthdate( $f_bdate_raw );

                $f_token = wp_generate_password(40, false);

                $f_insert = $wpdb->insert( $wpdb->prefix . 'tb_members', [
                    'first_name'             => $f_first,
                    'last_name'              => $f_last,
                    'email'                  => $email, // gemeinsame Familien-E-Mail
                    'street'                 => $street,
                    'zip'                    => $zip,
                    'city'                   => $city,
                    'birthdate'              => $f_birthdate,
                    'gender'                 => $f_gender,
                    'membership_type'        => __( 'Familienmitgliedschaft (Angehöriger)', 'club-manager' ),
                    'category_id'            => $category_id,
                    'status'                 => 'pending_approval',
                    'account_holder'         => $first_name . ' ' . $last_name,
                    'notes'                  => __( 'Familienmitglied zu: ', 'club-manager' ) . $first_name . ' ' . $last_name,
                    'family_group_id'        => $family_group_id,
                    'approval_token'         => $f_token,
                    'approval_requested_at'  => current_time('mysql'),
                ] );

                // Auch das Familienmitglied einzeln archivieren (eigener Rohdaten-Snapshot)
                if ( $f_insert ) {
                    self::archive_submission( 'family_member', $f_first, $f_last, $email, $fam, (int) $wpdb->insert_id, $family_group_id );
                }

                $family_members[] = [
                    'first_name' => $f_first,
                    'last_name'  => $f_last,
                    'birthdate'  => $f_bdate_raw ?: '—',
                ];
            }
        }

        // Freigabe-Mail versenden (inkl. Familienmitglieder-Übersicht)
        // In try-catch gekapselt: ein Mail-Fehler (z.B. SMTP-Plugin-Timeout)
        // darf die erfolgreiche Speicherung des Antrags nicht verhindern.
        try {
            $this->send_approval_request_email( $member_id, $token, [
                'first_name' => $first_name, 'last_name' => $last_name,
                'membership' => $membership, 'birthdate_raw' => $birthdate_raw,
                'street' => $street, 'zip' => $zip, 'city' => $city,
                'email' => $email, 'iban' => $iban, 'bank' => $bank,
                'family_members' => $family_members,
                'family_group_id' => $family_group_id,
            ] );
        } catch ( \Throwable $e ) {
            error_log( __( 'TB_JoinForm: Freigabe-Mail konnte nicht gesendet werden: ', 'club-manager' ) . $e->getMessage() );
        }

        if ( class_exists('TB_Security') ) TB_Security::reset_rate_limit('join_form');
        wp_send_json_success(['message' => 'Antrag erfolgreich gesendet.']);
    }

    // ── Freigabe-E-Mail an den Vorstand/Freigeber ───────────────────

    private static function send_approval_request_email( $member_id, $token, $fields ) {
        $approver = TB_Database::get_setting('join_approver_email', get_option('admin_email'));
        if ( ! $approver ) return;

        $approve_url = add_query_arg([
            'tb_approve_join' => 1,
            'id'              => $member_id,
            'token'           => $token,
        ], home_url('/'));

        $club_name = TB_Database::get_setting('club_name', get_bloginfo('name'));

        $subject = TB_Database::get_setting('join_email_subject', __( 'Neuer Beitrittsantrag – Freigabe erforderlich', 'club-manager' ));
        $body    = TB_Database::get_setting('join_email_body', '');

        // Familienmitglieder-Liste für die Mail aufbereiten
        $family_block = '';
        if ( ! empty($fields['family_members']) ) {
            $family_block = "\n\nWeitere Familienmitglieder:\n";
            foreach ( $fields['family_members'] as $fm ) {
                $family_block .= '- ' . $fm['first_name'] . ' ' . $fm['last_name'] . ' (geb. ' . $fm['birthdate'] . ")\n";
            }
        }

        $replacements = [
            '{vorname}'         => $fields['first_name'],
            '{nachname}'        => $fields['last_name'],
            '{mitgliedschaft}'  => $fields['membership'],
            '{geburtsdatum}'    => $fields['birthdate_raw'],
            '{strasse}'         => $fields['street'],
            '{plz}'             => $fields['zip'],
            '{ort}'             => $fields['city'],
            '{email}'           => $fields['email'],
            '{iban}'            => $fields['iban'],
            '{bank}'            => $fields['bank'],
            '{freigabe_link}'   => $approve_url,
            '{vereinsname}'     => $club_name,
            '{familienmitglieder}' => $family_block,
        ];
        $body = strtr( $body, $replacements );
        // Falls Vorlage den Platzhalter nicht enthält, trotzdem anhängen
        if ( $family_block && strpos(TB_Database::get_setting('join_email_body',''), '{familienmitglieder}') === false ) {
            $body .= $family_block;
        }
        $subject = strtr( $subject, $replacements );

        $html = nl2br( esc_html($body) );
        $html = str_replace(
            esc_html($approve_url),
            '<a href="'.esc_url($approve_url).'" style="display:inline-block;padding:12px 24px;background:#2D6A3F;color:#fff;border-radius:8px;text-decoration:none;font-weight:700;margin-top:10px">Beitritt jetzt freigeben</a>',
            $html
        );

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $club_name . ' <' . get_option('admin_email') . '>',
        ];

        // wp_mail_failed einmalig einhängen, um den genauen Fehlergrund zu protokollieren
        // (z.B. SMTP-Plugin-Fehler, ungültige Absenderadresse etc.)
        $capture_error = null;
        $error_capture = function( $wp_error ) use ( &$capture_error ) {
            $capture_error = $wp_error;
        };
        add_action( 'wp_mail_failed', $error_capture );

        $sent = wp_mail( $approver, $subject, $html, $headers );

        remove_action( 'wp_mail_failed', $error_capture );

        if ( ! $sent ) {
            $reason = $capture_error instanceof WP_Error ? $capture_error->get_error_message() : __( 'Unbekannter Fehler (wp_mail() gab false zurück)', 'club-manager' );
            error_log( "TB_JoinForm: Freigabe-Mail an {$approver} konnte NICHT gesendet werden: {$reason}" );
            // Zusätzlich in der DB protokollieren, damit es im Backend sichtbar ist
            update_option( 'tb_last_mail_error', sprintf(
                '[%s] Freigabe-Mail an %s fehlgeschlagen: %s',
                current_time('mysql'), $approver, $reason
            ) );
        } else {
            delete_option( 'tb_last_mail_error' );
        }

        return $sent;
    }

    // ── Freigabe-Link wird aufgerufen ────────────────────────────────

    /**
     * Verschickt die Freigabe-Anfrage-Mail an den Freigeber erneut – z.B.
     * wenn die ursprüngliche Mail nicht ankam (siehe Antrags-Archiv).
     * Nutzt die AKTUELLEN Mitgliedsdaten (nicht den alten Formular-Snapshot),
     * da diese ggf. inzwischen korrigiert wurden. Erzeugt bei Bedarf einen
     * neuen approval_token, falls noch keiner gespeichert ist.
     *
     * @return true|WP_Error
     */
    public static function resend_approval_request( $member_id ) {
        global $wpdb;
        $member = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_members WHERE id = %d", $member_id
        ) );
        if ( ! $member ) return new WP_Error('not_found', __( 'Mitglied nicht gefunden.', 'club-manager' ));
        if ( $member->status !== 'pending_approval' ) {
            return new WP_Error('wrong_status', __( 'Dieser Antrag wurde bereits freigegeben oder abgelehnt – eine Freigabe-Anfrage kann nur für offene Anträge erneut verschickt werden.', 'club-manager' ));
        }

        $token = $member->approval_token;
        if ( ! $token ) {
            $token = wp_generate_password(40, false);
            $wpdb->update( $wpdb->prefix . 'tb_members', ['approval_token' => $token], ['id' => $member_id] );
        }

        $family_members = [];
        if ( ! empty($member->family_group_id) ) {
            $siblings = $wpdb->get_results( $wpdb->prepare(
                "SELECT first_name, last_name, birthdate FROM {$wpdb->prefix}tb_members
                 WHERE family_group_id = %s AND id != %d",
                $member->family_group_id, $member_id
            ) );
            foreach ( $siblings as $s ) {
                $family_members[] = [
                    'first_name' => $s->first_name,
                    'last_name'  => $s->last_name,
                    'birthdate'  => $s->birthdate ? date_i18n('d.m.Y', strtotime($s->birthdate)) : '—',
                ];
            }
        }

        $iban = '';
        if ( ! empty($member->iban) && class_exists('TB_Security') ) {
            $iban = TB_Security::decrypt( (string) $member->iban );
        }
        $bank_note = '';
        if ( ! empty($member->notes) && strpos($member->notes, 'Bank:') === 0 ) {
            $bank_note = trim( substr($member->notes, strlen('Bank:')) );
        }

        $sent = self::send_approval_request_email( $member_id, $token, [
            'first_name'      => $member->first_name,
            'last_name'       => $member->last_name,
            'membership'      => $member->membership_type,
            'birthdate_raw'   => $member->birthdate ? date_i18n('d.m.Y', strtotime($member->birthdate)) : '',
            'street'          => $member->street,
            'zip'             => $member->zip,
            'city'            => $member->city,
            'email'           => $member->email,
            'iban'            => $iban,
            'bank'            => $bank_note,
            'family_members'  => $family_members,
            'family_group_id' => $member->family_group_id,
        ] );

        if ( ! $sent ) {
            return new WP_Error('send_failed', __( 'Freigabe-Mail konnte nicht gesendet werden (siehe Fehlerprotokoll unter Einstellungen).', 'club-manager' ));
        }
        return true;
    }

    public function maybe_handle_approval() {
        if ( empty($_GET['tb_approve_join']) ) return;
        if ( ! TB_Modules::enabled( 'members' ) ) return;

        $member_id = absint( $_GET['id']    ?? 0 );
        $token     = sanitize_text_field( $_GET['token'] ?? '' );

        if ( ! $member_id || ! $token ) {
            wp_die( __('Ungültiger Freigabe-Link.', 'club-manager') );
        }

        global $wpdb;
        $member = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_members WHERE id = %d", $member_id
        ) );

        if ( ! $member ) {
            wp_die( __('Mitglied nicht gefunden.', 'club-manager') );
        }

        if ( $member->status !== 'pending_approval' ) {
            $this->render_approval_page(
                __('Bereits bearbeitet', 'club-manager'),
                sprintf( __('Der Beitrittsantrag von %s %s wurde bereits bearbeitet (Status: %s).', 'club-manager'),
                    esc_html($member->first_name), esc_html($member->last_name), esc_html( TB_Labels::status( $member->status ) ) ),
                false
            );
            exit;
        }

        if ( ! hash_equals( (string) $member->approval_token, $token ) ) {
            wp_die( __('Der Freigabe-Link ist ungültig oder abgelaufen.', 'club-manager') );
        }

        // Mitgliedsnummer vergeben
        $max = (int) $wpdb->get_var("SELECT MAX(CAST(member_number AS UNSIGNED)) FROM {$wpdb->prefix}tb_members WHERE member_number REGEXP '^[0-9]+$'");
        $member_number = str_pad( $max + 1, 4, '0', STR_PAD_LEFT );

        $entry_date_now = current_time('Y-m-d');
        $wpdb->update( $wpdb->prefix . 'tb_members', [
            'status'         => 'active',
            'member_number'  => $member_number,
            'entry_date'     => $entry_date_now,
            'approved_at'    => current_time('mysql'),
            'approval_token' => null,
            'sepa_signed'    => $member->iban ? $entry_date_now : null,
        ], [ 'id' => $member_id ] );

        // WP-User anlegen, falls aktiviert
        if ( (bool) TB_Database::get_setting('member_invite_wp_user', 0) && $member->email ) {
            $existing = get_user_by('email', $member->email);
            if ( ! $existing ) {
                $username = sanitize_user( strtolower($member->first_name.'.'.$member->last_name) );
                $i = 1;
                while ( username_exists($username) ) $username = $username . $i++;
                $uid = wp_insert_user([
                    'user_login'   => $username,
                    'user_email'   => $member->email,
                    'display_name' => $member->first_name . ' ' . $member->last_name,
                    'first_name'   => $member->first_name,
                    'last_name'    => $member->last_name,
                    'user_pass'    => wp_generate_password(14),
                    'role'         => 'tb_member',
                ]);
                if ( ! is_wp_error($uid) ) {
                    $wpdb->update( $wpdb->prefix . 'tb_members', ['wp_user_id' => $uid], ['id' => $member_id] );
                    wp_new_user_notification( $uid, null, 'user' );
                }
            }
        }

        // Willkommensmail senden (editierbare Vorlage)
        self::send_welcome_email( $member_id, $member_number );

        // ── Familienmitglieder mit derselben Gruppen-ID automatisch mit freigeben ──
        $family_count = 0;
        if ( ! empty($member->family_group_id) ) {
            $family_count = self::approve_family_group( $member->family_group_id, $member_id, $member_number );
        }

        $message = $family_count > 0
            ? sprintf( __('%s %s wurde erfolgreich als Mitglied freigeschaltet (Mitgliedsnummer %s). %d weitere(s) Familienmitglied(er) wurden ebenfalls freigegeben. Willkommensmails wurden versendet.', 'club-manager'),
                esc_html($member->first_name), esc_html($member->last_name), esc_html($member_number), $family_count )
            : sprintf( __('%s %s wurde erfolgreich als Mitglied freigeschaltet (Mitgliedsnummer %s). Eine Willkommensmail wurde versendet.', 'club-manager'),
                esc_html($member->first_name), esc_html($member->last_name), esc_html($member_number) );

        $this->render_approval_page(
            __('Beitritt freigegeben ✓', 'club-manager'),
            $message,
            true
        );
        exit;
    }

    /**
     * Gibt alle Familienmitglieder einer family_group_id frei
     * (außer der bereits separat freigegebenen Hauptperson).
     * Jedes erhält eine eigene fortlaufende Mitgliedsnummer und Willkommensmail.
     *
     * @return int Anzahl freigegebener Familienmitglieder
     */
    public static function approve_family_group( $family_group_id, $exclude_member_id, $shared_member_number ) {
        global $wpdb;

        $pending = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_members
             WHERE family_group_id = %s AND status = 'pending_approval' AND id != %d",
            $family_group_id, $exclude_member_id
        ) );

        $count = 0;
        foreach ( $pending as $fam_member ) {
            $max = (int) $wpdb->get_var("SELECT MAX(CAST(member_number AS UNSIGNED)) FROM {$wpdb->prefix}tb_members WHERE member_number REGEXP '^[0-9]+$'");
            $fam_number = str_pad( $max + 1, 4, '0', STR_PAD_LEFT );

            $fam_entry_date = current_time('Y-m-d');
            $wpdb->update( $wpdb->prefix . 'tb_members', [
                'status'         => 'active',
                'member_number'  => $fam_number,
                'entry_date'     => $fam_entry_date,
                'approved_at'    => current_time('mysql'),
                'approval_token' => null,
                'sepa_signed'    => $fam_member->iban ? $fam_entry_date : null,
            ], [ 'id' => $fam_member->id ] );

            // Kein eigener WP-User für Angehörige ohne eigene E-Mail nötig –
            // sie teilen sich i.d.R. die Familien-E-Mail-Adresse.
            // Willkommensmail nur senden, wenn eine eigene E-Mail hinterlegt wurde.
            if ( ! empty($fam_member->email) ) {
                self::send_welcome_email( $fam_member->id, $fam_number );
            }

            $count++;
        }

        return $count;
    }

    public static function send_welcome_email( $member_id, $member_number ) {
        global $wpdb;
        $member = $wpdb->get_row( $wpdb->prepare(
            "SELECT m.*, c.name as category_name FROM {$wpdb->prefix}tb_members m
             LEFT JOIN {$wpdb->prefix}tb_member_categories c ON c.id = m.category_id
             WHERE m.id = %d", $member_id
        ) );
        if ( ! $member || ! $member->email ) return;

        $club_name = TB_Database::get_setting('club_name', get_bloginfo('name'));
        $subject   = TB_Database::get_setting('welcome_email_subject', __( 'Willkommen im {vereinsname}!', 'club-manager' ));
        $body      = TB_Database::get_setting('welcome_email_body', '');

        $anrede = self::build_salutation( $member );

        $replacements = [
            '{vorname}'         => $member->first_name,
            '{nachname}'        => $member->last_name,
            '{mitgliedsnummer}' => $member_number,
            '{mitgliedschaft}'  => $member->membership_type ?: ($member->category_name ?? ''),
            '{vereinsname}'     => $club_name,
            '{anrede}'          => $anrede,
        ];
        $subject = strtr( $subject, $replacements );
        $body    = strtr( $body, $replacements );

        $html = nl2br( esc_html($body) );
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $club_name . ' <' . get_option('admin_email') . '>',
        ];

        wp_mail( $member->email, $subject, $html, $headers );
    }

    /**
     * Baut eine passende, geschlechtsneutrale Anrede aus dem Mitgliedsdatensatz.
     *
     * - Hauptperson einer Familienmitgliedschaft (hat family_group_id, aber ist
     *   nicht als "Familienmitgliedschaft (Angehöriger)" markiert):
     *   "Liebe Familie {Nachname}"
     * - Einzelne Familienmitglieder (Angehörige, eigene Mail hinterlegt):
     *   "Hallo {Vorname}"
     * - Einzelmitgliedschaft / Förder- / sonstige: "Hallo {Vorname}"
     */
    private static function build_salutation( $member ) {
        $is_family_main = ! empty($member->family_group_id)
            && ( $member->membership_type === 'Familienmitgliedschaft' || self::is_family( (string) $member->membership_type ) );

        if ( $is_family_main ) {
            return sprintf( __('Liebe Familie %s', 'club-manager'), $member->last_name );
        }

        return sprintf( __('Hallo %s', 'club-manager'), $member->first_name );
    }

    private function render_approval_page( $title, $message, $success ) {
        $color = $success ? '#2D6A3F' : '#C17A3F';
        ?>
        <!DOCTYPE html>
        <html lang="de">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo esc_html($title); ?></title>
            <style>
                body { font-family: -apple-system, sans-serif; background: #F8F6F2; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
                .box { background: #fff; border-radius: 12px; padding: 40px; max-width: 480px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
                .icon { width: 64px; height: 64px; background: <?php echo $color; ?>; color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 900; margin: 0 auto 20px; }
                h1 { color: <?php echo $color; ?>; font-size: 1.3rem; margin-bottom: 12px; }
                p { color: #555; line-height: 1.6; }
                a.btn { display: inline-block; margin-top: 20px; padding: 10px 24px; background: <?php echo $color; ?>; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 700; }
            </style>
        </head>
        <body>
            <div class="box">
                <div class="icon"><?php echo $success ? '✓' : 'i'; ?></div>
                <h1><?php echo esc_html($title); ?></h1>
                <p><?php echo esc_html($message); ?></p>
                <a class="btn" href="<?php echo esc_url(home_url('/')); ?>"><?php _e('Zur Website', 'club-manager'); ?></a>
            </div>
        </body>
        </html>
        <?php
    }
}
