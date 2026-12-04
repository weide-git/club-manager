<?php if ( ! defined('ABSPATH') ) exit;
// Kassenbericht für die Mitgliederversammlung (Druck/PDF). Erwartet $year.
global $wpdb; $p = $wpdb->prefix;
$year = (int) $year; $sum = TB_Bank::year_summary( $year ); $prev = TB_Bank::year_summary( $year - 1 );
$e    = fn( $v ) => esc_html( (string) $v ); $m = fn( $v ) => esc_html( TB_Bank::money( $v ) );
$audit = TB_Bank::audit_for_year( $year ); $locked = TB_Bank::is_locked( $year );
$bud  = class_exists( 'TB_Budget' ) && TB_Budget::active(); $B = $bud ? TB_Budget::summary( $year ) : null; $N = $bud ? TB_Budget::summary( $year + 1 ) : null;
$fees_open = TB_Modules::enabled( 'fees' ) ? $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) n, COALESCE(SUM(amount),0) s FROM {$p}tb_fee_records WHERE year = %d AND status = 'open' AND amount > 0", $year ) ) : null;
nocache_headers(); header( 'Content-Type: text/html; charset=utf-8' );
?><!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title><?php echo $e( 'Kassenbericht ' . $year ); ?></title>
<style>
body{font:13px/1.45 Arial,Helvetica,sans-serif;color:#111;margin:24px auto;max-width:900px;padding:0 16px}
h1{font-size:22px;margin:0 0 2px}h2{font-size:15px;margin:22px 0 6px;border-bottom:1px solid #999;padding-bottom:3px}
table{border-collapse:collapse;width:100%;margin:6px 0}th,td{border:1px solid #999;padding:4px 6px;text-align:left;vertical-align:top}th{background:#eee}.r{text-align:right;white-space:nowrap}.sub td{color:#444;padding-left:16px}
.sig{display:flex;gap:40px;margin-top:60px}.sig div{flex:1;border-top:1px solid #000;padding-top:4px;font-size:12px}
.no-print{background:#fffbe5;border:1px solid #e6d98a;padding:8px 12px;margin-bottom:16px}@media print{.no-print{display:none}body{margin:0}h2{break-after:avoid}tr{break-inside:avoid}}
</style></head><body>
<div class="no-print">Zum Speichern als PDF im Druckdialog „Als PDF speichern“ wählen. <button onclick="window.print()">Drucken</button><?php if ( ! $locked ) echo ' · <strong>Hinweis:</strong> Das Jahr ist noch nicht festgeschrieben, Zahlen können sich noch ändern.'; ?></div>
<h1><?php echo $e( TB_Club::name() ); ?></h1>
<div style="font-size:17px"><strong><?php echo $e( 'Kassenbericht für das Geschäftsjahr ' . $year ); ?></strong></div>
<div>Stand: <?php echo $e( date_i18n( 'd.m.Y' ) ); ?><?php echo $locked ? ' · Jahr festgeschrieben' : ''; ?></div>

<h2>1. Kontenübersicht</h2>
<table><tr><th>Konto</th><th class="r">Anfangsbestand 01.01.</th><th class="r">Einnahmen</th><th class="r">Ausgaben</th><th class="r">Endbestand 31.12.</th></tr>
<?php $to = [ 'o' => 0, 'i' => 0, 'u' => 0, 'e' => 0 ]; foreach ( $sum['accounts'] as $k => $ac ): if ( ! $ac['n'] && ! $ac['open'] && ! isset( TB_Bank::accounts()[ $k ] ) ) continue; $to['o'] += $ac['open']; $to['i'] += $ac['in']; $to['u'] += abs( $ac['out'] ); $to['e'] += $ac['end']; ?>
<tr><td><?php echo $e( TB_Bank::account_name( $k ) ); ?></td><td class="r"><?php echo $m( $ac['open'] ); ?></td><td class="r"><?php echo $m( $ac['in'] ); ?></td><td class="r"><?php echo $m( abs( $ac['out'] ) ); ?></td><td class="r"><?php echo $m( $ac['end'] ); ?></td></tr>
<?php endforeach; ?><tr><th>Summe</th><th class="r"><?php echo $m( $to['o'] ); ?></th><th class="r"><?php echo $m( $to['i'] ); ?></th><th class="r"><?php echo $m( $to['u'] ); ?></th><th class="r"><?php echo $m( $to['e'] ); ?></th></tr></table>
<div>Kontenbewegungen enthalten auch Umbuchungen zwischen eigenen Konten. Ergebnis des Jahres ohne Umbuchungen: <strong><?php echo $m( $sum['total_in'] - $sum['total_out'] ); ?></strong><?php if ( $sum['unassigned'] ) echo ' · <strong>' . (int) $sum['unassigned'] . ' Bewegung(en) noch nicht zugeordnet</strong>'; ?></div>

<h2>2. Einnahmen und Ausgaben nach Art</h2>
<?php foreach ( [ 'in' => 'Einnahmen', 'out' => 'Ausgaben' ] as $k => $lab ): $cur = $sum['groups'][ $k ]; $old = $prev['groups'][ $k ]; $keys = array_unique( array_merge( array_keys( $cur ), array_keys( $old ) ) ); ?>
<table><tr><th><?php echo $e( $lab ); ?></th><th class="r"><?php echo (int) $year; ?></th><th class="r"><?php echo (int) ( $year - 1 ); ?></th><th class="r">Veränderung</th></tr>
<?php foreach ( $keys as $g ): $a = (float) ( $cur[ $g ] ?? 0 ); $b = (float) ( $old[ $g ] ?? 0 ); ?><tr><td><?php echo $e( $g ); ?></td><td class="r"><?php echo $m( $a ); ?></td><td class="r"><?php echo $m( $b ); ?></td><td class="r"><?php echo $m( $a - $b ); ?></td></tr><?php endforeach; ?>
<tr><th>Summe <?php echo $e( $lab ); ?></th><th class="r"><?php echo $m( $k === 'in' ? $sum['total_in'] : $sum['total_out'] ); ?></th><th class="r"><?php echo $m( $k === 'in' ? $prev['total_in'] : $prev['total_out'] ); ?></th><th class="r"><?php echo $m( ( $k === 'in' ? $sum['total_in'] - $prev['total_in'] : $sum['total_out'] - $prev['total_out'] ) ); ?></th></tr></table>
<?php endforeach; ?>
<?php if ( ! empty( $sum['spheres'] ) && count( $sum['spheres'] ) > 1 ) echo TB_Bank::spheres_html( $sum ); ?>

<?php if ( $B ): $items = $B['items']; ?>
<h2>3. Wirtschaftsplan <?php echo (int) $year; ?>: Plan und Ist</h2>
<table><tr><th>Posten</th><th>Status</th><th class="r">Plan</th><th class="r">Ist</th><th class="r">Abweichung</th></tr>
<?php foreach ( [ 'income' => 'Einnahmen', 'expense' => 'Ausgaben' ] as $k => $lab ): $x = $B[ $k ]; ?>
<tr><th><?php echo $e( $lab ); ?></th><th></th><th class="r"><?php echo $m( $x['plan'] ); ?></th><th class="r"><?php echo $m( $x['actual'] ); ?></th><th class="r"><?php echo $m( $x['actual'] - $x['plan'] ); ?></th></tr>
<?php if ( $k === 'income' && $B['fee'] ): ?><tr class="sub"><td>Mitgliedsbeiträge</td><td>automatisch</td><td class="r"><?php echo $m( $B['fee']['plan'] ); ?></td><td class="r"><?php echo $m( $B['fee']['actual'] ); ?></td><td class="r"><?php echo $m( $B['fee']['actual'] - $B['fee']['plan'] ); ?></td></tr><?php endif;
foreach ( $items as $it ) if ( $it->kind === $k ): ?><tr class="sub"><td><?php echo $e( $it->title ); ?></td><td><?php echo $e( TB_Budget::STATUS[ TB_Budget::eff_status( $it ) ] ); ?></td><td class="r"><?php echo $m( $it->amount ); ?></td><td class="r"><?php echo $m( $it->actual ); ?></td><td class="r"><?php echo $m( (float) $it->actual - (float) $it->amount ); ?></td></tr><?php endif; endforeach; ?></table>
<?php if ( $B['income']['open_app'] > 0 || $B['expense']['open_app'] > 0 ) echo '<div>Beantragte, noch nicht zugesagte Posten sind im Plan nicht enthalten.</div>'; endif; ?>

<?php if ( $fees_open && (int) $fees_open->n ): ?><h2><?php echo $B ? '4' : '3'; ?>. Offene Forderungen</h2>
<div>Mitgliedsbeiträge <?php echo (int) $year; ?>: <strong><?php echo (int) $fees_open->n; ?> offen</strong>, zusammen <strong><?php echo $m( $fees_open->s ); ?></strong>.</div><?php endif; ?>

<?php $n = 3 + ( $B ? 1 : 0 ) + ( $fees_open && (int) $fees_open->n ? 1 : 0 ); ?>
<h2><?php echo (int) $n; ?>. Kassenprüfung</h2>
<?php if ( $audit ): ?><div>Prüfung am <?php echo $audit->audit_date ? $e( date_i18n( 'd.m.Y', strtotime( $audit->audit_date ) ) ) : '________'; ?> durch <?php echo $audit->auditors ? $e( $audit->auditors ) : '________________'; ?> – Status: <?php echo $audit->status === 'final' ? 'abgeschlossen' : 'Entwurf'; ?>.</div>
<?php else: ?><div>Eine Kassenprüfung für <?php echo (int) $year; ?> ist im Club Manager noch nicht erfasst.</div><?php endif; ?>

<?php if ( $N && ( $N['items'] || $N['fee'] ) ): $n++; ?>
<h2><?php echo (int) $n; ?>. Haushaltsvoranschlag <?php echo (int) ( $year + 1 ); ?> (Wirtschaftsplan)</h2>
<table><tr><th>Posten</th><th>Status</th><th class="r">Plan</th></tr>
<?php foreach ( [ 'income' => 'Einnahmen', 'expense' => 'Ausgaben' ] as $k => $lab ): $x = $N[ $k ]; ?>
<tr><th><?php echo $e( $lab ); ?></th><th></th><th class="r"><?php echo $m( $x['plan'] ); ?></th></tr>
<?php if ( $k === 'income' && $N['fee'] ): ?><tr class="sub"><td>Mitgliedsbeiträge (aktive Mitglieder × aktuelle Tarife)</td><td>automatisch</td><td class="r"><?php echo $m( $N['fee']['plan'] ); ?></td></tr><?php endif;
foreach ( $N['items'] as $it ) if ( $it->kind === $k ): ?><tr class="sub"><td><?php echo $e( $it->title ); ?></td><td><?php echo $e( TB_Budget::STATUS[ TB_Budget::eff_status( $it ) ] ); ?></td><td class="r"><?php echo $m( $it->amount ); ?></td></tr><?php endif; endforeach; ?>
<tr><th>Geplantes Ergebnis</th><th></th><th class="r"><?php echo $m( $N['income']['plan'] - $N['expense']['plan'] ); ?></th></tr></table><?php endif; ?>

<div class="sig"><div>Ort, Datum</div><div>Kassierer/in</div><div>Kassenprüfer/in</div><div>Kassenprüfer/in</div></div>
</body></html>
