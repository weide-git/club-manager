<?php if ( ! defined('ABSPATH') ) exit;
// Eingebunden im Reiter „Arbeitsstunden“ (fees.php): offene Webmeldungen + Sammelerfassung. Erwartet $year und $members.
$tb_all   = $members ?? TB_Members::get_list( [ 'status' => 'active', 'limit' => 9999 ] );
$tb_mname = []; foreach ( $tb_all as $m ) $tb_mname[ (int) $m->id ] = $m->last_name . ', ' . $m->first_name;
$tb_cats  = TB_Members::get_categories( false ); $tb_catname = []; foreach ( $tb_cats as $c ) $tb_catname[ (int) $c->id ] = $c->name;
$tb_helper_cats = TB_Roles::get_helper_member_categories();
if ( $tb_helper_cats ) { $tb_all = array_filter( $tb_all, fn( $m ) => in_array( (int) $m->category_id, $tb_helper_cats, true ) ); }

if ( isset( $_GET['wh_ok'] ) ): $op = sanitize_key( $_GET['wh_op'] ?? '' ); ?>
<div class="notice notice-success is-dismissible"><p><?php
    printf( esc_html( $op === 'reject' ? _n( '%d Meldung abgelehnt.', '%d Meldungen abgelehnt.', (int) $_GET['wh_ok'], 'club-manager' ) : _n( '%d Meldung bestätigt und als Arbeitsstunden eingetragen.', '%d Meldungen bestätigt und als Arbeitsstunden eingetragen.', (int) $_GET['wh_ok'], 'club-manager' ) ), (int) $_GET['wh_ok'] );
    if ( ! empty( $_GET['wh_skip'] ) ) printf( ' ' . esc_html__( '%d übersprungen (kein Mitglied gewählt, nicht berechtigt oder schon bearbeitet).', 'club-manager' ), (int) $_GET['wh_skip'] ); ?></p></div>
<?php endif;
if ( isset( $_GET['bulk_ok'] ) ): ?>
<div class="notice notice-success is-dismissible"><p><?php printf( esc_html__( 'Sammelerfassung: %d Personen erfasst.', 'club-manager' ), (int) $_GET['bulk_ok'] );
    if ( ! empty( $_GET['bulk_dup'] ) ) printf( ' ' . esc_html__( '%d übersprungen, weil derselbe Eintrag schon vorhanden war.', 'club-manager' ), (int) $_GET['bulk_dup'] );
    if ( ! empty( $_GET['bulk_skip'] ) ) printf( ' ' . esc_html__( '%d übersprungen (nicht berechtigt oder nicht aktiv).', 'club-manager' ), (int) $_GET['bulk_skip'] ); ?></p></div>
<?php elseif ( isset( $_GET['bulk_err'] ) ): ?>
<div class="notice notice-error"><p><?php _e( 'Sammelerfassung nicht gespeichert: Bitte Datum, Stunden (0,25–24) und mindestens eine Person angeben.', 'club-manager' ); ?></p></div>
<?php endif;

// ── Offene Meldungen von der Webseite ──
if ( TB_Work_Reports::queue_active() ):
    $pending = TB_Work_Reports::pending();
    $decided = TB_Work_Reports::recent_decided();
    $hours_tbl = $GLOBALS['wpdb']->prefix . 'tb_work_hours';
?>
<div id="tb-wh-reports" style="background:#fff;border:2px solid <?php echo $pending ? '#b45309' : '#ddd'; ?>;border-radius:8px;padding:14px 18px;margin:0 0 20px;max-width:1200px">
    <h3 style="margin-top:0">📥 <?php _e( 'Meldungen von der Webseite', 'club-manager' ); ?> <?php if ( $pending ): ?><span style="background:#b45309;color:#fff;border-radius:10px;padding:1px 9px;font-size:13px"><?php echo count( $pending ); ?> <?php _e( 'offen', 'club-manager' ); ?></span><?php endif; ?></h3>
    <?php if ( ! $pending ): ?>
        <p class="description"><?php _e( 'Keine offenen Meldungen. Helfer melden Stunden über das Formular mit dem Shortcode [club_hours].', 'club-manager' ); ?></p>
    <?php else: ?>
    <p class="description"><?php _e( 'Diese Stunden wurden ohne Anmeldung gemeldet und zählen erst nach deiner Bestätigung. Der Club Manager schlägt das Mitglied anhand des Namens vor (✓ = eindeutig, ≈ = ähnlich – bitte prüfen). Eindeutige Treffer sind schon angehakt.', 'club-manager' ); ?></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="tb-wh-form">
        <?php wp_nonce_field( 'tb_wh_decide' ); ?><input type="hidden" name="action" value="tb_wh_decide"><input type="hidden" name="year" value="<?php echo (int) $year; ?>">
        <table class="widefat striped" style="margin:8px 0">
            <thead><tr><th style="width:28px"><input type="checkbox" id="tb-wh-all" title="<?php esc_attr_e( 'alle', 'club-manager' ); ?>"></th><th><?php _e( 'Gemeldet als', 'club-manager' ); ?></th><th><?php _e( 'Datum', 'club-manager' ); ?></th><th><?php _e( 'Std.', 'club-manager' ); ?></th><th><?php _e( 'Tätigkeit', 'club-manager' ); ?></th><th style="min-width:260px"><?php _e( 'Mitglied (Vorschlag)', 'club-manager' ); ?></th></tr></thead>
            <tbody>
            <?php foreach ( $pending as $r ):
                $s = TB_Work_Reports::suggest( $r->first_name, $r->last_name );
                $pre = $s['exact'] ?: ( $s['cands'][0][0] ?? 0 ); $is_exact = (bool) $s['exact'];
                $cand_ids = array_map( fn( $c ) => $c[0], $s['cands'] );
                $dupe = $pre ? (bool) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( "SELECT id FROM {$hours_tbl} WHERE member_id = %d AND date = %s AND hours = %f", $pre, $r->work_date, $r->hours ) ) : false;
            ?>
            <tr>
                <td><input type="checkbox" class="tb-wh-cb" name="ids[]" value="<?php echo (int) $r->id; ?>" <?php checked( $is_exact && ! $dupe ); ?>></td>
                <td><strong><?php echo esc_html( $r->last_name . ', ' . $r->first_name ); ?></strong><br><span class="description"><?php echo esc_html( mysql2date( 'd.m. H:i', $r->created_at ) ); ?></span></td>
                <td><?php echo esc_html( mysql2date( 'd.m.Y', $r->work_date ) ); ?></td>
                <td><?php echo esc_html( number_format_i18n( (float) $r->hours, 2 ) ); ?></td>
                <td><?php echo esc_html( $r->description ); ?></td>
                <td>
                    <select name="member[<?php echo (int) $r->id; ?>]" style="max-width:300px">
                        <option value="">— <?php _e( 'Mitglied wählen', 'club-manager' ); ?> —</option>
                        <?php if ( $s['ambiguous'] ?? [] ): ?><optgroup label="<?php esc_attr_e( 'Mehrere mit diesem Namen', 'club-manager' ); ?>"><?php foreach ( $s['ambiguous'] as $id ): if ( ! isset( $tb_mname[ $id ] ) ) continue; ?><option value="<?php echo (int) $id; ?>"><?php echo esc_html( $tb_mname[ $id ] ); ?></option><?php endforeach; ?></optgroup><?php endif; ?>
                        <?php if ( $pre && isset( $tb_mname[ $pre ] ) ): ?><optgroup label="<?php echo esc_attr( $is_exact ? __( '✓ Vorschlag', 'club-manager' ) : __( '≈ ähnlich – bitte prüfen', 'club-manager' ) ); ?>">
                            <?php foreach ( array_unique( array_merge( [ $pre ], $cand_ids ) ) as $id ): if ( ! isset( $tb_mname[ $id ] ) ) continue; ?><option value="<?php echo (int) $id; ?>" <?php selected( $id, $pre ); ?>><?php echo esc_html( ( $id === $s['exact'] ? '✓ ' : '≈ ' ) . $tb_mname[ $id ] ); ?></option><?php endforeach; ?></optgroup><?php endif; ?>
                        <optgroup label="<?php esc_attr_e( 'Alle Mitglieder', 'club-manager' ); ?>"><?php foreach ( $tb_all as $m ): ?><option value="<?php echo (int) $m->id; ?>"><?php echo esc_html( $m->last_name . ', ' . $m->first_name ); ?></option><?php endforeach; ?></optgroup>
                    </select>
                    <?php if ( ! $pre ): ?><br><span style="color:#b32d2e;font-size:12px"><?php _e( 'Kein Mitglied mit diesem Namen gefunden – bitte zuordnen oder ablehnen.', 'club-manager' ); ?></span>
                    <?php elseif ( $dupe ): ?><br><span style="color:#b45309;font-size:12px">⚠ <?php _e( 'Gleicher Eintrag (Datum, Stunden) existiert schon.', 'club-manager' ); ?></span><?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <button class="button button-primary" name="op" value="approve" onclick="return confirm('<?php echo esc_js( __( 'Die angehakten Meldungen bestätigen und als Arbeitsstunden eintragen?', 'club-manager' ) ); ?>')">✓ <?php _e( 'Angehakte bestätigen', 'club-manager' ); ?></button>
            <button class="button" name="op" value="reject" onclick="return confirm('<?php echo esc_js( __( 'Die angehakten Meldungen ablehnen? Es werden keine Stunden eingetragen.', 'club-manager' ) ); ?>')">✕ <?php _e( 'Angehakte ablehnen', 'club-manager' ); ?></button>
            <span class="description"><?php _e( 'Mitglied vor dem Bestätigen prüfen oder ändern.', 'club-manager' ); ?></span>
        </p>
    </form>
    <script>(function(){var a=document.getElementById('tb-wh-all');if(a)a.addEventListener('change',function(){document.querySelectorAll('.tb-wh-cb').forEach(function(c){c.checked=a.checked;});});})();</script>
    <?php endif; ?>
    <?php if ( $decided ): ?>
    <details style="margin-top:8px"><summary style="cursor:pointer"><?php _e( 'Zuletzt bearbeitet', 'club-manager' ); ?></summary>
        <table class="widefat striped" style="margin-top:6px"><tbody>
        <?php foreach ( $decided as $r ): ?><tr><td><?php echo esc_html( $r->last_name . ', ' . $r->first_name ); ?></td><td><?php echo esc_html( mysql2date( 'd.m.Y', $r->work_date ) . ' · ' . number_format_i18n( (float) $r->hours, 2 ) . ' h · ' . $r->description ); ?></td>
            <td><?php echo $r->status === 'approved' ? '✓ ' . esc_html( $tb_mname[ (int) $r->member_id ] ?? '' ) : '✕ ' . esc_html__( 'abgelehnt', 'club-manager' ); ?></td><td class="description"><?php echo esc_html( mysql2date( 'd.m.Y H:i', $r->decided_at ) ); ?></td></tr><?php endforeach; ?>
        </tbody></table></details>
    <?php endif; ?>
    <?php if ( current_user_can( 'administrator' ) ): ?>
    <details style="margin-top:8px"><summary style="cursor:pointer"><?php _e( 'Einstellungen für das Webformular', 'club-manager' ); ?></summary>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px">
            <?php wp_nonce_field( 'tb_wh_settings' ); ?><input type="hidden" name="action" value="tb_wh_settings"><input type="hidden" name="year" value="<?php echo (int) $year; ?>">
            <p><?php _e( 'Shortcode für die Webseite:', 'club-manager' ); ?> <code>[club_hours]</code></p>
            <p><label><?php _e( 'Bei neuen Meldungen E-Mail an (Adressen mit Komma; leer = keine Mail)', 'club-manager' ); ?><br><input type="text" name="wh_public_notify" class="large-text" value="<?php echo esc_attr( implode( ', ', TB_Work_Reports::notify_emails() ) ); ?>" placeholder="vorstand@verein.de"></label></p>
            <p><label><?php _e( 'Höchstens Stunden je Person und Meldung', 'club-manager' ); ?> <input type="number" name="wh_public_max_hours" min="1" max="24" step="0.5" value="<?php echo esc_attr( TB_Work_Reports::max_hours() ); ?>" style="width:70px"></label></p>
            <?php submit_button( __( 'Speichern', 'club-manager' ), 'secondary', 'submit', false ); ?>
        </form></details>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Sammelerfassung -->
<div id="tb-wh-bulk" style="background:#f9f9f9;border:1px solid #ddd;padding:16px;border-radius:6px;margin-bottom:20px;max-width:1200px">
    <h3 style="margin-top:0">👥 <?php _e( 'Arbeitsstunden für mehrere Personen auf einmal erfassen', 'club-manager' ); ?></h3>
    <p class="description"><?php _e( 'Zum Beispiel nach einem Arbeitseinsatz: Datum, Stunden und Tätigkeit einmal eintragen, dann alle Teilnehmer ankreuzen. Die Stunden sind sofort bestätigt.', 'club-manager' ); ?></p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="tb-bulk-form">
        <?php wp_nonce_field( 'tb_add_work_hours_bulk' ); ?><input type="hidden" name="action" value="tb_add_work_hours_bulk">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:10px">
            <div><label><?php _e( 'Datum', 'club-manager' ); ?><br><input type="date" name="date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label></div>
            <div><label><?php _e( 'Stunden je Person', 'club-manager' ); ?><br><input type="number" name="hours" step="0.25" min="0.25" max="24" value="3" required style="width:90px"></label></div>
            <div style="flex:1;min-width:220px"><label><?php _e( 'Tätigkeit', 'club-manager' ); ?><br><input type="text" name="description" class="regular-text" style="width:100%" placeholder="z. B. Arbeitseinsatz Saisonabschluss" required></label></div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:6px">
            <input type="search" id="tb-bulk-q" placeholder="<?php esc_attr_e( 'Name suchen …', 'club-manager' ); ?>" style="min-width:200px">
            <select id="tb-bulk-cat"><option value=""><?php _e( 'alle Kategorien', 'club-manager' ); ?></option><?php foreach ( $tb_cats as $c ): ?><option value="<?php echo (int) $c->id; ?>"><?php echo esc_html( $c->name ); ?></option><?php endforeach; ?></select>
            <button type="button" class="button" id="tb-bulk-vis"><?php _e( 'Alle angezeigten anhaken', 'club-manager' ); ?></button>
            <button type="button" class="button" id="tb-bulk-none"><?php _e( 'Keine', 'club-manager' ); ?></button>
            <strong id="tb-bulk-count" style="margin-left:auto">0 <?php _e( 'ausgewählt', 'club-manager' ); ?></strong>
        </div>
        <div style="columns:3 230px;max-height:280px;overflow:auto;border:1px solid #dcdcde;border-radius:6px;padding:8px 12px;background:#fff">
        <?php foreach ( $tb_all as $m ): ?><label class="tb-bulk-item" data-name="<?php echo esc_attr( mb_strtolower( $m->last_name . ' ' . $m->first_name ) ); ?>" data-cat="<?php echo (int) $m->category_id; ?>" style="display:block;margin:2px 0;break-inside:avoid"><input type="checkbox" name="member_ids[]" value="<?php echo (int) $m->id; ?>"> <?php echo esc_html( $m->last_name . ', ' . $m->first_name ); ?></label><?php endforeach; ?>
        </div>
        <p><button class="button button-primary" id="tb-bulk-submit"><?php _e( 'Für die Angehakten erfassen', 'club-manager' ); ?></button></p>
    </form>
    <script>(function(){var f=document.getElementById('tb-bulk-form');if(!f)return;var items=[].slice.call(f.querySelectorAll('.tb-bulk-item')),q=document.getElementById('tb-bulk-q'),cat=document.getElementById('tb-bulk-cat'),cnt=document.getElementById('tb-bulk-count');
    function vis(i){return i.style.display!=='none';}
    function upd(){var n=f.querySelectorAll('input[name="member_ids[]"]:checked').length;cnt.textContent=n+' <?php echo esc_js( __( 'ausgewählt', 'club-manager' ) ); ?>';}
    function filt(){var t=q.value.trim().toLowerCase(),c=cat.value;items.forEach(function(i){i.style.display=((!t||i.dataset.name.indexOf(t)>-1)&&(!c||i.dataset.cat===c))?'block':'none';});}
    q.addEventListener('input',filt);cat.addEventListener('change',filt);
    document.getElementById('tb-bulk-vis').addEventListener('click',function(){items.forEach(function(i){if(vis(i))i.querySelector('input').checked=true;});upd();});
    document.getElementById('tb-bulk-none').addEventListener('click',function(){items.forEach(function(i){i.querySelector('input').checked=false;});upd();});
    f.addEventListener('change',upd);
    f.addEventListener('submit',function(e){var n=f.querySelectorAll('input[name="member_ids[]"]:checked').length;if(!n){e.preventDefault();alert('<?php echo esc_js( __( 'Bitte mindestens eine Person ankreuzen.', 'club-manager' ) ); ?>');return;}if(!confirm(n+' <?php echo esc_js( __( 'Personen erfassen?', 'club-manager' ) ); ?>'))e.preventDefault();});upd();})();</script>
</div>
