<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
$year  = absint( $_GET['year'] ?? 0 ) ?: TB_BSB::default_year();
$std   = TB_BSB::stichtag( $year ); $stdl = mysql2date( 'd.m.Y', $std );
$all   = TB_BSB::all_depts(); $sel = TB_BSB::depts();
$chk   = TB_BSB::check( $year ); $sum = TB_BSB::summary( $year ); $arch = TB_BSB::archive();
$done  = ! empty( $arch[ $year ]['done'] ); $exp = $arch[ $year ]['exported'] ?? '';
$prev  = $arch[ $year - 1 ] ?? null;
$fmt   = fn( $s ) => mysql2date( 'd.m.Y H:i', $s );
$link  = fn( $m ) => admin_url( 'admin.php?page=tennis-members&action=edit&id=' . (int) $m->id );
$block = (bool) $chk['blockers'];
$xurl  = wp_nonce_url( admin_url( 'admin-post.php?action=tb_bsb_export&year=' . $year . ( $block ? '&force=1' : '' ) ), 'tb_export' );
?>
<div class="wrap tb-admin">
<h1>📋 <?php _e('BSB-Bestandserhebung','club-manager'); ?></h1>
<p class="description" style="max-width:900px"><?php _e('Jährliche Mitgliedermeldung an den Badischen Sportbund Nord. Gemeldet wird der Stand am 01.01.; spätere Ein- und Austritte werden nicht nachgemeldet. Die Meldung selbst geben Sie online im BSB-System (BSBnet) ab – hier entsteht die Excel-Datei zum Hochladen. Frist: 31.01.','club-manager'); ?></p>
<?php if ( ! empty($_GET['updated']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.','club-manager'); ?></p></div><?php endif; ?>

<form method="get" style="margin:12px 0">
    <input type="hidden" name="page" value="tennis-bsb">
    <label><strong><?php _e('Meldung zum Stichtag','club-manager'); ?></strong>
    <select name="year" onchange="this.form.submit()"><?php for ( $y = TB_BSB::default_year() + 1; $y >= TB_BSB::default_year() - 4; $y-- ): ?><option value="<?php echo $y; ?>" <?php selected( $y, $year ); ?>>01.01.<?php echo $y; ?></option><?php endfor; ?></select></label>
    <?php if ( $done ): ?><span style="color:#00a32a;margin-left:12px">✔ <?php printf( esc_html__('als abgegeben markiert (%s)','club-manager'), esc_html( $fmt( $arch[ $year ]['done'] ) ) ); ?></span><?php endif; ?>
</form>

<div style="background:#fff;border:1px solid #ddd;border-left:4px solid <?php echo $block ? '#b32d2e' : ( $chk['warnings'] ? '#b45309' : '#00a32a' ); ?>;border-radius:8px;padding:12px 18px;margin:12px 0;max-width:1100px">
    <h2 style="margin-top:4px">🔍 <?php _e('Prüfbericht','club-manager'); ?></h2>
    <p style="font-size:15px"><?php printf( esc_html__('Am %1$s waren %2$s Mitglieder im Verein.','club-manager'), esc_html( $stdl ), '<strong>' . (int) $chk['count'] . '</strong>' ); ?>
        <?php if ( ! $block && ! $chk['warnings'] ): ?><span style="color:#00a32a">✔ <?php _e('Alle Pflichtangaben sind vorhanden.','club-manager'); ?></span><?php endif; ?></p>
    <?php
    $sections = [
        [ 'blockers', '#b32d2e', __('Pflichtangaben fehlen – diese Mitglieder fehlen in der Datei','club-manager'), true ],
        [ 'warnings', '#b45309', __('Bitte ansehen','club-manager'), true ],
        [ 'notes',    '#555',    __('Zur Kontrolle (Ein- und Austritte rund um den Stichtag u. a.)','club-manager'), false ],
    ];
    foreach ( $sections as [ $k, $col, $title, $open ] ): if ( empty( $chk[ $k ] ) ) continue; ?>
    <details <?php echo $open ? 'open' : ''; ?> style="margin:8px 0"><summary style="cursor:pointer;color:<?php echo $col; ?>;font-weight:600"><?php echo esc_html( $title ); ?> (<?php echo count( $chk[ $k ] ); ?>)</summary>
        <table class="widefat striped" style="margin-top:6px"><tbody>
        <?php foreach ( $chk[ $k ] as [ $m, $nm, $why ] ): ?><tr><td style="width:240px"><a href="<?php echo esc_url( $link( $m ) ); ?>"><?php echo esc_html( $nm ); ?></a></td><td><?php echo esc_html( $why ); ?></td></tr><?php endforeach; ?>
        </tbody></table></details>
    <?php endforeach; ?>
</div>

<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:12px 18px;margin:12px 0;max-width:1100px">
    <h2 style="margin-top:4px">📊 <?php _e('Zahlen der Meldung','club-manager'); ?></h2>
    <p><?php printf( esc_html__('„A“ (Mitglieder insgesamt): %1$s · „B“ (Zuordnungen zu Abteilungen): %2$s','club-manager'), '<strong>' . (int) $sum['a'] . '</strong>', '<strong>' . (int) $sum['b'] . '</strong>' ); ?>
        <?php if ( $prev ): $d = $sum['a'] - (int) $prev['a']; $pc = $prev['a'] ? round( $d / $prev['a'] * 100 ) : 0; ?>
        · <?php printf( esc_html__('Vorjahr (%1$d): %2$d – Veränderung %3$s','club-manager'), $year - 1, (int) $prev['a'], '<strong' . ( $pc <= -10 ? ' style="color:#b32d2e"' : '' ) . '>' . ( $d > 0 ? '+' : '' ) . $d . ' (' . ( $pc > 0 ? '+' : '' ) . $pc . ' %)</strong>' ); ?>
        <?php if ( $pc <= -10 ): ?><br><span style="color:#b32d2e">⚠ <?php _e('Erheblicher Mitgliederrückgang: Bitte am Ende der Online-Meldung unter „Bemerkung zur Bestandsmeldung“ kurz begründen – das erspart Rückfragen.','club-manager'); ?></span><?php endif; ?>
        <?php endif; ?></p>
    <?php if ( count( $sum['by_dept'] ) > 1 ): ?><p><?php foreach ( $sum['by_dept'] as $c => $n ) echo esc_html( ( $all[ $c ] ?? $c ) . ' (' . $c . '): ' . $n ) . ' &nbsp; '; ?></p><?php endif; ?>
    <?php if ( $sum['years'] ): ?>
    <details><summary style="cursor:pointer"><?php _e('Nach Jahrgang und Geschlecht (so verlangt es der BSB im Online-System)','club-manager'); ?></summary>
    <table class="widefat striped" style="margin-top:6px;max-width:480px"><thead><tr><th><?php _e('Jahrgang','club-manager'); ?></th><th>M</th><th>W</th><th>D</th><th>O</th><th><?php _e('gesamt','club-manager'); ?></th></tr></thead><tbody>
    <?php foreach ( $sum['years'] as $y => $g ): ?><tr><td><?php echo (int) $y; ?></td><?php foreach ( [ 'M','W','D','O' ] as $k ): ?><td><?php echo (int) ( $g[ $k ] ?? 0 ); ?></td><?php endforeach; ?><td><strong><?php echo array_sum( $g ); ?></strong></td></tr><?php endforeach; ?>
    </tbody><tfoot><tr><th><?php _e('gesamt','club-manager'); ?></th><?php foreach ( [ 'M','W','D','O' ] as $k ): ?><th><?php echo (int) $sum['gender'][ $k ]; ?></th><?php endforeach; ?><th><?php echo (int) $sum['a']; ?></th></tr></tfoot></table></details>
    <?php endif; ?>
</div>

<div style="background:#fff;border:2px solid #2271b1;border-radius:8px;padding:12px 18px;margin:12px 0;max-width:1100px">
    <h2 style="margin-top:4px">⬇ <?php _e('Datei für den Upload','club-manager'); ?></h2>
    <p style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <a class="button button-primary button-hero" href="<?php echo esc_url( $xurl ); ?>" <?php if ( $block ): ?>onclick="return confirm(<?php echo esc_attr( wp_json_encode( sprintf( __('%d Mitglieder ohne Geburtsdatum fehlen in der Datei. Trotzdem erzeugen?','club-manager'), count( $chk['blockers'] ) ) ) ); ?>)"<?php endif; ?>>⬇ <?php printf( esc_html__('Mitgliederliste_BE_%d.xlsx erzeugen','club-manager'), $year ); ?><?php echo $block ? ' ⚠' : ''; ?></a>
        <?php if ( $exp ): ?><span class="description"><?php printf( esc_html__('zuletzt erzeugt: %s','club-manager'), esc_html( $fmt( $exp ) ) ); ?></span><?php endif; ?></p>
    <p class="description"><?php printf( esc_html__('%1$d Zeilen · Blatt „Mitgliederliste“ mit den Spalten Name, Vorname, Geschlecht, Geburtsdatum, Abteilungen – genau wie die BSB-Vorlage, ohne Beispieldaten.','club-manager'), count( TB_BSB::rows( $year ) ) ); ?></p>
    <h3><?php _e('Checkliste','club-manager'); ?></h3>
    <ol style="margin-left:18px">
        <li><?php _e('Prüfbericht ansehen und fehlende Angaben in der Mitgliederliste ergänzen.','club-manager'); ?></li>
        <li><?php _e('Datei erzeugen und im BSB-System (BSBnet) unter Bestandserhebung hochladen.','club-manager'); ?></li>
        <li><?php _e('Vereinsdaten und vertretungsberechtigte Personen (§ 26 BGB, Jugendleiter) im Online-System aktualisieren – mindestens ein Ansprechpartner.','club-manager'); ?></li>
        <li><?php _e('Bei erheblichem Rückgang oder aufgelösten Abteilungen: „Bemerkung zur Bestandsmeldung“ ausfüllen.','club-manager'); ?></li>
        <li><?php _e('Meldung abschließen (Frist 31.01.) und hier als abgegeben markieren.','club-manager'); ?></li>
    </ol>
    <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
        <?php wp_nonce_field('tb_bsb'); ?><input type="hidden" name="action" value="tb_bsb_done"><input type="hidden" name="year" value="<?php echo (int) $year; ?>">
        <?php if ( $done ): ?><input type="hidden" name="undo" value="1"><button class="button"><?php _e('Markierung „abgegeben“ zurücknehmen','club-manager'); ?></button>
        <?php else: ?><button class="button button-primary">✔ <?php _e('Als abgegeben markieren','club-manager'); ?></button> <span class="description"><?php _e('Entfernt den Hinweis auf der Übersicht.','club-manager'); ?></span><?php endif; ?>
    </form>
</div>

<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:12px 18px;margin:12px 0;max-width:1100px">
    <h2 style="margin-top:4px">⚙ <?php _e('Abteilungen des Vereins','club-manager'); ?></h2>
    <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
        <?php wp_nonce_field('tb_bsb'); ?><input type="hidden" name="action" value="tb_bsb_save">
        <p class="description"><?php _e('Wählen Sie die Sportarten, die Ihr Verein beim BSB meldet (Codes laut BSB-Vorlage). Ein Einspartenverein wählt nur eine – dann sind alle Mitglieder dieser Abteilung zugeordnet und es muss nichts pro Mitglied gepflegt werden. Bei mehreren Abteilungen erscheint im Mitgliedsformular das Feld „Abteilungen“; Mitglieder ohne Auswahl bekommen die Standard-Abteilung.','club-manager'); ?></p>
        <div style="columns:3 240px;max-height:240px;overflow:auto;border:1px solid #dcdcde;border-radius:6px;padding:8px 12px">
        <?php foreach ( $all as $c => $n ): ?><label style="display:block;margin:2px 0"><input type="checkbox" name="bsb_departments[]" value="<?php echo (int) $c; ?>" <?php checked( in_array( $c, $sel, true ) ); ?>> <?php echo esc_html( $n ); ?> <span class="description">(<?php echo (int) $c; ?>)</span></label><?php endforeach; ?>
        </div>
        <p><label><?php _e('Standard-Abteilung für Mitglieder ohne Auswahl:','club-manager'); ?> <select name="bsb_default_dept"><?php foreach ( $sel as $c ): ?><option value="<?php echo (int) $c; ?>" <?php selected( TB_BSB::default_dept(), $c ); ?>><?php echo esc_html( ( $all[ $c ] ?? $c ) . ' (' . $c . ')' ); ?></option><?php endforeach; ?></select></label></p>
        <?php submit_button( __('Speichern','club-manager'), 'secondary', 'submit', false ); ?>
    </form>
</div>

<?php if ( $arch ): ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:12px 18px;margin:12px 0;max-width:1100px">
    <h2 style="margin-top:4px">🗂 <?php _e('Frühere Meldungen','club-manager'); ?></h2>
    <table class="widefat striped" style="max-width:600px"><thead><tr><th><?php _e('Stichtag','club-manager'); ?></th><th>A</th><th>B</th><th><?php _e('Datei erzeugt','club-manager'); ?></th><th><?php _e('Abgegeben','club-manager'); ?></th></tr></thead><tbody>
    <?php foreach ( array_reverse( $arch, true ) as $y => $a ): ?><tr><td>01.01.<?php echo (int) $y; ?></td><td><?php echo (int) ( $a['a'] ?? 0 ); ?></td><td><?php echo (int) ( $a['b'] ?? 0 ); ?></td><td><?php echo ! empty( $a['exported'] ) ? esc_html( $fmt( $a['exported'] ) ) : '—'; ?></td><td><?php echo ! empty( $a['done'] ) ? '✔ ' . esc_html( mysql2date( 'd.m.Y', $a['done'] ) ) : '—'; ?></td></tr><?php endforeach; ?>
    </tbody></table>
</div>
<?php endif; ?>
</div>
