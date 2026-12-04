<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Bank::can_view() ) wp_die( __('Keine Berechtigung.', 'club-manager') );
global $wpdb; $p = $wpdb->prefix;
$rw    = TB_Bank::can();
$view  = sanitize_key( $_GET['view'] ?? '' );
if ( ! in_array( $view, $rw ? [ '', 'close', 'dunning' ] : [ '' ], true ) ) $view = '';
$cy    = (int) current_time( 'Y' );
$year  = isset( $_GET['year'] ) ? absint( $_GET['year'] ) : ( $view === 'close' ? $cy - 1 : $cy );
$url   = fn( $args = [] ) => esc_url( add_query_arg( array_merge( [ 'page' => 'tennis-treasurer' ], $args ), admin_url( 'admin.php' ) ) );
$ic    = [ 'ok' => '<span style="color:#1a7f37;font-weight:700">✔</span>', 'warn' => '<span style="color:#b45309;font-weight:700">⚠</span>', 'block' => '<span style="color:#b32d2e;font-weight:700">✖</span>', 'todo' => '<span style="color:#888">○</span>' ];
$box   = 'background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:12px 16px;margin:8px 0;max-width:900px';
?>
<div class="wrap tb-admin">
<h1>🧭 <?php _e('Kassierer-Start', 'club-manager'); ?></h1>
<?php if ( ! empty( $_GET['ok'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.', 'club-manager'); ?></p></div><?php endif; ?>
<?php if ( isset( $_GET['sent'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( '%d Erinnerung(en) gesendet.', (int) $_GET['sent'] ) ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['closed'] ) ): ?><div class="notice notice-success is-dismissible"><p>🔒 <?php echo esc_html( sprintf( 'Jahr %d ist festgeschrieben.', $year ) ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>

<?php if ( ! $rw ): // ── Kassenprüfer ?>
<div style="<?php echo $box; ?>">
    <p><strong><?php _e('Du bist als Kassenprüfer/in angemeldet.', 'club-manager'); ?></strong> <?php _e('Du kannst das Kassenbuch und die Belege ansehen und das Prüfformular ausfüllen. Buchungen ändern kannst du nicht – das ist Absicht, so bleibt die Prüfung unabhängig.', 'club-manager'); ?></p>
    <p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-cash-audit' ) ); ?>">🧾 <?php _e('Zum Prüfformular', 'club-manager'); ?></a>
       <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=book' ) ); ?>">📒 <?php _e('Kassenbuch ansehen', 'club-manager'); ?></a></p>
</div>
<?php elseif ( $view === 'dunning' ): // ── Zahlungserinnerung
    $c = TB_Dunning::cfg(); $cands = $c['on'] ? TB_Dunning::candidates() : []; ?>
<p><a href="<?php echo $url(); ?>">← <?php _e('Zurück zum Jahresablauf', 'club-manager'); ?></a></p>
<h2>✉️ <?php _e('Zahlungserinnerung', 'club-manager'); ?></h2>
<p class="description" style="max-width:820px"><?php _e('Schickt Mitgliedern (bei Familien dem Zahler) eine freundliche E-Mail, wenn Beiträge oder Ersatzzahlungen für Arbeitsstunden überfällig sind. Standard: ausgeschaltet. Nichts wird ohne dein Zutun gesendet, solange „automatisch“ aus ist.', 'club-manager'); ?></p>
<form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" style="<?php echo $box; ?>"><?php wp_nonce_field( 'tb_dunning' ); ?><input type="hidden" name="action" value="tb_dunning"><input type="hidden" name="op" value="save">
    <p><label><input type="checkbox" name="on" value="1" <?php checked( $c['on'] ); ?>> <strong><?php _e('Zahlungserinnerung einschalten', 'club-manager'); ?></strong></label><br>
       <label><input type="checkbox" name="auto" value="1" <?php checked( $c['auto'] ); ?>> <?php _e('… und täglich automatisch versenden (sonst nur auf Knopfdruck)', 'club-manager'); ?></label></p>
    <p><label><?php _e('Erinnern erst', 'club-manager'); ?> <input type="number" name="grace" min="0" max="365" value="<?php echo (int) $c['grace']; ?>" style="width:70px"> <?php _e('Tage nach Fälligkeit', 'club-manager'); ?></label> ·
       <label><?php _e('Mindestabstand', 'club-manager'); ?> <input type="number" name="interval" min="7" max="365" value="<?php echo (int) $c['interval']; ?>" style="width:70px"> <?php _e('Tage', 'club-manager'); ?></label> ·
       <label><?php _e('höchstens', 'club-manager'); ?> <input type="number" name="max" min="1" max="10" value="<?php echo (int) $c['max']; ?>" style="width:60px"> <?php _e('Erinnerungen je Zahler', 'club-manager'); ?></label></p>
    <p><label><?php _e('Betreff', 'club-manager'); ?><br><input type="text" name="subject" value="<?php echo esc_attr( $c['subject'] ); ?>" style="width:100%;max-width:640px"></label></p>
    <p><label><?php _e('Text', 'club-manager'); ?><br><textarea name="body" rows="11" style="width:100%;max-width:640px"><?php echo esc_textarea( $c['body'] ); ?></textarea></label><br>
       <span class="description"><?php _e('Platzhalter: {name} {posten} {summe} {verein}. Ergänze gern deine Bankverbindung im Text.', 'club-manager'); ?></span></p>
    <p><button class="button button-primary"><?php _e('Speichern', 'club-manager'); ?></button></p>
</form>
<?php if ( $c['on'] ): ?>
<h3><?php _e('Überfällige Posten', 'club-manager'); ?></h3>
<?php if ( ! $cands ): ?><p><?php _e('Keine überfälligen Posten. 🎉', 'club-manager'); ?></p>
<?php else: $elig = count( array_filter( $cands, fn( $o ) => $o['ok'] ) ); ?>
<table class="widefat striped" style="max-width:900px"><thead><tr><th><?php _e('Zahler','club-manager'); ?></th><th><?php _e('Offen','club-manager'); ?></th><th><?php _e('Summe','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $cands as $pid => $o ): ?><tr><td><strong><?php echo esc_html( $o['name'] ); ?></strong><br><span style="color:#666;font-size:12px"><?php echo esc_html( $o['email'] ); ?></span></td>
    <td style="font-size:12px"><?php foreach ( $o['items'] as $i ) echo esc_html( $i['text'] ) . '<br>'; ?></td><td><?php echo esc_html( TB_Bank::money( $o['sum'] ) ); ?></td>
    <td><?php echo $o['ok'] ? ( $o['n'] ? esc_html( sprintf( 'bereit (%d. Erinnerung)', $o['n'] + 1 ) ) : 'bereit' ) : '<span style="color:#b45309">' . esc_html( $o['why'] ) . '</span>'; ?></td>
    <td style="white-space:nowrap">
        <?php if ( $o['ok'] ): ?><form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" style="display:inline"><?php wp_nonce_field( 'tb_dunning' ); ?><input type="hidden" name="action" value="tb_dunning"><input type="hidden" name="op" value="send"><input type="hidden" name="payer" value="<?php echo (int) $pid; ?>"><button class="button button-small"><?php _e('Jetzt erinnern','club-manager'); ?></button></form><?php endif; ?>
        <?php if ( $o['n'] ): ?><form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" style="display:inline"><?php wp_nonce_field( 'tb_dunning' ); ?><input type="hidden" name="action" value="tb_dunning"><input type="hidden" name="op" value="reset"><input type="hidden" name="payer" value="<?php echo (int) $pid; ?>"><button class="button-link" title="Zähler zurücksetzen">↺</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php if ( $elig ): ?><form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" style="margin-top:10px"><?php wp_nonce_field( 'tb_dunning' ); ?><input type="hidden" name="action" value="tb_dunning"><input type="hidden" name="op" value="send_all"><button class="button button-primary" onclick="return confirm('<?php echo esc_js( sprintf( '%d Erinnerung(en) jetzt senden?', $elig ) ); ?>')">✉️ <?php echo esc_html( sprintf( 'An alle bereiten senden (%d)', $elig ) ); ?></button></form><?php endif; ?>
<?php endif; endif; ?>

<?php elseif ( $view === 'close' ): // ── Jahresabschluss-Assistent
    $closed = TB_Bank::is_locked( $year ); $steps = TB_Bank::close_steps( $year ); $blocked = false; $warns = 0;
    foreach ( $steps as $s ) { if ( $s['level'] === 'block' ) $blocked = true; if ( $s['level'] === 'warn' ) $warns++; } ?>
<p><a href="<?php echo $url(); ?>">← <?php _e('Zurück zum Jahresablauf', 'club-manager'); ?></a></p>
<h2>🔒 <?php echo esc_html( sprintf( 'Jahresabschluss %d', $year ) ); ?></h2>
<form method="get" style="margin:6px 0"><input type="hidden" name="page" value="tennis-treasurer"><input type="hidden" name="view" value="close">
    <select name="year" onchange="this.form.submit()"><?php foreach ( range( $cy, $cy - 7 ) as $y ) echo '<option value="' . $y . '"' . selected( $year, $y, false ) . '>' . $y . '</option>'; ?></select></form>
<?php if ( $closed ): ?>
    <div class="notice notice-info inline"><p>🔒 <?php echo esc_html( sprintf( 'Das Jahr %d ist bereits festgeschrieben.', $year ) ); ?></p></div>
<?php elseif ( $year >= $cy ): ?>
    <div class="notice notice-warning inline"><p><?php _e('Nur zurückliegende Jahre können abgeschlossen werden.', 'club-manager'); ?></p></div>
<?php else: ?>
<p class="description" style="max-width:820px"><?php _e('Der Assistent prüft Schritt für Schritt, ob das Jahr abgeschlossen werden kann. ✖ muss erledigt sein, bei ⚠ kannst du bewusst bestätigen, dass du es weißt. Nach dem Festschreiben sind Zuordnen, Löschen und Import für dieses Jahr gesperrt; Korrekturen laufen als neue Buchung im laufenden Jahr.', 'club-manager'); ?></p>
<form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>"><?php wp_nonce_field( 'tb_bank' ); ?><input type="hidden" name="action" value="tb_bank"><input type="hidden" name="op" value="year_close_wiz"><input type="hidden" name="year" value="<?php echo (int) $year; ?>">
<?php $n = 0; foreach ( $steps as $k => $s ): $n++; ?>
<div style="<?php echo $box; ?>">
    <p style="margin:0"><?php echo $ic[ $s['level'] ]; ?> <strong><?php echo esc_html( $n . '. ' . $s['title'] ); ?></strong> – <?php echo esc_html( $s['detail'] ); ?></p>
    <p class="description" style="margin:4px 0 6px"><?php echo esc_html( $s['help'] ); ?></p>
    <p style="margin:0"><a class="button button-small" href="<?php echo esc_url( $s['link'] ); ?>" <?php echo $k === 'export' ? '' : 'target="_blank" rel="noopener"'; ?>><?php echo esc_html( $s['link_label'] ); ?></a>
    <?php if ( $s['level'] === 'warn' ): ?> <label style="margin-left:12px"><input type="checkbox" name="ack[<?php echo esc_attr( $k ); ?>]" value="1"> <?php echo $k === 'export' ? esc_html__( 'Habe ich gesichert', 'club-manager' ) : esc_html__( 'Ich weiß es und möchte trotzdem fortfahren', 'club-manager' ); ?></label><?php endif; ?></p>
</div>
<?php endforeach; ?>
<div style="<?php echo $box; ?>;background:#f6f7f7">
    <p style="margin:0 0 8px"><strong><?php echo esc_html( sprintf( '%d. Jahr %d festschreiben', $n + 1, $year ) ); ?></strong></p>
    <?php if ( $blocked ): ?><p style="color:#b32d2e;margin:0"><?php _e('Noch nicht möglich: Bitte zuerst die mit ✖ markierten Schritte erledigen.', 'club-manager'); ?></p>
    <?php else: ?><button class="button button-primary" onclick="return confirm('<?php echo esc_js( sprintf( 'Jahr %d jetzt festschreiben?', $year ) ); ?>')">🔒 <?php echo esc_html( sprintf( 'Jahr %d festschreiben', $year ) ); ?></button><?php endif; ?>
    <p class="description" style="margin:6px 0 0"><?php _e('Nur ein Administrator kann ein festgeschriebenes Jahr wieder öffnen (mit Begründung, wird protokolliert).', 'club-manager'); ?></p>
</div>
</form>
<?php endif; ?>

<?php else: // ── Jahresablauf
    $sum = TB_Bank::year_summary( $year ); $py = $year - 1;
    // Abschlussjahr: das Vorjahr – ist es schon festgeschrieben, rückt der Ablauf auf das gewählte Jahr weiter (kann erst nach Jahresende festgeschrieben werden)
    if ( TB_Bank::is_locked( $py ) ) $py = $year;
    $last = $wpdb->get_var( "SELECT MAX(created_at) FROM {$p}tb_bank_tx" );
    $todo = TB_Bank::todo_count(); $norec = count( TB_Bank::expenses_without_receipt( $year ) );
    $obk  = TB_Modules::enabled( 'booking' ) ? count( TB_Bank::open_bookings() ) : null;
    $open_fee = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}tb_fee_records WHERE status = 'open' AND amount > 0" ) + (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}tb_work_hours_dues WHERE status = 'open' AND amount > 0" );
    $pa   = TB_Bank::audit_for_year( $py ); $pclosed = TB_Bank::is_locked( $py ); $pfuture = $py >= $cy;
    $dun  = TB_Dunning::cfg();
    $has_prev = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}tb_bank_tx WHERE tx_date BETWEEN %s AND %s", $py . '-01-01', $py . '-12-31' ) ) > 0;
    $items = [
        [ count( TB_Bank::accounts() ) ? 'ok' : 'warn', 'Konten einrichten', 'Lege dein Bankkonto, PayPal und die Barkasse an und trage den Kontostand zum Jahresbeginn ein – daran hängt jede spätere Abrechnung.', count( TB_Bank::accounts() ) . ' Konto/Konten', admin_url( 'admin.php?page=tennis-bank&tab=settings' ), 'Konten öffnen' ],
        [ ( $last && time() - strtotime( $last ) < 40 * DAY_IN_SECONDS ) ? 'ok' : 'warn', 'Kontoauszug importieren', 'Lade etwa einmal im Monat den Kontoauszug (CSV oder CAMT) deiner Bank hoch; doppelte Zeilen erkennt der Club Manager selbst.', $last ? 'letzter Import ' . date_i18n( 'd.m.Y', strtotime( $last ) ) : 'noch nie importiert', admin_url( 'admin.php?page=tennis-bank&tab=import' ), 'Auszug importieren' ],
        [ $todo ? 'warn' : 'ok', 'Zahlungen zuordnen', 'Sage dem System, wofür jede Zahlung war (Beitrag, Spende, Getränke …). Viele Zuordnungen schlägt es dir selbst vor.', $todo ? $todo . ' warten auf Zuordnung' : 'alles zugeordnet', admin_url( 'admin.php?page=tennis-bank&tab=todo' ), 'Zuordnen' ],
    ];
    if ( $obk !== null ) $items[] = [ $obk ? 'warn' : 'ok', 'Unbezahlte Platzbuchungen', 'Buchungen, die gemacht, aber noch nicht bezahlt wurden (z. B. Clubhaus). Der Kontoauszug-Abgleich hakt sie meist selbst ab.', $obk ? $obk . ' offen' : 'keine offen', admin_url( 'admin.php?page=tennis-open-bookings' ), 'Offene Buchungen' ];
    $items[] = [ $open_fee ? 'warn' : 'ok', 'Offene Beiträge und Arbeitsstunden', 'Wer noch nicht gezahlt hat. Auf Wunsch kann der Club Manager höflich erinnern.' . ( $dun['on'] ? '' : ' (Erinnerung ist ausgeschaltet.)' ), $open_fee ? $open_fee . ' offen' : 'nichts offen', admin_url( 'admin.php?page=tennis-fees' ), 'Beiträge öffnen' ];
    $items[] = [ $norec ? 'warn' : 'ok', 'Belege für Ausgaben', 'Zu jeder Ausgabe gehört ein Beleg (Foto oder PDF) – die Kassenprüfer fragen danach.', $norec ? $norec . ' Ausgabe(n) ohne Beleg in ' . $year : 'alle Ausgaben haben einen Beleg', admin_url( 'admin.php?page=tennis-bank&tab=book&year=' . $year . '&norec=1' ), 'Ohne Beleg zeigen' ];
    if ( $has_prev || $pa ) {
        $items[] = [ ( $pa && $pa->status === 'final' ) ? 'ok' : 'warn', 'Kassenprüfung ' . $py, 'Einmal im Jahr prüfen zwei Kassenprüfer stichprobenartig die Kasse und berichten der Mitgliederversammlung.', ! $pa ? 'noch nicht begonnen' : ( $pa->status === 'final' ? 'abgeschlossen' : 'Entwurf' ), admin_url( 'admin.php?page=tennis-cash-audit' . ( $pa ? '&id=' . (int) $pa->id : '' ) ), 'Prüfformular' ];
        $items[] = [ $pclosed ? 'ok' : ( $pfuture ? 'todo' : 'warn' ), 'Jahresabschluss ' . $py, 'Wenn alles stimmt, wird das Jahr festgeschrieben, damit nachträglich nichts mehr verändert werden kann.', $pclosed ? 'festgeschrieben' : ( $pfuture ? 'möglich ab 1. Januar ' . ( $py + 1 ) : 'noch offen' ), $url( [ 'view' => 'close', 'year' => $py ] ), $pfuture ? 'Vorab prüfen' : 'Assistent starten' ];
    }
?>
<p class="description" style="max-width:820px"><?php _e('Dein Kassenjahr in der richtigen Reihenfolge. Hake einen Punkt nach dem anderen ab – ⚠ bedeutet: hier ist noch etwas zu tun. Neu im Amt? Der Club Manager führt dich durch.', 'club-manager'); ?></p>
<form method="get" style="margin:6px 0"><input type="hidden" name="page" value="tennis-treasurer">
    <select name="year" onchange="this.form.submit()"><?php foreach ( range( $cy, $cy - 6 ) as $y ) echo '<option value="' . $y . '"' . selected( $year, $y, false ) . '>' . esc_html( 'Kassenjahr ' . $y ) . '</option>'; ?></select></form>
<?php foreach ( $items as $i => [ $lv, $title, $help, $detail, $href, $lab ] ): ?>
<div style="<?php echo $box; ?>;display:flex;gap:12px;align-items:flex-start;justify-content:space-between">
    <div><p style="margin:0"><?php echo $ic[ $lv ]; ?> <strong><?php echo esc_html( ( $i + 1 ) . '. ' . $title ); ?></strong> – <span style="color:#444"><?php echo esc_html( $detail ); ?></span></p>
         <p class="description" style="margin:3px 0 0"><?php echo esc_html( $help ); ?></p></div>
    <a class="button" style="white-space:nowrap" href="<?php echo esc_url( $href ); ?>"><?php echo esc_html( $lab ); ?></a>
</div>
<?php endforeach; ?>
<p style="margin-top:14px"><a class="button" href="<?php echo $url( [ 'view' => 'dunning' ] ); ?>">✉️ <?php _e('Zahlungserinnerung', 'club-manager'); ?></a>
   <a class="button" target="_blank" href="<?php echo esc_url( TB_Bank::report_url( $year ) ); ?>">🖨 <?php echo esc_html( sprintf( 'Kassenbericht %d (Mitgliederversammlung)', $year ) ); ?></a>
   <?php if ( $rw ): ?><a class="button" target="_blank" href="<?php echo esc_url( TB_Bank::handover_url() ); ?>">🤝 <?php _e('Übergabeprotokoll (Amtswechsel)','club-manager'); ?></a>
   <?php endif; ?><?php if ( ! $pclosed ): ?><a class="button" href="<?php echo $url( [ 'view' => 'close', 'year' => $py ] ); ?>">🔒 <?php echo esc_html( sprintf( $pfuture ? 'Jahresabschluss %d vorab prüfen' : 'Jahresabschluss %d', $py ) ); ?></a><?php endif; ?></p>

<details style="<?php echo $box; ?>"><summary style="cursor:pointer;font-weight:600">📖 <?php _e('Kleines Glossar – Begriffe einfach erklärt', 'club-manager'); ?></summary>
<dl style="margin:10px 0 0">
    <dt><strong>Zuordnen</strong></dt><dd>Festlegen, wofür eine Zahlung war – z. B. „Mitgliedsbeitrag von Familie Müller“ oder „Getränkeeinkauf“.</dd>
    <dt><strong>Beleg</strong></dt><dd>Der Nachweis zu einer Buchung: Rechnung, Quittung, Kassenzettel. Ein Foto vom Handy genügt.</dd>
    <dt><strong>Umbuchung</strong></dt><dd>Geld wandert nur zwischen eigenen Konten (z. B. PayPal → Bank). Das ist weder Einnahme noch Ausgabe.</dd>
    <dt><strong>Soll- und Ist-Bestand</strong></dt><dd>Soll = was das Kassenbuch ausrechnet. Ist = was wirklich auf dem Konto bzw. in der Kasse ist. Beide sollten gleich sein.</dd>
    <dt><strong>Festschreiben</strong></dt><dd>Ein abgeschlossenes Jahr wird gesperrt, damit nichts mehr unbemerkt geändert wird. Korrekturen sind nur als neue Buchung im laufenden Jahr möglich.</dd>
    <dt><strong>Stichprobe</strong></dt><dd>Die Kassenprüfer prüfen nicht alles, sondern einzelne, zufällig gezogene Buchungen samt Beleg. Tipp: lieber 15–20 Buchungen gründlich als 100 flüchtig.</dd>
    <dt><strong>Ideeller Bereich</strong></dt><dd>Beiträge, Spenden, Zuschüsse – der „eigentliche“ Vereinszweck.</dd>
    <dt><strong>Zweckbetrieb</strong></dt><dd>Einnahmen, die direkt dem Vereinszweck dienen, z. B. Platzgebühren oder Sportveranstaltungen.</dd>
    <dt><strong>Wirtschaftlicher Geschäftsbetrieb</strong></dt><dd>Z. B. Getränkeverkauf, Feste. Hier können Steuern anfallen – Grenzen bitte aktuell beim Finanzamt oder Steuerberater erfragen.</dd>
    <dt><strong>Vermögensverwaltung</strong></dt><dd>Z. B. Zinsen oder Vermietung von Vereinseigentum.</dd>
</dl></details>
<?php endif; ?>
</div>
