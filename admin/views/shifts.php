<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Shifts::can() ) wp_die( __('Keine Berechtigung.', 'club-manager') );
global $wpdb;
$pid  = absint( $_GET['plan'] ?? 0 ); $plan = $pid ? TB_Shifts::plan( $pid ) : null;
$tab  = sanitize_key( $_GET['tab'] ?? 'slots' ); if ( ! in_array( $tab, [ 'slots', 'signups', 'settings' ], true ) ) $tab = 'slots';
$url  = fn( $a = [] ) => esc_url( add_query_arg( array_merge( [ 'page' => 'tennis-shifts' ], $a ), admin_url( 'admin.php' ) ) );
$post = function ( $op, $extra = [], $fid = '' ) use ( $pid ) { echo '<form ' . ( $fid ? 'id="' . esc_attr( $fid ) . '" ' : '' ) . 'method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">'; wp_nonce_field( 'tb_shifts' ); echo '<input type="hidden" name="action" value="tb_shifts"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="plan" value="' . (int) $pid . '">'; foreach ( $extra as $k => $v ) echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; };
$box  = 'background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:12px 16px;margin:10px 0;max-width:1000px';
$sphere_names = TB_Shifts::NAMES;
?>
<div class="wrap tb-admin">
<h1>🗓 <?php _e('Dienstpläne', 'club-manager'); ?></h1>
<?php if ( ! empty( $_GET['ok'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.', 'club-manager'); ?></p></div><?php endif; ?>
<?php if ( isset( $_GET['credited'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( '%d Eintragung(en) als Arbeitsstunden gebucht.', (int) $_GET['credited'] ) ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>

<?php if ( ! $plan ): // ── Übersicht ?>
<p class="description" style="max-width:820px"><?php _e('Plane Einsätze für Feste, z. B. den Kirmes-Stand: Dienste mit Zeit, Helferzahl und Stunden. Die Helfer tragen sich über einen Link ohne Anmeldung selbst ein (wie bei Doodle). Nach dem Fest buchst du die Stunden mit einem Klick als Arbeitsstunden.', 'club-manager'); ?></p>
<table class="widefat striped" style="max-width:1000px"><thead><tr><th><?php _e('Plan','club-manager'); ?></th><th><?php _e('Dienste','club-manager'); ?></th><th><?php _e('Eintragungen','club-manager'); ?></th><th><?php _e('Offen zuzuordnen','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th></tr></thead><tbody>
<?php foreach ( TB_Shifts::plans() as $p ): ?><tr><td><a href="<?php echo $url( [ 'plan' => $p->id ] ); ?>"><strong><?php echo esc_html( $p->title ); ?></strong></a></td><td><?php echo (int) $p->slots; ?></td><td><?php echo (int) $p->signups; ?></td>
    <td><?php echo (int) $p->unassigned ? '<span style="color:#b45309">⚠ ' . (int) $p->unassigned . '</span>' : '–'; ?></td><td><?php echo $p->status === 'open' ? '🟢 offen' : '🔒 geschlossen'; ?></td></tr><?php endforeach; ?>
</tbody></table>
<h2><?php _e('Neuen Plan anlegen', 'club-manager'); ?></h2>
<?php $post( 'plan_add' ); ?><div style="<?php echo $box; ?>">
    <p><input type="text" name="title" placeholder="<?php esc_attr_e('z. B. Kirmes 2027 – Getränkestand','club-manager'); ?>" style="width:100%;max-width:520px" required></p>
    <p><textarea name="description" rows="3" style="width:100%;max-width:520px" placeholder="<?php esc_attr_e('Kurzer Text für die Helfer (optional)','club-manager'); ?>"></textarea></p>
    <p><label><input type="checkbox" name="send_mail" value="1" checked> <?php _e('Bestätigungs-Mail mit Abmelde-Link senden','club-manager'); ?></label> · <label><input type="checkbox" name="ask_phone" value="1"> <?php _e('Telefonnummer abfragen','club-manager'); ?></label>
       · <?php _e('Namen anzeigen:','club-manager'); ?> <select name="show_names"><?php foreach ( $sphere_names as $k => $l ) echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; ?></select></p>
<?php $PL = (object) []; ?>
    <p><label><input type="checkbox" name="allow_cancel" value="1" <?php checked( ! empty( $PL->allow_cancel ) ); ?>> <?php _e('Selbst abmelden per Link erlauben','club-manager'); ?></label>
       <?php _e('· nur bis','club-manager'); ?> <input type="number" name="cancel_days" min="0" max="365" value="<?php echo (int) ( $PL->cancel_days ?? 0 ); ?>" style="width:60px"> <?php _e('Tage vor dem Dienst (0 = jederzeit)','club-manager'); ?><br>
       <span class="description"><?php _e('Standard: aus. Dann ist die Eintragung verbindlich und die Bestätigungsmail enthält keinen Abmelde-Link; Absagen laufen über dich (🗑 in „Eintragungen“). Mit Frist können Helfer sich nur rechtzeitig austragen.','club-manager'); ?></span></p>
    <p><input type="text" name="cancel_info" maxlength="255" value="<?php echo esc_attr( (string) ( $PL->cancel_info ?? '' ) ); ?>" placeholder="<?php esc_attr_e('Hinweis zur Absage, z. B. „Bei Verhinderung bitte Ersatz suchen und Anna anrufen: 0151 …“','club-manager'); ?>" style="width:100%;max-width:620px"></p>
    <p><button class="button button-primary"><?php _e('Plan anlegen','club-manager'); ?></button></p></div></form>

<?php else: // ── Plan
    $slots = TB_Shifts::slots( $plan->id ); $su = TB_Shifts::signups( $plan->id ); $members = TB_Bank::member_options();
    $unassigned = 0; foreach ( $su as $l ) foreach ( $l as $u ) if ( $u->status === 'signed' && ! $u->member_id ) $unassigned++;
    $mem_select = function ( $name, $sel = 0 ) use ( $members ) { $o = '<select name="' . esc_attr( $name ) . '" style="max-width:240px"><option value="0">— kein Mitglied / extern —</option>'; foreach ( $members as $id => $l ) $o .= '<option value="' . (int) $id . '"' . selected( (int) $sel, (int) $id, false ) . '>' . esc_html( $l ) . '</option>'; return $o . '</select>'; };
    $link = TB_Shifts::link( $plan ); ?>
<p><a href="<?php echo $url(); ?>">← <?php _e('Alle Pläne', 'club-manager'); ?></a></p>
<h2 style="margin-top:0"><?php echo esc_html( $plan->title ); ?> <?php echo $plan->status === 'open' ? '🟢' : '🔒'; ?></h2>
<div style="<?php echo $box; ?>"><strong><?php _e('Link zum Verschicken:', 'club-manager'); ?></strong>
    <input type="text" readonly value="<?php echo esc_attr( $link ); ?>" style="width:100%;max-width:560px" onclick="this.select()"> <a class="button" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener"><?php _e('Ansehen','club-manager'); ?></a>
    <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tb_shifts_print&plan=' . $plan->id ), 'tb_shifts_print_' . $plan->id ) ); ?>" target="_blank"><?php _e('Druckliste','club-manager'); ?></a>
    <?php $post( 'plan_toggle' ); ?><button class="button"><?php echo $plan->status === 'open' ? esc_html__( 'Eintragung schließen', 'club-manager' ) : esc_html__( 'Wieder öffnen', 'club-manager' ); ?></button></form>
    <p class="description" style="margin:6px 0 0"><?php _e('Den Link per E-Mail, WhatsApp oder Aushang verteilen. Wer ihn kennt, kann sich eintragen – eine Anmeldung ist nicht nötig. Alternativ den Plan per Shortcode in eine Seite einbetten:', 'club-manager'); ?> <code>[club_shifts plan="<?php echo esc_html( $plan->token ); ?>"]</code></p></div>
<h2 class="nav-tab-wrapper" style="margin-bottom:10px"><?php foreach ( [ 'slots' => 'Dienste', 'signups' => 'Eintragungen' . ( $unassigned ? ' ⚠' . $unassigned : '' ), 'settings' => 'Einstellungen' ] as $k => $l ): ?><a class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>" href="<?php echo $url( [ 'plan' => $plan->id, 'tab' => $k ] ); ?>"><?php echo esc_html( $l ); ?></a><?php endforeach; ?></h2>

<?php if ( $tab === 'slots' ): ?>
<table class="widefat striped" style="max-width:1000px"><thead><tr><th><?php _e('Dienst','club-manager'); ?></th><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Von–bis','club-manager'); ?></th><th><?php _e('Helfer','club-manager'); ?></th><th><?php _e('Std. je Person','club-manager'); ?></th><th><?php _e('Besetzt','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $slots as $s ): $n = 0; foreach ( $su[ (int) $s->id ] ?? [] as $u ) if ( in_array( $u->status, [ 'signed', 'done' ], true ) ) $n++; ?>
<tr>
    <td><?php $post( 'slot_save', [ 'slot' => $s->id ], 'sf' . (int) $s->id ); ?></form><?php $f = 'form="sf' . (int) $s->id . '"'; ?>
        <input <?php echo $f; ?> type="text" name="title" value="<?php echo esc_attr( $s->title ); ?>" style="width:100%"><input <?php echo $f; ?> type="text" name="note" value="<?php echo esc_attr( (string) $s->note ); ?>" placeholder="<?php esc_attr_e('Hinweis (optional)','club-manager'); ?>" style="width:100%;margin-top:3px"></td>
    <td><input <?php echo $f; ?> type="date" name="slot_date" value="<?php echo esc_attr( $s->slot_date ); ?>"></td>
    <td><input <?php echo $f; ?> type="time" name="start_time" value="<?php echo esc_attr( substr( (string) $s->start_time, 0, 5 ) ); ?>"> – <input <?php echo $f; ?> type="time" name="end_time" value="<?php echo esc_attr( substr( (string) $s->end_time, 0, 5 ) ); ?>"></td>
    <td><input <?php echo $f; ?> type="number" name="needed" min="1" max="200" value="<?php echo (int) $s->needed; ?>" style="width:60px"></td>
    <td><input <?php echo $f; ?> type="text" name="hours" value="<?php echo esc_attr( (float) $s->hours > 0 ? $s->hours : '' ); ?>" placeholder="<?php echo esc_attr( TB_Shifts::slot_hours( $s ) ?: 'auto' ); ?>" style="width:70px"></td>
    <td><?php echo (int) $n . '/' . (int) $s->needed; ?></td>
    <td style="white-space:nowrap"><button <?php echo $f; ?> class="button button-small"><?php _e('Speichern','club-manager'); ?></button>
        <?php $post( 'slot_del', [ 'slot' => $s->id ] ); ?><button class="button-link" style="color:#b32d2e" onclick="return confirm('<?php echo esc_js( __( 'Dienst und alle Eintragungen löschen?', 'club-manager' ) ); ?>')">🗑</button></form></td></tr>
<?php endforeach; ?>
</tbody></table>
<h3><?php _e('Dienst hinzufügen', 'club-manager'); ?></h3>
<?php $post( 'slot_add' ); ?><div style="<?php echo $box; ?>">
    <p><input type="text" name="title" placeholder="<?php esc_attr_e('Dienst, z. B. Ausschank, Grill, Aufbau, Spülen','club-manager'); ?>" style="width:100%;max-width:420px" required></p>
    <p><input type="date" name="slot_date" required> <input type="time" name="start_time"> – <input type="time" name="end_time"> · <?php _e('Helfer','club-manager'); ?> <input type="number" name="needed" min="1" value="2" style="width:60px"> · <?php _e('Std. je Person','club-manager'); ?> <input type="text" name="hours" style="width:70px" placeholder="auto"></p>
    <p><input type="text" name="note" placeholder="<?php esc_attr_e('Hinweis (optional)','club-manager'); ?>" style="width:100%;max-width:420px"></p>
    <p><label><?php _e('Auch an den folgenden Tagen anlegen (z. B. 1,2 = die nächsten zwei Tage):','club-manager'); ?> <input type="text" name="copy_days" style="width:80px" placeholder="1,2"></label></p>
    <p class="description"><?php _e('„auto“ = Dauer von Beginn bis Ende (auf Viertelstunden gerundet). Ohne Uhrzeiten bitte die Stunden eintragen, sonst kann nichts gutgeschrieben werden.','club-manager'); ?></p>
    <p><button class="button button-primary"><?php _e('Dienst hinzufügen','club-manager'); ?></button></p></div></form>

<?php elseif ( $tab === 'signups' ): ?>
<?php if ( $unassigned ): ?><div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( '%d Eintragung(en) sind noch keinem Mitglied zugeordnet. Ohne Zuordnung können keine Arbeitsstunden gebucht werden – Gäste ohne Mitgliedschaft bleiben einfach „extern“.', $unassigned ) ); ?></p></div><?php endif; ?>
<?php foreach ( $slots as $s ): $list = $su[ (int) $s->id ] ?? []; ?>
<div style="<?php echo $box; ?>">
<p style="margin:0 0 6px"><strong><?php echo esc_html( $s->title ); ?></strong> – <?php echo esc_html( TB_Shifts::slot_label( $s ) ); ?> · <?php echo esc_html( count( array_filter( $list, fn( $u ) => $u->status !== 'noshow' ) ) . '/' . (int) $s->needed ); ?> · <?php echo esc_html( str_replace( '.', ',', (string) TB_Shifts::slot_hours( $s ) ) ); ?> Std.</p>
<?php if ( $list ): ?><table class="widefat striped"><tbody>
<?php foreach ( $list as $u ): ?><tr>
    <td style="width:22%"><strong><?php echo esc_html( $u->name ); ?></strong><br><span style="font-size:12px;color:#646970"><?php echo esc_html( $u->email ); ?><?php echo $u->phone ? ' · ' . esc_html( $u->phone ) : ''; ?></span><?php if ( $u->note ): ?><br><span style="font-size:12px">💬 <?php echo esc_html( $u->note ); ?></span><?php endif; ?></td>
    <td><?php if ( $u->status === 'signed' ): $post( 'su_assign', [ 'su' => $u->id ] ); echo $mem_select( 'member_id', $u->member_id ); ?>
            <button class="button button-small"><?php _e('Zuordnen','club-manager'); ?></button></form>
            <?php echo $u->member_id ? ( $u->match_kind === 'name' ? ' <span style="color:#b45309" title="Nur am Namen erkannt – bitte prüfen">⚠ am Namen erkannt</span>' : ' <span style="color:#1a7f37">✔ ' . ( $u->match_kind === 'manual' ? 'zugeordnet' : 'per E-Mail erkannt' ) . '</span>' ) : ' <span style="color:#b45309">⚠ nicht zugeordnet</span>'; ?>
        <?php else: echo $u->member_id ? esc_html( $members[ (int) $u->member_id ] ?? 'Mitglied #' . (int) $u->member_id ) : 'extern'; endif; ?></td>
    <td style="white-space:nowrap;text-align:right">
        <?php if ( $u->status === 'signed' ): ?>
            <?php $post( 'credit', [ 'su' => $u->id ] ); ?><button class="button button-small button-primary" <?php disabled( ! $u->member_id ); ?>><?php _e('✓ Std. buchen','club-manager'); ?></button></form>
            <?php $post( 'su_noshow', [ 'su' => $u->id ] ); ?><button class="button button-small"><?php _e('Nicht erschienen','club-manager'); ?></button></form>
            <?php $post( 'su_cancel', [ 'su' => $u->id ] ); ?><button class="button-link" style="color:#b32d2e" onclick="return confirm('<?php echo esc_js( __( 'Eintragung entfernen?', 'club-manager' ) ); ?>')">🗑</button></form>
        <?php elseif ( $u->status === 'done' ): ?><span style="color:#1a7f37">✔ <?php _e('gebucht','club-manager'); ?></span> <?php $post( 'su_reset', [ 'su' => $u->id ] ); ?><button class="button-link"><?php _e('zurücknehmen','club-manager'); ?></button></form>
        <?php else: ?><span style="color:#b32d2e"><?php _e('nicht erschienen','club-manager'); ?></span> <?php $post( 'su_reset', [ 'su' => $u->id ] ); ?><button class="button-link"><?php _e('zurücksetzen','club-manager'); ?></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?>
<?php $post( 'su_add', [ 'slot' => $s->id ] ); ?><p style="margin:8px 0 0"><?php _e('Person eintragen:','club-manager'); ?> <?php echo $mem_select( 'member_id' ); ?> <input type="text" name="name" placeholder="<?php esc_attr_e('oder Name (extern)','club-manager'); ?>"> <button class="button button-small"><?php _e('Hinzufügen','club-manager'); ?></button></p></form>
</div>
<?php endforeach; ?>
<?php $post( 'credit_all' ); ?><p><button class="button button-primary" onclick="return confirm('<?php echo esc_js( __( 'Alle zugeordneten, noch offenen Eintragungen als geleistete Arbeitsstunden buchen?', 'club-manager' ) ); ?>')">✓ <?php _e('Alle zugeordneten Eintragungen als geleistet buchen','club-manager'); ?></button>
<span class="description"><?php _e('Erst nach dem Fest nutzen; vorher „Nicht erschienen“ markieren.','club-manager'); ?></span></p></form>

<?php else: ?>
<?php $post( 'plan_save' ); ?><div style="<?php echo $box; ?>">
    <p><input type="text" name="title" value="<?php echo esc_attr( $plan->title ); ?>" style="width:100%;max-width:520px" required></p>
    <p><textarea name="description" rows="3" style="width:100%;max-width:520px"><?php echo esc_textarea( (string) $plan->description ); ?></textarea></p>
    <p><?php _e('Eintragung möglich bis (optional):','club-manager'); ?> <input type="date" name="signup_until" value="<?php echo esc_attr( $plan->signup_until ? substr( $plan->signup_until, 0, 10 ) : '' ); ?>"></p>
    <p><label><input type="checkbox" name="send_mail" value="1" <?php checked( $plan->send_mail ); ?>> <?php _e('Bestätigungs-Mail mit Abmelde-Link senden','club-manager'); ?></label> · <label><input type="checkbox" name="ask_phone" value="1" <?php checked( $plan->ask_phone ); ?>> <?php _e('Telefonnummer abfragen','club-manager'); ?></label>
       · <?php _e('Namen anzeigen:','club-manager'); ?> <select name="show_names"><?php foreach ( $sphere_names as $k => $l ) echo '<option value="' . esc_attr( $k ) . '"' . selected( $plan->show_names, $k, false ) . '>' . esc_html( $l ) . '</option>'; ?></select></p>
<?php $PL = $plan; ?>
    <p><label><input type="checkbox" name="allow_cancel" value="1" <?php checked( ! empty( $PL->allow_cancel ) ); ?>> <?php _e('Selbst abmelden per Link erlauben','club-manager'); ?></label>
       <?php _e('· nur bis','club-manager'); ?> <input type="number" name="cancel_days" min="0" max="365" value="<?php echo (int) ( $PL->cancel_days ?? 0 ); ?>" style="width:60px"> <?php _e('Tage vor dem Dienst (0 = jederzeit)','club-manager'); ?><br>
       <span class="description"><?php _e('Standard: aus. Dann ist die Eintragung verbindlich und die Bestätigungsmail enthält keinen Abmelde-Link; Absagen laufen über dich (🗑 in „Eintragungen“). Mit Frist können Helfer sich nur rechtzeitig austragen.','club-manager'); ?></span></p>
    <p><input type="text" name="cancel_info" maxlength="255" value="<?php echo esc_attr( (string) ( $PL->cancel_info ?? '' ) ); ?>" placeholder="<?php esc_attr_e('Hinweis zur Absage, z. B. „Bei Verhinderung bitte Ersatz suchen und Anna anrufen: 0151 …“','club-manager'); ?>" style="width:100%;max-width:620px"></p>
    <p><button class="button button-primary"><?php _e('Speichern','club-manager'); ?></button></p></div></form>
<?php $post( 'plan_del' ); ?><p><button class="button-link" style="color:#b32d2e" onclick="return confirm('<?php echo esc_js( __( 'Plan mit allen Diensten und Eintragungen endgültig löschen? Bereits gebuchte Arbeitsstunden bleiben erhalten.', 'club-manager' ) ); ?>')"><?php _e('Plan löschen','club-manager'); ?></button></p></form>
<p class="description"><?php _e('Datenschutz: Die Eintragungen (Name, E-Mail, ggf. Telefon) werden automatisch gelöscht, wenn der letzte Dienst des Plans länger als die Aufbewahrungsfrist zurückliegt (Standard 24 Monate). Gebuchte Arbeitsstunden bleiben als Teil der Mitgliedsdaten bestehen.','club-manager'); ?></p>
<?php endif; endif; ?>
</div>
