<?php if ( ! defined('ABSPATH') ) exit;
// Übergabeprotokoll beim Amtswechsel (Druck/PDF). Gibt keine Passwörter oder Kontonummern aus.
global $wpdb; $p = $wpdb->prefix;
$e = fn( $v ) => esc_html( (string) $v ); $m = fn( $v ) => esc_html( TB_Bank::money( $v ) );
$today = current_time( 'Y-m-d' ); $tomorrow = gmdate( 'Y-m-d', strtotime( $today . ' +1 day' ) ); $cy = (int) current_time( 'Y' );
$accs = TB_Bank::accounts();
$last = $wpdb->get_var( "SELECT MAX(created_at) FROM {$p}tb_bank_tx" );
$todo = TB_Bank::todo_count(); $norec = count( TB_Bank::expenses_without_receipt( $cy ) );
$closed = array_keys( TB_Bank::closed_years() ); rsort( $closed ); $last_closed = $closed ? (int) $closed[0] : 0;
$aud = TB_Bank::audit_for_year( $cy - 1 );
$obk = TB_Modules::enabled( 'booking' ) ? count( TB_Bank::open_bookings() ) : null;
$fee = TB_Modules::enabled( 'fees' ) ? $wpdb->get_row( "SELECT COUNT(*) n, COALESCE(SUM(amount),0) s FROM {$p}tb_fee_records WHERE status = 'open' AND amount > 0" ) : null;
$bud = class_exists( 'TB_Budget' ) && TB_Budget::active() ? TB_Budget::summary( $cy ) : null; $bopen = []; if ( $bud ) foreach ( $bud['items'] as $it ) if ( TB_Budget::eff_status( $it ) !== 'done' ) $bopen[] = $it;
$users = get_users( [ 'role__in' => [ 'administrator', 'tb_helper' ], 'orderby' => 'display_name' ] );
$mods = []; foreach ( TB_Modules::registry() as $k => $d ) if ( TB_Modules::enabled( $k ) && ( $d['group'] ?? '' ) !== 'core' ) $mods[] = $d['label'];
nocache_headers(); header( 'Content-Type: text/html; charset=utf-8' );
?><!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>Übergabeprotokoll</title>
<style>
body{font:13px/1.45 Arial,Helvetica,sans-serif;color:#111;margin:24px auto;max-width:900px;padding:0 16px}
h1{font-size:22px;margin:0 0 2px}h2{font-size:15px;margin:22px 0 6px;border-bottom:1px solid #999;padding-bottom:3px}
table{border-collapse:collapse;width:100%;margin:6px 0}th,td{border:1px solid #999;padding:4px 6px;text-align:left;vertical-align:top}th{background:#eee}.r{text-align:right;white-space:nowrap}
.line{display:inline-block;border-bottom:1px solid #000;min-width:240px}ul.chk{list-style:none;padding:0;margin:6px 0}ul.chk li{margin:5px 0}.notes div{border-bottom:1px solid #999;height:24px}
.sig{display:flex;gap:40px;margin-top:60px}.sig div{flex:1;border-top:1px solid #000;padding-top:4px;font-size:12px}
.no-print{background:#fffbe5;border:1px solid #e6d98a;padding:8px 12px;margin-bottom:16px}@media print{.no-print{display:none}body{margin:0}h2{break-after:avoid}tr{break-inside:avoid}}
</style></head><body>
<div class="no-print">Zum Speichern als PDF im Druckdialog „Als PDF speichern“ wählen. <button onclick="window.print()">Drucken</button></div>
<h1><?php echo $e( TB_Club::name() ); ?></h1>
<div style="font-size:17px"><strong>Übergabeprotokoll beim Amtswechsel</strong></div>
<p>Amt: <span class="line"></span> &nbsp; Datum der Übergabe: <span class="line" style="min-width:140px"></span><br>
Abgebende Person: <span class="line"></span> &nbsp; Übernehmende Person: <span class="line"></span></p>
<div>Stand der Zahlen im Club Manager: <?php echo $e( date_i18n( 'd.m.Y H:i' ) ); ?></div>

<h2>1. Kontostände heute</h2>
<table><tr><th>Konto</th><th class="r">Bestand laut Club Manager</th><th class="r">Gezählt / Kontoauszug</th></tr>
<?php $tot = 0; foreach ( $accs as $aid => $a ): $b = TB_Bank::balance_before( $aid, $tomorrow ); $tot += $b; ?><tr><td><?php echo $e( $a->name ); ?></td><td class="r"><?php echo $m( $b ); ?></td><td class="r">&nbsp;</td></tr><?php endforeach; ?>
<tr><th>Summe</th><th class="r"><?php echo $m( $tot ); ?></th><th></th></tr></table>
<div>Bei der Barkasse bitte einen Kassensturz machen und den gezählten Betrag eintragen; Abweichungen unten vermerken.</div>

<h2>2. Stand der Kassenführung</h2>
<table>
<tr><td>Letzter Kontoauszug-Import</td><td><?php echo $last ? $e( date_i18n( 'd.m.Y', strtotime( $last ) ) ) : 'noch nie importiert'; ?></td></tr>
<tr><td>Zahlungen, die noch zugeordnet werden müssen</td><td><?php echo (int) $todo; ?></td></tr>
<tr><td>Ausgaben <?php echo (int) $cy; ?> ohne Beleg</td><td><?php echo (int) $norec; ?></td></tr>
<?php if ( $obk !== null ): ?><tr><td>Unbezahlte Platzbuchungen</td><td><?php echo (int) $obk; ?></td></tr><?php endif; ?>
<?php if ( $fee ): ?><tr><td>Offene Beiträge (alle Jahre)</td><td><?php echo (int) $fee->n; ?> Stück, zusammen <?php echo $m( $fee->s ); ?></td></tr><?php endif; ?>
<tr><td>Zuletzt festgeschriebenes Jahr</td><td><?php echo $last_closed ? (int) $last_closed : 'keines'; ?></td></tr>
<tr><td>Kassenprüfung <?php echo (int) ( $cy - 1 ); ?></td><td><?php echo ! $aud ? 'nicht erfasst' : ( $aud->status === 'final' ? 'abgeschlossen' : 'Entwurf' ) . ( $aud->auditors ? ' (' . $e( $aud->auditors ) . ')' : '' ); ?></td></tr>
</table>
<?php if ( $bopen ): ?><div><strong>Offene Posten im Wirtschaftsplan <?php echo (int) $cy; ?>:</strong></div>
<table><tr><th>Posten</th><th>Status</th><th class="r">Plan</th><th class="r">Ist</th></tr><?php foreach ( $bopen as $it ): ?><tr><td><?php echo $e( ( $it->kind === 'income' ? 'Einnahme: ' : 'Ausgabe: ' ) . $it->title ); ?></td><td><?php echo $e( TB_Budget::STATUS[ TB_Budget::eff_status( $it ) ] ); ?></td><td class="r"><?php echo $m( $it->amount ); ?></td><td class="r"><?php echo $m( $it->actual ); ?></td></tr><?php endforeach; ?></table><?php endif; ?>

<h2>3. Wer hat Zugriff auf den Club Manager?</h2>
<table><tr><th>Name</th><th>E-Mail</th><th>Rolle / Rechte</th><th>2-Faktor</th><th>Bleibt?</th></tr>
<?php foreach ( $users as $u ): $isadm = in_array( 'administrator', (array) $u->roles, true ); $perms = $isadm ? [] : (array) get_user_meta( $u->ID, 'tb_helper_permissions', true ); $lab = []; foreach ( $perms as $c ) $lab[] = TB_Roles::HELPER_CAPS[ $c ] ?? $c; ?>
<tr><td><?php echo $e( $u->display_name ); ?></td><td><?php echo $e( $u->user_email ); ?></td><td><?php echo $isadm ? 'Administrator (alle Rechte)' : ( $lab ? $e( implode( '; ', $lab ) ) : 'Helfer ohne Zusatzrechte' ); ?></td><td><?php echo get_user_meta( $u->ID, 'tb_2fa_method', true ) ? 'ja' : 'nein'; ?></td><td>☐ ja &nbsp; ☐ nein</td></tr>
<?php endforeach; ?></table>
<div>Rechte der abgebenden Person nach der Übergabe entziehen und für die übernehmende Person den passenden Zugang einrichten (Verwaltung → Benutzer und Rechte).</div>

<?php if ( $mods ): ?><h2>4. Eingeschaltete Zusatzfunktionen</h2><div><?php echo $e( implode( ', ', $mods ) ); ?></div><?php endif; ?>

<h2>5. Checkliste der Übergabe</h2>
<ul class="chk">
<li>☐ Bankvollmacht und Online-Banking-Zugang auf die übernehmende Person umgestellt (Bank informiert, ggf. Vorstandswechsel mitgeteilt)</li>
<li>☐ Zugang zu PayPal und weiteren Zahlungsdiensten übergeben</li>
<li>☐ Barkasse gezählt und übergeben, Schlüssel / Kassenbehälter übergeben</li>
<li>☐ Belege des laufenden Jahres und Ordner der Vorjahre übergeben (Aufbewahrung 10 Jahre)</li>
<li>☐ Unterlagen zu SEPA-Lastschriften übergeben (Gläubiger-ID, Mandate)</li>
<li>☐ Freistellungsbescheid / Bescheid zur Gemeinnützigkeit und Vorlagen für Zuwendungsbestätigungen übergeben</li>
<li>☐ Zugangsdaten sicher übergeben (Passwortmanager, nicht per E-Mail), Zugangsdaten der abgebenden Person geändert</li>
<li>☐ E-Mail-Postfach / Weiterleitungen für Kassenfragen umgestellt</li>
<li>☐ Offene Zahlungen, Forderungen und laufende Anträge (z. B. Förderungen) besprochen</li>
<li>☐ Kassenprüfer über den Wechsel informiert</li>
<li>☐ Benutzerrechte im Club Manager angepasst (siehe Abschnitt 3)</li>
</ul>

<h2>6. Anmerkungen / Abweichungen</h2>
<div class="notes"><div></div><div></div><div></div><div></div></div>

<div class="sig"><div>Ort, Datum</div><div>Abgebende Person</div><div>Übernehmende Person</div></div>
</body></html>
