<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Budget::can_view() ) wp_die( __('Keine Berechtigung.', 'club-manager') );
$rw   = TB_Budget::can();
$year = isset( $_GET['year'] ) ? absint( $_GET['year'] ) : (int) current_time( 'Y' ); if ( $year < 2000 || $year > 2100 ) $year = (int) current_time( 'Y' );
$url  = fn( $a = [] ) => esc_url( add_query_arg( array_merge( [ 'page' => 'tennis-budget', 'year' => $year ], $a ), admin_url( 'admin.php' ) ) );
$m    = fn( $v ) => esc_html( TB_Bank::money( $v ) );
$box  = 'background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:12px 16px;margin:10px 0;max-width:1100px';
$S    = TB_Budget::summary( $year ); $cats = TB_Bank::categories(); $items = $S['items'];
$post = function ( $op, $extra = [], $style = 'display:inline' ) use ( $year ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="' . esc_attr( $style ) . '">'; wp_nonce_field( 'tb_budget' ); echo '<input type="hidden" name="action" value="tb_budget"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="year" value="' . (int) $year . '">'; foreach ( $extra as $k => $v ) echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; };
$cat_sel = function ( $name, $sel, $form = '' ) use ( $cats ) { $o = '<select name="' . esc_attr( $name ) . '"' . ( $form ? ' form="' . esc_attr( $form ) . '"' : '' ) . ' style="max-width:150px"><option value="0">–</option>'; foreach ( $cats as $c ) $o .= '<option value="' . (int) $c->id . '"' . selected( (int) $sel, (int) $c->id, false ) . '>' . esc_html( $c->name ) . '</option>'; return $o . '</select>'; };
$sph_sel = function ( $name, $sel, $form = '' ) { $o = '<select name="' . esc_attr( $name ) . '"' . ( $form ? ' form="' . esc_attr( $form ) . '"' : '' ) . ' style="max-width:150px"><option value="">' . esc_html__( '(aus Kategorie)', 'club-manager' ) . '</option>'; foreach ( TB_Bank::SPHERES as $k => $l ) if ( $k !== 'none' ) $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $sel, $k, false ) . '>' . esc_html( $l ) . '</option>'; return $o . '</select>'; };
$st_sel = function ( $name, $sel, $form = '' ) { $o = '<select name="' . esc_attr( $name ) . '"' . ( $form ? ' form="' . esc_attr( $form ) . '"' : '' ) . '>'; foreach ( TB_Budget::STATUS as $k => $l ) if ( $k !== 'done' || $sel === 'done' ) $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $sel, $k, false ) . '>' . esc_html( $l ) . '</option>'; return $o . '</select>'; };
$ev_sel = function ( $name, $sel, $form = '' ) { if ( ! TB_Events::active() ) return ''; $o = '<select name="' . esc_attr( $name ) . '"' . ( $form ? ' form="' . esc_attr( $form ) . '"' : '' ) . ' style="max-width:150px"><option value="0">' . esc_html__( 'ohne Veranstaltung', 'club-manager' ) . '</option>'; foreach ( TB_Events::events() as $E ) $o .= '<option value="' . (int) $E->id . '"' . selected( (int) $sel, (int) $E->id, false ) . '>' . esc_html( $E->title ) . '</option>'; return $o . '</select>'; };
$ev_title = function () { $r = []; if ( TB_Events::active() ) foreach ( TB_Events::events() as $E ) $r[ (int) $E->id ] = $E->title; return $r; }; $evt = $ev_title();
$fee = $S['fee']; $pct = fn( $a, $b ) => $b > 0 ? min( 100, round( $a / $b * 100 ) ) : 0;
$bar = fn( $a, $b, $c = '#2271b1' ) => '<div style="background:#eee;border-radius:4px;height:8px;width:90px;display:inline-block"><div style="background:' . $c . ';height:8px;border-radius:4px;width:' . $pct( $a, $b ) . '%"></div></div>';
?>
<style>.tbb td,.tbb th{vertical-align:middle}.tbb input[type=text],.tbb input[type=date]{max-width:150px}.tbb .num{text-align:right;white-space:nowrap}.tbb-kpi{display:inline-block;min-width:170px;margin:0 14px 6px 0}.tbb-kpi b{font-size:18px;display:block}</style>
<div class="wrap tb-admin">
<h1>📊 <?php _e('Wirtschaftsplan', 'club-manager'); ?> <?php echo (int) $year; ?></h1>
<?php if ( ! empty( $_GET['ok'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.', 'club-manager'); ?></p></div><?php endif; ?>
<?php if ( isset( $_GET['copied'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( '%d Posten aus dem Vorjahr übernommen.', (int) $_GET['copied'] ) ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>
<p class="description" style="max-width:900px"><?php _e('Plane Einnahmen und Ausgaben des Jahres – auch Posten, die nicht aus dem Kontoauszug kommen (z. B. Platzaufbereitung, Zuschuss der Stadt). Alles außer Titel, Art und Betrag ist freiwillig. Später ordnest du im Kassenbuch eine oder mehrere Buchungen einem Posten zu; daraus ergeben sich Ist und Rest.', 'club-manager'); ?></p>
<p>
<?php foreach ( TB_Budget::years() as $y ): ?><a class="button <?php echo $y === $year ? 'button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( [ 'page' => 'tennis-budget', 'year' => $y ], admin_url( 'admin.php' ) ) ); ?>"><?php echo (int) $y; ?></a> <?php endforeach; ?>
<?php if ( $rw ): $post( 'item_copy' ); ?><button class="button" onclick="return confirm('Posten des Vorjahrs übernehmen? Bereits vorhandene gleichnamige Posten bleiben unverändert.')"><?php _e('↺ Posten vom Vorjahr übernehmen','club-manager'); ?></button></form><?php endif; ?>
</p>

<?php $in = $S['income']; $out = $S['expense']; $saldo_plan = $in['plan'] - $out['plan']; $saldo_ist = $in['actual'] - $out['actual']; ?>
<div style="<?php echo $box; ?>">
  <span class="tbb-kpi"><?php _e('Einnahmen geplant','club-manager'); ?><b style="color:#1a7f37"><?php echo $m( $in['plan'] ); ?></b><small><?php echo esc_html( sprintf( 'Ist %s', TB_Bank::money( $in['actual'] ) ) ); ?></small></span>
  <span class="tbb-kpi"><?php _e('Ausgaben geplant','club-manager'); ?><b style="color:#b32d2e"><?php echo $m( $out['plan'] ); ?></b><small><?php echo esc_html( sprintf( 'Ist %s', TB_Bank::money( $out['actual'] ) ) ); ?></small></span>
  <span class="tbb-kpi"><?php _e('Ergebnis geplant','club-manager'); ?><b><?php echo $m( $saldo_plan ); ?></b><small><?php echo esc_html( sprintf( 'Ist %s', TB_Bank::money( $saldo_ist ) ) ); ?></small></span>
  <?php if ( $in['open_app'] > 0 || $out['open_app'] > 0 ): ?><span class="tbb-kpi"><?php _e('Beantragt, noch nicht zugesagt','club-manager'); ?><b><?php echo $m( $in['open_app'] - $out['open_app'] ); ?></b><small><?php _e('nicht im Plan eingerechnet','club-manager'); ?></small></span><?php endif; ?>
</div>

<?php foreach ( [ 'income' => '💚 Einnahmen', 'expense' => '🧾 Ausgaben' ] as $kind => $label ): ?>
<h2><?php echo esc_html( $label ); ?></h2>
<div style="overflow-x:auto;max-width:1100px"><table class="widefat striped tbb"><thead><tr><th><?php _e('Posten','club-manager'); ?></th><th><?php _e('Kategorie / Sphäre','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th><?php _e('Fällig','club-manager'); ?></th><th class="num"><?php _e('Plan','club-manager'); ?></th><th class="num"><?php _e('Ist','club-manager'); ?></th><th class="num"><?php _e('Rest','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php if ( $kind === 'income' && $fee ): ?>
<tr><td><strong><?php _e('Mitgliedsbeiträge','club-manager'); ?></strong> <span class="description">(<?php _e('automatisch','club-manager'); ?>)</span><br><small><?php echo esc_html( sprintf( '%d aktive Mitglieder × aktuelle Tarife%s; %d mit bereits erzeugtem Beitrag%s', $fee['members'], '', $fee['fixed'], $fee['discount'] > 0 ? sprintf( ', abzüglich %s %% Abschlag', number_format_i18n( $fee['discount'], 1 ) ) : '' ) ); ?></small></td><td><?php echo esc_html( TB_Bank::SPHERES['ideell'] ); ?></td><td>–</td><td></td><td class="num"><?php echo $m( $fee['plan'] ); ?></td><td class="num"><?php echo $m( $fee['actual'] ); ?></td><td class="num"><?php echo $m( $fee['plan'] - $fee['actual'] ); ?></td><td></td></tr>
<?php endif; ?>
<?php $n = 0; foreach ( $items as $it ): if ( $it->kind !== $kind ) continue; $n++; $fid = 'bi' . (int) $it->id; $st = TB_Budget::eff_status( $it ); $act = (float) $it->actual; $links = TB_Budget::item_links( $it->id ); ?>
<tr><td>
  <?php if ( $rw ): ?><form id="<?php echo esc_attr( $fid ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'tb_budget' ); ?><input type="hidden" name="action" value="tb_budget"><input type="hidden" name="op" value="item_save"><input type="hidden" name="year" value="<?php echo (int) $year; ?>"><input type="hidden" name="item" value="<?php echo (int) $it->id; ?>"><input type="hidden" name="kind" value="<?php echo esc_attr( $it->kind ); ?>"></form>
    <input form="<?php echo esc_attr( $fid ); ?>" type="text" name="title" value="<?php echo esc_attr( $it->title ); ?>" maxlength="160" style="width:200px"><br><input form="<?php echo esc_attr( $fid ); ?>" type="text" name="note" value="<?php echo esc_attr( (string) $it->note ); ?>" placeholder="<?php esc_attr_e('Notiz (freiwillig)','club-manager'); ?>" style="width:200px;font-size:12px"><?php echo $ev_sel( 'event_id', (int) $it->event_id, $fid ); ?>
  <?php else: ?><strong><?php echo esc_html( $it->title ); ?></strong><?php if ( $it->note ) echo '<br><small>' . esc_html( $it->note ) . '</small>'; endif; ?>
  <?php if ( ! $rw && $it->event_id && isset( $evt[ (int) $it->event_id ] ) ) echo '<br><small>🎉 ' . esc_html( $evt[ (int) $it->event_id ] ) . '</small>'; ?>
  <?php if ( $links ): ?><details style="margin-top:4px"><summary style="cursor:pointer;font-size:12px"><?php echo esc_html( sprintf( '%d Buchung(en)', count( $links ) ) ); ?></summary><ul style="margin:4px 0 0 14px;list-style:disc;font-size:12px"><?php foreach ( $links as $l ) echo '<li><a href="' . esc_url( admin_url( 'admin.php?page=tennis-bank&tab=tx&id=' . (int) $l->tx_id ) ) . '">' . esc_html( date_i18n( 'd.m.Y', strtotime( $l->tx_date ) ) . ' ' . $l->counterparty ) . '</a>: ' . esc_html( TB_Bank::money( $l->amount ) ) . '</li>'; ?></ul></details><?php endif; ?></td>
  <td><?php if ( $rw ): echo $cat_sel( 'category_id', (int) $it->category_id, $fid ) . '<br>' . $sph_sel( 'sphere', (string) $it->sphere, $fid ); else: echo esc_html( TB_Bank::SPHERES[ TB_Budget::effective_sphere( $it ) ] ); endif; ?></td>
  <td><?php if ( $rw ): echo $st_sel( 'status', $st, $fid ); else: echo esc_html( TB_Budget::STATUS[ $st ] ); endif; ?></td>
  <td><?php if ( $rw ): ?><input form="<?php echo esc_attr( $fid ); ?>" type="date" name="due_date" value="<?php echo esc_attr( (string) $it->due_date ); ?>"><?php else: echo $it->due_date ? esc_html( date_i18n( 'd.m.Y', strtotime( $it->due_date ) ) ) : ''; endif; ?></td>
  <td class="num"><?php if ( $rw ): ?><input form="<?php echo esc_attr( $fid ); ?>" type="text" name="amount" value="<?php echo esc_attr( number_format( (float) $it->amount, 2, ',', '' ) ); ?>" style="width:90px;text-align:right"><?php else: echo $m( $it->amount ); endif; ?></td>
  <td class="num"><?php echo $m( $act ); ?><br><?php echo $bar( $act, (float) $it->amount, $kind === 'income' ? '#1a7f37' : '#b32d2e' ); ?></td>
  <td class="num"><?php echo $m( (float) $it->amount - $act ); ?></td>
  <td class="num"><?php if ( $rw ): ?><button form="<?php echo esc_attr( $fid ); ?>" class="button button-small"><?php _e('Speichern','club-manager'); ?></button> <?php $post( 'item_del', [ 'item' => $it->id ] ); ?><button class="button button-small" onclick="return confirm('Posten samt Buchungszuordnungen löschen? Die Buchungen selbst bleiben.')">🗑</button></form><?php endif; ?></td></tr>
<?php endforeach; if ( ! $n && ! ( $kind === 'income' && $fee ) ) echo '<tr><td colspan="8">' . esc_html__( 'Noch keine Posten.', 'club-manager' ) . '</td></tr>'; ?>
</tbody></table></div>
<?php endforeach; ?>

<?php if ( $rw ): ?>
<h2><?php _e('Neuer Posten','club-manager'); ?></h2>
<?php $post( 'item_add', [], 'display:block' ); ?><div style="<?php echo $box; ?>">
  <select name="kind"><option value="expense"><?php _e('Ausgabe','club-manager'); ?></option><option value="income"><?php _e('Einnahme','club-manager'); ?></option></select>
  <input type="text" name="title" placeholder="<?php esc_attr_e('z. B. Platzaufbereitung Frühjahr','club-manager'); ?>" required maxlength="160" style="width:260px">
  <input type="text" name="amount" placeholder="<?php esc_attr_e('Betrag €','club-manager'); ?>" required style="width:100px">
  <?php echo $st_sel( 'status', 'planned' ); ?> <input type="date" name="due_date" title="<?php esc_attr_e('Fällig (freiwillig)','club-manager'); ?>">
  <details style="margin-top:8px"><summary style="cursor:pointer"><?php _e('Weitere Angaben (freiwillig)','club-manager'); ?></summary><p><?php echo $cat_sel( 'category_id', 0 ); ?> <?php echo $sph_sel( 'sphere', '' ); ?> <?php echo $ev_sel( 'event_id', 0 ); ?></p><p><input type="text" name="note" placeholder="<?php esc_attr_e('Notiz','club-manager'); ?>" style="width:400px;max-width:100%"></p></details>
  <p style="margin:8px 0 0"><button class="button button-primary"><?php _e('Posten anlegen','club-manager'); ?></button></p></div></form>
<?php endif; ?>

<?php if ( $S['spheres'] ): ?>
<h2><?php _e('Nach Sphären (Plan, ohne „beantragt“)','club-manager'); ?></h2>
<table class="widefat striped" style="max-width:700px"><thead><tr><th><?php _e('Sphäre','club-manager'); ?></th><th class="num"><?php _e('Einnahmen','club-manager'); ?></th><th class="num"><?php _e('Ausgaben','club-manager'); ?></th><th class="num"><?php _e('Ergebnis','club-manager'); ?></th></tr></thead><tbody>
<?php foreach ( TB_Bank::SPHERES as $k => $l ) { if ( empty( $S['spheres'][ $k ] ) ) continue; $x = $S['spheres'][ $k ]; echo '<tr><td>' . esc_html( $l ) . '</td><td class="num">' . $m( $x['income'] ) . '</td><td class="num">' . $m( $x['expense'] ) . '</td><td class="num">' . $m( $x['income'] - $x['expense'] ) . '</td></tr>'; } ?>
</tbody></table><p class="description"><?php _e('Posten ohne Sphäre und ohne Kategorie erscheinen unter „Noch nicht festgelegt“ – das ist in Ordnung, wenn du die Sphären nicht brauchst.','club-manager'); ?></p>
<?php endif; ?>

<?php if ( $rw ): ?>
<h2><?php _e('Einstellungen','club-manager'); ?></h2>
<?php $post( 'settings', [], 'display:block' ); ?><div style="<?php echo $box; ?>">
  <label><input type="checkbox" name="fee_auto" value="1" <?php checked( TB_Budget::fee_on() ); ?>> <?php _e('Mitgliedsbeiträge automatisch einplanen (aktive Mitglieder × aktuelle Tarife; benötigt das Modul Beiträge)','club-manager'); ?></label><br>
  <label style="display:inline-block;margin-top:6px"><?php _e('Abschlag für erwartete Austritte / Ausfälle in %','club-manager'); ?> <input type="text" name="fee_discount" value="<?php echo esc_attr( (string) TB_Budget::fee_discount() ); ?>" style="width:70px"></label>
  <p style="margin:8px 0 0"><button class="button"><?php _e('Speichern','club-manager'); ?></button></p></div></form>
<?php endif; ?>
</div>
