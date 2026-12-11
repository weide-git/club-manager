<?php if ( ! defined('ABSPATH') ) exit;
// Probelauf vor dem SEPA-Export – erwartet $probe_type ('beitrag'|'arbeitsstunden') und $year
[ $tb_in, $tb_out ] = TB_Members::sepa_candidates( $probe_type, $year );
$tb_sum = array_sum( array_map( fn( $r ) => (float) $r->amount, $tb_in ) );
$tb_lines = TB_Members::sepa_bundle( $tb_in );
$tb_lbl = $probe_type === 'arbeitsstunden' ? __('Arbeitsstunden','club-manager') : __('Jahresbeitrag','club-manager');
$tb_mask = fn( $i ) => $i ? substr( $i, 0, 4 ) . ' … ' . substr( $i, -4 ) : '—';
$tb_tab = $probe_type === 'arbeitsstunden' ? 'work' : 'fees';
$tb_cprob = TB_Members::sepa_creditor_problems();
?>
<div style="background:#fff;border:2px solid #2271b1;border-radius:8px;padding:12px 18px;margin:12px 0 18px">
    <h3 style="margin-top:4px">🔍 <?php printf( esc_html__('Probelauf SEPA-Einzug %1$s %2$d','club-manager'), esc_html( $tb_lbl ), (int) $year ); ?></h3>
    <?php if ( ! empty( $_GET['sepa_msg'] ) ): ?><div class="notice notice-info inline"><p><?php echo esc_html( urldecode( (string) $_GET['sepa_msg'] ) ); ?></p></div><?php endif; ?>
    <?php if ( $tb_cprob ): ?><div class="notice notice-error inline"><p><strong>⚠ <?php _e('Die Bank lehnt die Datei ab, solange Angaben des Vereins fehlen:','club-manager'); ?></strong> <?php echo esc_html( implode( ', ', $tb_cprob ) ); ?>.<br><a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-booking-settings' ) ); ?>"><?php _e('Unter Einstellungen → SEPA eintragen','club-manager'); ?></a> – <?php _e('bis dahin sind Probedatei und Export gesperrt.','club-manager'); ?></p></div><?php endif; ?>
    <p style="font-size:15px"><?php printf( esc_html__('Im Einzug wären: %1$s Lastschriften (%3$d Posten, Familien gebündelt) über %2$s €.','club-manager'), '<strong>' . count( $tb_lines ) . '</strong>', '<strong>' . number_format( $tb_sum, 2, ',', '.' ) . '</strong>', count( $tb_in ) ); ?>
        <?php if ( $tb_out ): ?> <span style="color:#b45309"><?php printf( esc_html__('%d Posten sind nicht dabei (siehe unten).','club-manager'), count( $tb_out ) ); ?></span><?php endif; ?></p>
    <p class="description"><?php printf( esc_html__('Format %1$s · Fälligkeit beim echten Export: %2$s · Diese Zahlen zeigt auch das Online-Banking vor der Freigabe – zum Vergleichen.','club-manager'), 'pain.008.' . esc_html( TB_Members::sepa_format() ), esc_html( date_i18n( 'd.m.Y', strtotime( '+14 days' ) ) ) ); ?></p>
    <?php if ( $tb_in ): ?>
    <details><summary style="cursor:pointer"><?php printf( esc_html__('Enthaltene Lastschriften anzeigen (%d)','club-manager'), count( $tb_lines ) ); ?></summary>
    <table class="widefat striped" style="margin-top:6px"><thead><tr><th><?php _e('Mitglied','club-manager'); ?></th><th><?php _e('Betrag','club-manager'); ?></th><th><?php _e('Kontoinhaber','club-manager'); ?></th><th>IBAN</th><th><?php _e('Mandat','club-manager'); ?></th></tr></thead><tbody>
    <?php foreach ( $tb_lines as $r ): ?><tr><td><?php echo esc_html( implode( ', ', array_unique( $r->names ) ) ); ?></td><td><?php echo number_format( (float) $r->amount, 2, ',', '.' ); ?> €</td><td><?php echo esc_html( $r->account_holder ?: $r->member_name ); ?></td><td><code><?php echo esc_html( $tb_mask( $r->iban ) ); ?></code></td>
        <td><?php echo esc_html( $r->sepa_mandate ?: 'M' . $r->member_id ); ?><?php if ( empty( $r->sepa_mandate ) ): ?> <span class="description" title="<?php esc_attr_e('keine Mandatsreferenz hinterlegt – es wird M + Mitglieds-ID verwendet','club-manager'); ?>">ⓘ</span><?php endif; ?><?php if ( empty( $r->sepa_signed ) ): ?> <span style="color:#b45309" title="<?php esc_attr_e('kein Mandatsdatum hinterlegt','club-manager'); ?>">⚠</span><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></details>
    <?php endif; ?>
    <?php if ( $tb_out ): ?>
    <details open style="margin-top:8px"><summary style="cursor:pointer;color:#b45309"><?php printf( esc_html__('Nicht im Einzug (%d)','club-manager'), count( $tb_out ) ); ?></summary>
    <table class="widefat striped" style="margin-top:6px"><thead><tr><th><?php _e('Mitglied','club-manager'); ?></th><th><?php _e('Betrag','club-manager'); ?></th><th><?php _e('Grund','club-manager'); ?></th></tr></thead><tbody>
    <?php foreach ( $tb_out as $r ): ?><tr><td><a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-members&action=edit&id=' . (int) $r->member_id ) ); ?>"><?php echo esc_html( $r->member_name ); ?></a></td><td><?php echo number_format( (float) $r->amount, 2, ',', '.' ); ?> €</td><td><?php echo esc_html( $r->skip_reason ); ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <p class="description"><?php _e('„schon in Export #…“: Diese Posten wurden bereits in eine Lastschriftdatei geschrieben und kommen nicht noch einmal hinein. Hat die Bank die Datei abgelehnt, im SEPA-Archiv „Export zurücknehmen“.','club-manager'); ?></p></details>
    <?php endif; ?>
    <p style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
        <?php if ( $tb_in && ! $tb_cprob ): ?>
        <?php foreach ( [ '001.08' => 'pain.008.001.08 (neu)', '003.02' => 'pain.008.003.02 (alt)' ] as $tb_f => $tb_fl ): ?>
        <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tb_sepa_probe&type=' . $probe_type . '&year=' . (int) $year . '&format=' . $tb_f ), 'tb_export' ) ); ?>">⬇ <?php printf( esc_html__('Probedatei %s','club-manager'), esc_html( $tb_fl ) ); ?></a>
        <?php endforeach; ?>
        <a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . ( $probe_type === 'arbeitsstunden' ? 'tb_export_sepa_arbeitsstunden' : 'tb_export_sepa_beitrag' ) . '&year=' . (int) $year ), 'tb_export' ) ); ?>" onclick="return confirm(<?php echo esc_attr( wp_json_encode( sprintf( __('Jetzt die Lastschriftdatei erzeugen? %1$d Posten über %2$s €. Die Posten werden als exportiert markiert und kommen nicht noch einmal in eine Datei.','club-manager'), count( $tb_in ), number_format( $tb_sum, 2, ',', '.' ) ) ) ); ?>)">⬇ <?php printf( esc_html__('Jetzt exportieren (%1$d Posten, %2$s €)','club-manager'), count( $tb_in ), number_format( $tb_sum, 2, ',', '.' ) ); ?></a>
        <?php endif; ?>
        <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-fees&tab=' . $tb_tab . '&year=' . (int) $year ) ); ?>"><?php _e('Schließen','club-manager'); ?></a></p>
    <p class="description"><?php _e('Probedateien werden nicht archiviert und markieren nichts – du kannst beide Formate bei der Bank ausprobieren. „Jetzt exportieren“ nutzt das Format aus den Einstellungen; im SEPA-Archiv gibt es die Datei danach auch im anderen Format.','club-manager'); ?></p>
</div>
