<?php if ( ! defined('ABSPATH') ) exit;
$d   = TB_Bank::audit_data( $a ); $sum = TB_Bank::year_summary( (int) $a->year );
$by  = []; foreach ( $sum['rows'] as $r ) $by[ (int) $r->id ] = $r;
$cnt = TB_Bank::receipt_counts( array_keys( $by ) );
$e   = fn( $v ) => esc_html( (string) $v );
$ok  = [ 'ok' => '☑ erfüllt', 'no' => '☒ nicht erfüllt', '' => '☐ offen' ];
$sok = [ 'ok' => '☑ in Ordnung', 'no' => '☒ beanstandet', '' => '☐ —' ];
nocache_headers(); header( 'Content-Type: text/html; charset=utf-8' );
?><!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title><?php echo $e( 'Kassenprüfung ' . $a->year ); ?></title>
<style>
body{font:13px/1.45 Arial,Helvetica,sans-serif;color:#111;margin:24px auto;max-width:900px;padding:0 16px}
h1{font-size:22px;margin:0 0 2px}h2{font-size:15px;margin:22px 0 6px;border-bottom:1px solid #999;padding-bottom:3px}
table{border-collapse:collapse;width:100%;margin:6px 0}th,td{border:1px solid #999;padding:4px 6px;text-align:left;vertical-align:top}th{background:#eee}.r{text-align:right;white-space:nowrap}
.sig{display:flex;gap:40px;margin-top:60px}.sig div{flex:1;border-top:1px solid #000;padding-top:4px;font-size:12px}
.no-print{background:#fffbe5;border:1px solid #e6d98a;padding:8px 12px;margin-bottom:16px}@media print{.no-print{display:none}body{margin:0}h2{break-after:avoid}tr{break-inside:avoid}}
</style></head><body>
<div class="no-print">Zum Speichern als PDF im Druckdialog „Als PDF speichern“ wählen. <button onclick="window.print()">Drucken</button></div>
<h1><?php echo $e( TB_Club::name() ); ?></h1>
<div style="font-size:17px"><strong><?php echo $e( 'Bericht der Kassenprüfung für das Geschäftsjahr ' . $a->year ); ?></strong></div>
<div>Prüfung am: <?php echo $a->audit_date ? $e( date_i18n( 'd.m.Y', strtotime( $a->audit_date ) ) ) : '________________'; ?> · Kassenprüfer/innen: <?php echo $a->auditors ? $e( $a->auditors ) : '________________________'; ?></div>

<h2>1. Jahresübersicht</h2>
<table><tr><th>Konto</th><th class="r">Anfangsbestand 01.01.</th><th class="r">Einnahmen</th><th class="r">Ausgaben</th><th class="r">Soll-Bestand 31.12.</th><th class="r">Ist-Bestand</th><th class="r">Differenz</th></tr>
<?php $cnt_ist = TB_Bank::audit_counted( $a ); foreach ( $sum['accounts'] as $k => $ac ): if ( ! $ac['n'] && ! $ac['open'] && ! isset( TB_Bank::accounts()[ $k ] ) ) continue; $ist = $cnt_ist[ $k ] ?? null; ?>
<tr><td><?php echo $e( TB_Bank::account_name( $k ) ); ?></td><td class="r"><?php echo $e( TB_Bank::money( $ac['open'] ) ); ?></td><td class="r"><?php echo $e( TB_Bank::money( $ac['in'] ) ); ?></td><td class="r"><?php echo $e( TB_Bank::money( abs( $ac['out'] ) ) ); ?></td><td class="r"><strong><?php echo $e( TB_Bank::money( $ac['end'] ) ); ?></strong></td>
<td class="r"><?php echo $ist === null ? '' : $e( TB_Bank::money( $ist ) ); ?></td><td class="r"><?php echo $ist === null ? '' : $e( TB_Bank::money( round( (float) $ist - $ac['end'], 2 ) ) ); ?></td></tr>
<?php endforeach; ?></table>
<table><tr><th>Einnahmen nach Art</th><th class="r"><?php echo $e( TB_Bank::money( $sum['total_in'] ) ); ?></th><th>Ausgaben nach Art</th><th class="r"><?php echo $e( TB_Bank::money( $sum['total_out'] ) ); ?></th></tr>
<?php $in = $sum['groups']['in']; $out = $sum['groups']['out']; $n = max( count( $in ), count( $out ) ); $ik = array_keys( $in ); $ok2 = array_keys( $out );
for ( $i = 0; $i < $n; $i++ ): ?><tr><td><?php echo $e( $ik[ $i ] ?? '' ); ?></td><td class="r"><?php echo isset( $ik[ $i ] ) ? $e( TB_Bank::money( $in[ $ik[ $i ] ] ) ) : ''; ?></td><td><?php echo $e( $ok2[ $i ] ?? '' ); ?></td><td class="r"><?php echo isset( $ok2[ $i ] ) ? $e( TB_Bank::money( $out[ $ok2[ $i ] ] ) ) : ''; ?></td></tr><?php endfor; ?></table>
<div>Ergebnis des Jahres (Einnahmen − Ausgaben, ohne Umbuchungen): <strong><?php echo $e( TB_Bank::money( $sum['total_in'] - $sum['total_out'] ) ); ?></strong><?php if ( $sum['unassigned'] ) echo ' · <strong>' . (int) $sum['unassigned'] . ' Bewegung(en) noch nicht zugeordnet</strong>'; ?></div>

<?php if ( ! empty( $sum['spheres'] ) && count( $sum['spheres'] ) > 1 ) echo TB_Bank::spheres_html( $sum ); ?>

<h2>2. Stichprobe (<?php echo count( $d['items'] ); ?> von <?php echo count( $by ); ?> Buchungen)</h2>
<?php if ( $d['items'] ): ?><table><tr><th>Nr.</th><th>Datum</th><th>Gegenpartei / Zweck</th><th class="r">Betrag</th><th>Beleg</th><th>Ergebnis</th><th>Bemerkung</th></tr>
<?php foreach ( $d['items'] as $it ): $r = $by[ (int) $it['id'] ] ?? null; if ( ! $r ) continue; ?>
<tr><td><?php echo (int) $r->id; ?></td><td><?php echo $e( date_i18n( 'd.m.Y', strtotime( $r->tx_date ) ) ); ?></td><td><?php echo $e( trim( $r->counterparty . ' – ' . mb_substr( (string) $r->purpose, 0, 90 ), ' –' ) ); ?></td><td class="r"><?php echo $e( TB_Bank::money( $r->amount ) ); ?></td><td><?php echo ! empty( $cnt[ (int) $r->id ] ) ? 'ja' : 'fehlt'; ?></td><td><?php echo $e( $sok[ $it['ok'] ] ?? '' ); ?></td><td><?php echo $e( $it['note'] ); ?></td></tr>
<?php endforeach; ?></table><?php else: ?><p>Keine Stichprobe erfasst.</p><?php endif; ?>

<h2>3. Prüfpunkte</h2>
<table><?php foreach ( TB_Bank::CHECKS as $k => $label ): ?><tr><td><?php echo $e( $label ); ?></td><td style="width:140px"><?php echo $e( $ok[ $d['checks'][ $k ] ?? '' ] ); ?></td></tr><?php endforeach; ?></table>

<h2>4. Feststellungen und Ergebnis</h2>
<div style="min-height:70px;white-space:pre-wrap"><?php echo $e( $a->findings ); ?></div>
<p><?php echo $a->result === 'ok' ? '☑' : '☐'; ?> Die Kassenführung gibt keinen Anlass zur Beanstandung; die Entlastung des Kassierers/Vorstands wird empfohlen.<br>
<?php echo $a->result === 'objections' ? '☑' : '☐'; ?> Es gibt Beanstandungen (siehe Feststellungen).</p>
<div class="sig"><div>Ort, Datum</div><div>Kassenprüfer/in 1</div><div>Kassenprüfer/in 2</div></div>
</body></html>
