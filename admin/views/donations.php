<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );

$tab    = sanitize_key( $_GET['tab'] ?? 'donations' );
if ( ! in_array( $tab, [ 'donations', 'donors', 'agreements', 'receipts', 'settings' ], true ) ) $tab = 'donations';
$year   = isset($_GET['year']) ? absint($_GET['year']) : (int) current_time('Y');
$tabs   = [ 'donations' => '🎁 Spenden', 'donors' => '👥 Spender', 'agreements' => '📝 Ehrenamtspauschale', 'receipts' => '🧾 Bestätigungen', 'settings' => '⚙️ Einstellungen' ];
$donors = TB_Donations::get_donors();
$nonce_link = fn( $action, $args ) => wp_nonce_url( add_query_arg( array_merge( ['action' => $action], $args ), admin_url('admin-post.php') ), $action );
?>
<div class="wrap tb-admin">
<h1>🎁 <?php _e('Spenden & Zuwendungsbestätigungen', 'club-manager'); ?></h1>

<h2 class="nav-tab-wrapper">
    <?php foreach ( $tabs as $k => $label ): ?>
    <a href="<?php echo esc_url( admin_url('admin.php?page=tennis-donations&tab=' . $k) ); ?>" class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
    <?php endforeach; ?>
</h2>

<?php foreach ( [ 'updated' => 'Gespeichert.', 'deleted' => 'Gelöscht.', 'issued' => 'Zuwendungsbestätigung wurde erstellt – siehe Tab „Bestätigungen“.', 'cancelled' => 'Bestätigung storniert, die Spenden sind wieder offen.' ] as $flag => $msg ): ?>
    <?php if ( ! empty($_GET[$flag]) ): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html__( $msg, 'club-manager' ); ?></p></div><?php endif; ?>
<?php endforeach; ?>

<?php if ( $tab === 'donations' ): ?>
    <?php $donations = TB_Donations::get_donations( $year ); ?>
    <details style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:12px 18px;margin:16px 0" <?php echo $donors ? 'open' : ''; ?>>
        <summary style="cursor:pointer;font-weight:600"><?php _e('➕ Spende erfassen','club-manager'); ?></summary>
        <?php if ( ! $donors ): ?>
            <p><?php printf( __('Bitte zuerst im Tab %s einen Spender anlegen.','club-manager'), '<a href="' . esc_url( admin_url('admin.php?page=tennis-donations&tab=donors') ) . '">Spender</a>' ); ?></p>
        <?php else: ?>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-top:10px">
            <?php wp_nonce_field('tb_save_donation'); ?>
            <input type="hidden" name="action" value="tb_save_donation">
            <label><?php _e('Spender','club-manager'); ?><br>
                <select name="donor_id" required><option value="">—</option>
                <?php foreach ( $donors as $d ): ?><option value="<?php echo $d->id; ?>"><?php echo esc_html( TB_Donations::donor_label($d) ); ?></option><?php endforeach; ?></select></label>
            <label><?php _e('Art','club-manager'); ?><br>
                <select name="kind" id="tb-don-kind" onchange="tbDonKind()"><option value="money"><?php _e('Geldspende','club-manager'); ?></option><option value="goods"><?php _e('Sachspende','club-manager'); ?></option></select></label>
            <label><?php _e('Datum','club-manager'); ?><br><input type="date" name="donation_date" value="<?php echo esc_attr( current_time('Y-m-d') ); ?>" required></label>
            <label><span id="tb-don-amount-label"><?php _e('Betrag (€)','club-manager'); ?></span><br><input type="text" name="amount" inputmode="decimal" placeholder="50,00" style="width:100px" required></label>
            <div class="tb-goods" style="display:none;flex-basis:100%;gap:10px;flex-wrap:wrap;align-items:flex-end;background:#fff;border:1px dashed #bbb;border-radius:6px;padding:10px">
                <label style="flex:1;min-width:260px"><?php _e('Genaue Bezeichnung der Sachzuwendung','club-manager'); ?><br><input type="text" name="item_description" style="width:100%" placeholder="<?php esc_attr_e('z.B. Wärmepumpe (Alter, Zustand, Kaufpreis …)','club-manager'); ?>"></label>
                <label><?php _e('Herkunft','club-manager'); ?><br><select name="item_origin"><option value=""><?php _e('— keine Angabe —','club-manager'); ?></option><option value="private"><?php _e('Privatvermögen','club-manager'); ?></option><option value="business"><?php _e('Betriebsvermögen','club-manager'); ?></option><option value="unknown"><?php _e('Zuwendender macht keine Angaben','club-manager'); ?></option></select></label>
                <label><input type="checkbox" name="item_docs" value="1"> <?php _e('Unterlagen zur Wertermittlung liegen vor (Rechnung, Kaufvertrag, Gutachten)','club-manager'); ?></label>
                <p class="description" style="flex-basis:100%;margin:0"><?php _e('Der Wert ist der Betrag oben. Sachspenden werden immer als Einzelbestätigung ausgestellt.','club-manager'); ?></p>
            </div>
            <label class="tb-money"><?php _e('Zahlungsart','club-manager'); ?><br>
                <select name="payment_method"><option></option><option>Überweisung</option><option>Lastschrift</option><option>Bar</option><option>PayPal</option><option>Sonstige</option></select></label>
            <label><?php _e('Zweck (optional)','club-manager'); ?><br><input type="text" name="purpose" style="width:200px"></label>
            <button type="submit" class="button button-primary"><?php _e('Speichern','club-manager'); ?></button>
        </form>
        <script>
        function tbDonKind() {
            const goods = document.getElementById('tb-don-kind').value === 'goods';
            document.querySelectorAll('.tb-goods').forEach(el => el.style.display = goods ? 'flex' : 'none');
            document.querySelectorAll('.tb-money').forEach(el => el.style.display = goods ? 'none' : '');
            document.getElementById('tb-don-amount-label').textContent = goods ? '<?php echo esc_js(__('Wert (€)','club-manager')); ?>' : '<?php echo esc_js(__('Betrag (€)','club-manager')); ?>';
        }
        </script>
        <?php endif; ?>
    </details>

    <form method="get" style="margin-bottom:10px">
        <input type="hidden" name="page" value="tennis-donations"><input type="hidden" name="tab" value="donations">
        <?php _e('Jahr:','club-manager'); ?> <select name="year" onchange="this.form.submit()">
            <option value="0" <?php selected($year,0); ?>><?php _e('Alle','club-manager'); ?></option>
            <?php for ( $y = (int) current_time('Y'); $y >= (int) current_time('Y') - 10; $y-- ): ?><option value="<?php echo $y; ?>" <?php selected($year,$y); ?>><?php echo $y; ?></option><?php endfor; ?>
        </select>
        <strong style="margin-left:14px"><?php printf( __('Summe: %s €','club-manager'), number_format_i18n( array_sum( array_map( fn($d)=>(float)$d->amount, $donations ) ), 2 ) ); ?></strong>
    </form>

    <table class="widefat striped tb-responsive-table">
        <thead><tr><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Spender','club-manager'); ?></th><th><?php _e('Betrag','club-manager'); ?></th><th><?php _e('Zahlungsart','club-manager'); ?></th><th><?php _e('Zweck','club-manager'); ?></th><th><?php _e('Bestätigung','club-manager'); ?></th><th></th></tr></thead>
        <tbody>
        <?php if ( ! $donations ): ?><tr><td colspan="7"><?php _e('Keine Spenden erfasst.','club-manager'); ?></td></tr><?php endif; ?>
        <?php foreach ( $donations as $d ): $donor = TB_Donations::get_donor( $d->donor_id ); ?>
            <tr>
                <td data-label="<?php esc_attr_e('Datum','club-manager'); ?>"><?php echo esc_html( date_i18n('d.m.Y', strtotime($d->donation_date)) ); ?></td>
                <td data-label="<?php esc_attr_e('Spender','club-manager'); ?>"><?php echo esc_html( TB_Donations::donor_label($donor) ); ?></td>
                <td data-label="<?php esc_attr_e('Betrag','club-manager'); ?>"><?php echo esc_html( number_format_i18n( (float)$d->amount, 2 ) ); ?> €</td>
                <td data-label="<?php esc_attr_e('Zahlungsart','club-manager'); ?>"><?php echo esc_html($d->payment_method ?: '—'); ?></td>
                <td data-label="<?php esc_attr_e('Zweck','club-manager'); ?>"><?php echo esc_html( $d->kind === 'goods' ? $d->item_description : ( $d->purpose ?: '—' ) ); ?><?php if ( $d->kind === 'goods' ): ?> <span style="background:#e0f2fe;color:#075985;border-radius:10px;padding:1px 8px;font-size:11px"><?php esc_html_e('Sachspende','club-manager'); ?></span><?php endif; ?><?php if ( $d->is_waiver ): ?> <span style="background:#ede9fe;color:#5b21b6;border-radius:10px;padding:1px 8px;font-size:11px" title="<?php esc_attr_e('Aufwandsspende durch Verzicht auf die Ehrenamtspauschale','club-manager'); ?>">Aufwandsverzicht</span><?php endif; ?></td>
                <td data-label="<?php esc_attr_e('Bestätigung','club-manager'); ?>"><?php echo $d->receipt_number ? '✅ ' . esc_html($d->receipt_number) : '<em>' . esc_html__('offen','club-manager') . '</em>'; ?></td>
                <td data-label="">
                    <?php if ( ! $d->receipt_id && ! $d->is_waiver ): ?>
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Spende wirklich löschen?','club-manager'); ?>')">
                        <?php wp_nonce_field('tb_delete_donation'); ?><input type="hidden" name="action" value="tb_delete_donation"><input type="hidden" name="id" value="<?php echo $d->id; ?>">
                        <button type="submit" class="button button-small button-link-delete">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

<?php elseif ( $tab === 'donors' ): ?>
    <?php $edit = ! empty($_GET['edit']) ? TB_Donations::get_donor( absint($_GET['edit']) ) : null; $members = TB_Members::get_list( ['status' => '', 'limit' => 9999] ); ?>
    <details style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:12px 18px;margin:16px 0" <?php echo ( $edit || ! $donors ) ? 'open' : ''; ?>>
        <summary style="cursor:pointer;font-weight:600"><?php echo $edit ? __('✏️ Spender bearbeiten','club-manager') : __('➕ Spender anlegen','club-manager'); ?></summary>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:10px">
            <?php wp_nonce_field('tb_save_donor'); ?><input type="hidden" name="action" value="tb_save_donor">
            <?php if ( $edit ): ?><input type="hidden" name="id" value="<?php echo $edit->id; ?>"><?php endif; ?>
            <table class="form-table" style="max-width:700px">
                <tr><th><?php _e('Mitglied (optional)','club-manager'); ?></th><td>
                    <select name="member_id"><option value="0"><?php _e('— Externer Spender —','club-manager'); ?></option>
                    <?php foreach ( $members as $m ): ?><option value="<?php echo $m->id; ?>" <?php selected( (int)($edit->member_id ?? 0), (int)$m->id ); ?>><?php echo esc_html( $m->last_name . ', ' . $m->first_name ); ?></option><?php endforeach; ?></select>
                    <p class="description"><?php _e('Bei Auswahl werden leere Felder unten aus der Mitgliederkartei übernommen.','club-manager'); ?></p></td></tr>
                <tr><th><?php _e('Organisation / Firma','club-manager'); ?></th><td><input type="text" name="organization" class="regular-text" value="<?php echo esc_attr($edit->organization ?? ''); ?>"></td></tr>
                <tr><th><?php _e('Vorname','club-manager'); ?></th><td><input type="text" name="first_name" class="regular-text" value="<?php echo esc_attr($edit->first_name ?? ''); ?>"></td></tr>
                <tr><th><?php _e('Nachname','club-manager'); ?></th><td><input type="text" name="last_name" class="regular-text" value="<?php echo esc_attr($edit->last_name ?? ''); ?>"></td></tr>
                <tr><th><?php _e('Straße','club-manager'); ?></th><td><input type="text" name="street" class="regular-text" value="<?php echo esc_attr($edit->street ?? ''); ?>"></td></tr>
                <tr><th><?php _e('PLZ / Ort','club-manager'); ?></th><td><input type="text" name="zip" style="width:90px" value="<?php echo esc_attr($edit->zip ?? ''); ?>"> <input type="text" name="city" value="<?php echo esc_attr($edit->city ?? ''); ?>"></td></tr>
                <tr><th><?php _e('E-Mail','club-manager'); ?></th><td><input type="email" name="email" class="regular-text" value="<?php echo esc_attr($edit->email ?? ''); ?>"></td></tr>
                <tr><th><?php _e('Notiz','club-manager'); ?></th><td><textarea name="notes" rows="2" class="regular-text"><?php echo esc_textarea($edit->notes ?? ''); ?></textarea></td></tr>
            </table>
            <p class="description"><?php _e('Die vollständige Anschrift (Straße, PLZ, Ort) ist Pflichtangabe der Zuwendungsbestätigung.','club-manager'); ?></p>
            <?php submit_button( $edit ? __('Änderungen speichern','club-manager') : __('Spender anlegen','club-manager') ); ?>
        </form>
    </details>
    <table class="widefat striped tb-responsive-table">
        <thead><tr><th><?php _e('Name','club-manager'); ?></th><th><?php _e('Anschrift','club-manager'); ?></th><th><?php _e('Mitglied','club-manager'); ?></th><th></th></tr></thead>
        <tbody>
        <?php if ( ! $donors ): ?><tr><td colspan="4"><?php _e('Noch keine Spender angelegt.','club-manager'); ?></td></tr><?php endif; ?>
        <?php foreach ( $donors as $d ): ?>
            <tr>
                <td data-label="<?php esc_attr_e('Name','club-manager'); ?>"><strong><?php echo esc_html( TB_Donations::donor_label($d) ); ?></strong></td>
                <td data-label="<?php esc_attr_e('Anschrift','club-manager'); ?>"><?php echo esc_html( trim( $d->street . ', ' . $d->zip . ' ' . $d->city, ', ' ) ) ?: '<span style="color:#b32d2e">' . esc_html__('unvollständig','club-manager') . '</span>'; ?></td>
                <td data-label="<?php esc_attr_e('Mitglied','club-manager'); ?>"><?php echo $d->member_id ? '✅' : '—'; ?></td>
                <td data-label="">
                    <a class="button button-small" href="<?php echo esc_url( admin_url('admin.php?page=tennis-donations&tab=donors&edit=' . $d->id) ); ?>"><?php _e('Bearbeiten','club-manager'); ?></a>
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Spender wirklich löschen?','club-manager'); ?>')">
                        <?php wp_nonce_field('tb_delete_donor'); ?><input type="hidden" name="action" value="tb_delete_donor"><input type="hidden" name="id" value="<?php echo $d->id; ?>">
                        <button type="submit" class="button button-small button-link-delete">🗑</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

<?php elseif ( $tab === 'agreements' ): ?>
    <?php
    $ag_year  = isset($_GET['year']) ? absint($_GET['year']) : 0;
    $agrs     = TB_Donations::get_agreements( $ag_year );
    $edit     = ! empty($_GET['edit']) ? TB_Donations::get_agreement( absint($_GET['edit']) ) : null;
    $max_p    = TB_Donations::max_pauschale();
    $statute  = TB_Donations::settings()['statute_ok'] === '1';
    ?>
    <div class="notice notice-info inline" style="max-width:900px"><p>
        <strong><?php _e('Ehrenamtspauschale (§ 3 Nr. 26a EStG) und Aufwandsspende','club-manager'); ?></strong><br>
        <?php printf( __('Ablauf: 1) Vereinbarung <u>vorab</u> schließen und unterschreiben lassen → 2) nach Erbringung/Fälligkeit Verzicht erklären lassen und hier erfassen → 3) es entsteht eine Aufwandsspende, für die unter „Bestätigungen“ die Zuwendungsbestätigung erstellt wird. Höchstbetrag laut Einstellung: %s € pro Person und Jahr.','club-manager'), number_format_i18n( $max_p, 2 ) ); ?>
    </p></div>
    <div style="background:#f6f6f6;border:1px solid #bbb;border-radius:6px;padding:10px 16px;margin:12px 0;max-width:900px;font-size:13px">
        <strong style="color:#b01c2e"><?php _e('Wichtige Hinweise für die Vereinsbuchführung & Steuerunterlagen','club-manager'); ?></strong>
        <ol style="margin:8px 0 0 18px">
            <li><strong><?php _e('Satzungsgrundlage:','club-manager'); ?></strong> <?php _e('Die Satzung darf die Gewährung von Aufwandsentschädigungen nicht ausschließen.','club-manager'); ?> <?php echo $statute ? '✅' : '<a href="' . esc_url( admin_url('admin.php?page=tennis-donations&tab=settings') ) . '"><strong style="color:#b32d2e">' . esc_html__('Noch nicht bestätigt – in den Einstellungen bestätigen','club-manager') . '</strong></a>'; ?></li>
            <li><strong><?php _e('Anforderungsprinzip (Vorab-Vereinbarung):','club-manager'); ?></strong> <?php _e('Teil 1 muss vor bzw. zu Beginn der Arbeitsaufnahme geschlossen werden (Rückwirkungsverbot).','club-manager'); ?></li>
            <li><strong><?php _e('Liquidität:','club-manager'); ?></strong> <?php _e('Der Verein muss zum Fälligkeitszeitpunkt liquide sein, um die Auszahlung rechnerisch durchführen zu können.','club-manager'); ?></li>
            <li><strong><?php _e('Aufbewahrung:','club-manager'); ?></strong> <?php _e('Das Dokument dient zusammen mit dem Vorstandsbeschluss als Pflichtbeleg für das Finanzamt zur ausgestellten Zuwendungsbestätigung.','club-manager'); ?></li>
        </ol>
    </div>

    <details style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:12px 18px;margin:16px 0" <?php echo ( $edit || ! $agrs ) ? 'open' : ''; ?>>
        <summary style="cursor:pointer;font-weight:600"><?php echo $edit ? __('✏️ Vereinbarung bearbeiten','club-manager') : __('➕ Vereinbarung anlegen','club-manager'); ?></summary>
        <?php if ( ! $donors ): ?>
            <p><?php printf( __('Bitte zuerst im Tab %s die Person anlegen (Mitglieder lassen sich verknüpfen).','club-manager'), '<a href="' . esc_url( admin_url('admin.php?page=tennis-donations&tab=donors') ) . '">Spender</a>' ); ?></p>
        <?php else: ?>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:10px">
            <?php wp_nonce_field('tb_save_agreement'); ?><input type="hidden" name="action" value="tb_save_agreement">
            <?php if ( $edit ): ?><input type="hidden" name="id" value="<?php echo $edit->id; ?>"><?php endif; ?>
            <table class="form-table" style="max-width:760px">
                <tr><th><?php _e('Beauftragte/r','club-manager'); ?></th><td><select name="donor_id" required><option value="">—</option>
                    <?php foreach ( $donors as $d ): ?><option value="<?php echo $d->id; ?>" <?php selected( (int)($edit->donor_id ?? 0), (int)$d->id ); ?>><?php echo esc_html( TB_Donations::donor_label($d) ); ?></option><?php endforeach; ?></select>
                    <p class="description"><?php _e('Die Anschrift der Person wird in der Vereinbarung verwendet.','club-manager'); ?></p></td></tr>
                <tr><th><?php _e('Kalenderjahr','club-manager'); ?></th><td><input type="number" name="year" min="2000" max="2100" value="<?php echo esc_attr($edit->year ?? current_time('Y')); ?>" style="width:90px" required></td></tr>
                <tr><th><?php _e('Ehrenamtliche Tätigkeit','club-manager'); ?></th><td><input type="text" name="activity" class="regular-text" value="<?php echo esc_attr($edit->activity ?? ''); ?>" placeholder="<?php esc_attr_e('z.B. Platzwart / Technischer Betreuer','club-manager'); ?>" required></td></tr>
                <tr><th><?php _e('Pauschale (€)','club-manager'); ?></th><td><input type="text" name="amount" inputmode="decimal" style="width:110px" value="<?php echo $edit ? esc_attr( number_format( (float)$edit->amount, 2, ',', '' ) ) : ''; ?>" required> <span class="description"><?php printf( __('max. %s €','club-manager'), number_format_i18n( $max_p, 2 ) ); ?></span></td></tr>
                <tr><th><?php _e('Beginn der Tätigkeit','club-manager'); ?></th><td><input type="date" name="work_start" value="<?php echo esc_attr($edit->work_start ?? ''); ?>"></td></tr>
                <tr><th><?php _e('Vereinbarung geschlossen am','club-manager'); ?></th><td><input type="date" name="agreement_date" value="<?php echo esc_attr($edit->agreement_date ?? ''); ?>"><p class="description"><?php _e('Datum der Unterschrift. Muss vor bzw. zu Beginn der Tätigkeit liegen.','club-manager'); ?></p></td></tr>
                <tr><th><?php _e('Vorstandsbeschluss vom','club-manager'); ?></th><td><input type="date" name="board_date" value="<?php echo esc_attr($edit->board_date ?? ''); ?>"></td></tr>
                <tr><th><?php _e('Notiz','club-manager'); ?></th><td><textarea name="notes" rows="2" class="regular-text"><?php echo esc_textarea($edit->notes ?? ''); ?></textarea></td></tr>
            </table>
            <?php submit_button( $edit ? __('Änderungen speichern','club-manager') : __('Vereinbarung anlegen','club-manager') ); ?>
        </form>
        <?php endif; ?>
    </details>

    <form method="get" style="margin-bottom:10px">
        <input type="hidden" name="page" value="tennis-donations"><input type="hidden" name="tab" value="agreements">
        <?php _e('Jahr:','club-manager'); ?> <select name="year" onchange="this.form.submit()">
            <option value="0" <?php selected($ag_year,0); ?>><?php _e('Alle','club-manager'); ?></option>
            <?php for ( $y = (int) current_time('Y') + 1; $y >= (int) current_time('Y') - 8; $y-- ): ?><option value="<?php echo $y; ?>" <?php selected($ag_year,$y); ?>><?php echo $y; ?></option><?php endfor; ?>
        </select>
    </form>

    <?php if ( ! $agrs ): ?><p><?php _e('Noch keine Vereinbarungen erfasst.','club-manager'); ?></p><?php endif; ?>
    <?php foreach ( $agrs as $a ):
        $warn = [];
        if ( ! $a->agreement_date ) $warn[] = __('Datum der Vereinbarung fehlt','club-manager');
        elseif ( $a->work_start && $a->agreement_date > $a->work_start ) $warn[] = __('Vereinbarung nach Beginn der Tätigkeit geschlossen (Rückwirkungsverbot!)','club-manager');
        if ( ! $a->board_date ) $warn[] = __('Vorstandsbeschluss nicht erfasst','club-manager');
    ?>
    <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:14px 18px;margin-bottom:12px;max-width:900px">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div><strong><?php echo esc_html( TB_Donations::donor_label($a) ); ?></strong> · <?php echo (int) $a->year; ?> · <?php echo esc_html($a->activity); ?></div>
            <div><strong><?php echo esc_html( number_format_i18n( (float)$a->amount, 2 ) ); ?> €</strong></div>
        </div>
        <div style="font-size:12px;color:#555;margin:4px 0 8px">
            <?php printf( __('Vereinbarung vom %s','club-manager'), $a->agreement_date ? esc_html( date_i18n('d.m.Y', strtotime($a->agreement_date)) ) : '—' ); ?>
            · <?php printf( __('Vorstandsbeschluss vom %s','club-manager'), $a->board_date ? esc_html( date_i18n('d.m.Y', strtotime($a->board_date)) ) : '—' ); ?>
            · <?php echo $a->waiver_date ? '<strong style="color:#5b21b6">' . sprintf( esc_html__('Verzicht %s € am %s','club-manager'), esc_html( number_format_i18n( (float)$a->waiver_amount, 2 ) ), esc_html( date_i18n('d.m.Y', strtotime($a->waiver_date)) ) ) . '</strong>' : esc_html__('kein Verzicht erklärt','club-manager'); ?>
        </div>
        <?php foreach ( $warn as $w ): ?><div style="color:#b32d2e;font-size:12px">⚠ <?php echo esc_html($w); ?></div><?php endforeach; ?>
        <div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;align-items:center">
            <a class="button button-small" target="_blank" href="<?php echo esc_url( $nonce_link( 'tb_view_agreement', ['id' => $a->id, 'part' => 'agreement'] ) ); ?>">📄 <?php _e('Vereinbarung drucken','club-manager'); ?></a>
            <a class="button button-small" target="_blank" href="<?php echo esc_url( $nonce_link( 'tb_view_agreement', ['id' => $a->id, 'part' => 'waiver'] ) ); ?>">📄 <?php _e('Verzichtserklärung drucken','club-manager'); ?></a>
            <a class="button button-small" href="<?php echo esc_url( admin_url('admin.php?page=tennis-donations&tab=agreements&edit=' . $a->id) ); ?>"><?php _e('Bearbeiten','club-manager'); ?></a>
            <?php if ( $a->waiver_date ): ?>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js(__('Verzicht zurücknehmen? Die erfasste Aufwandsspende wird entfernt.','club-manager')); ?>')">
                <?php wp_nonce_field('tb_withdraw_waiver'); ?><input type="hidden" name="action" value="tb_withdraw_waiver"><input type="hidden" name="id" value="<?php echo $a->id; ?>">
                <button type="submit" class="button button-small"><?php _e('Verzicht zurücknehmen','club-manager'); ?></button>
            </form>
            <?php else: ?>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Vereinbarung wirklich löschen?','club-manager'); ?>')">
                <?php wp_nonce_field('tb_delete_agreement'); ?><input type="hidden" name="action" value="tb_delete_agreement"><input type="hidden" name="id" value="<?php echo $a->id; ?>">
                <button type="submit" class="button button-small button-link-delete">🗑</button>
            </form>
            <?php endif; ?>
        </div>
        <?php if ( ! $a->waiver_date ): ?>
        <details style="margin-top:10px"><summary style="cursor:pointer;font-weight:600"><?php _e('Verzicht erfassen (Aufwandsspende)','club-manager'); ?></summary>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-top:10px">
                <?php wp_nonce_field('tb_record_waiver'); ?><input type="hidden" name="action" value="tb_record_waiver"><input type="hidden" name="id" value="<?php echo $a->id; ?>">
                <label><?php _e('Verzicht erklärt am','club-manager'); ?><br><input type="date" name="waiver_date" value="<?php echo esc_attr( current_time('Y-m-d') ); ?>" required></label>
                <label><?php _e('Verzichtsbetrag (€)','club-manager'); ?><br><input type="text" name="waiver_amount" inputmode="decimal" style="width:110px" value="<?php echo esc_attr( number_format( (float)$a->amount, 2, ',', '' ) ); ?>" required></label>
                <label style="max-width:360px"><input type="checkbox" name="liquid_ok" value="1" required> <?php _e('Der Verein war zum Fälligkeitszeitpunkt liquide und hätte den Betrag auszahlen können.','club-manager'); ?></label>
                <button type="submit" class="button button-primary"><?php _e('Verzicht erfassen','club-manager'); ?></button>
            </form>
            <p class="description"><?php _e('Die unterschriebene Verzichtserklärung (Teil 2) muss vorliegen. Danach erscheint die Aufwandsspende unter „Bestätigungen“.','club-manager'); ?></p>
        </details>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

<?php elseif ( $tab === 'receipts' ): ?>
    <?php $groups = TB_Donations::open_groups(); $receipts = TB_Donations::get_receipts(); $missing = TB_Donations::missing_settings(); ?>
    <?php if ( $missing ): ?>
    <div class="notice notice-warning inline"><p><?php printf( __('Für die Erstellung fehlen noch Angaben unter %s: %s','club-manager'), '<a href="' . esc_url( admin_url('admin.php?page=tennis-donations&tab=settings') ) . '">Einstellungen</a>', esc_html( implode(', ', $missing) ) ); ?></p></div>
    <?php endif; ?>

    <h3><?php _e('Noch nicht bestätigte Spenden','club-manager'); ?></h3>
    <table class="widefat striped tb-responsive-table" style="margin-bottom:24px">
        <thead><tr><th><?php _e('Spender','club-manager'); ?></th><th><?php _e('Jahr','club-manager'); ?></th><th><?php _e('Spenden','club-manager'); ?></th><th><?php _e('Summe','club-manager'); ?></th><th></th></tr></thead>
        <tbody>
        <?php if ( ! $groups ): ?><tr><td colspan="5"><?php _e('Alle erfassten Spenden sind bestätigt.','club-manager'); ?></td></tr><?php endif; ?>
        <?php foreach ( $groups as $g ): ?>
            <tr>
                <td data-label="<?php esc_attr_e('Spender','club-manager'); ?>"><?php echo esc_html( TB_Donations::donor_label($g) ); ?><?php if ( $g->kind === 'waiver' ): ?> <span style="background:#ede9fe;color:#5b21b6;border-radius:10px;padding:1px 8px;font-size:11px">Aufwandsverzicht</span><?php elseif ( $g->kind === 'goods' ): ?> <span style="background:#e0f2fe;color:#075985;border-radius:10px;padding:1px 8px;font-size:11px">Sachspende</span><?php endif; ?></td>
                <td data-label="<?php esc_attr_e('Jahr','club-manager'); ?>"><?php echo (int) $g->yr; ?></td>
                <td data-label="<?php esc_attr_e('Spenden','club-manager'); ?>"><?php echo (int) $g->cnt; ?></td>
                <td data-label="<?php esc_attr_e('Summe','club-manager'); ?>"><?php echo esc_html( number_format_i18n( (float)$g->total, 2 ) ); ?> €</td>
                <td data-label="">
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js(__('Bestätigung jetzt verbindlich erstellen? Es wird eine fortlaufende Nummer vergeben.','club-manager')); ?>')">
                        <?php wp_nonce_field('tb_issue_receipt'); ?><input type="hidden" name="action" value="tb_issue_receipt">
                        <input type="hidden" name="donor_id" value="<?php echo (int) $g->donor_id; ?>"><input type="hidden" name="year" value="<?php echo (int) $g->yr; ?>"><input type="hidden" name="donation_id" value="<?php echo (int) $g->waiver_donation_id; ?>">
                        <button type="submit" class="button button-primary button-small"><?php
                            if ( $g->kind === 'goods' ) esc_html_e('Einzelbestätigung (Sachzuwendung) erstellen','club-manager');
                            elseif ( $g->kind === 'waiver' ) esc_html_e('Einzelbestätigung (Aufwandsspende) erstellen','club-manager');
                            elseif ( (int) $g->cnt === 1 ) esc_html_e('Einzelbestätigung erstellen','club-manager');
                            else esc_html_e('Sammelbestätigung erstellen','club-manager'); ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3><?php _e('Ausgestellte Bestätigungen','club-manager'); ?></h3>
    <table class="widefat striped tb-responsive-table">
        <thead><tr><th><?php _e('Nr.','club-manager'); ?></th><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Spender','club-manager'); ?></th><th><?php _e('Art','club-manager'); ?></th><th><?php _e('Betrag','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th></th></tr></thead>
        <tbody>
        <?php if ( ! $receipts ): ?><tr><td colspan="7"><?php _e('Noch keine Bestätigungen ausgestellt.','club-manager'); ?></td></tr><?php endif; ?>
        <?php foreach ( $receipts as $r ): ?>
            <tr>
                <td data-label="<?php esc_attr_e('Nr.','club-manager'); ?>"><strong><?php echo esc_html($r->receipt_number); ?></strong></td>
                <td data-label="<?php esc_attr_e('Datum','club-manager'); ?>"><?php echo esc_html( date_i18n('d.m.Y', strtotime($r->issue_date)) ); ?></td>
                <td data-label="<?php esc_attr_e('Spender','club-manager'); ?>"><?php echo esc_html( TB_Donations::donor_label($r) ); ?></td>
                <td data-label="<?php esc_attr_e('Art','club-manager'); ?>"><?php echo $r->type === 'single' ? esc_html__('Einzel','club-manager') : esc_html__('Sammel','club-manager'); ?></td>
                <td data-label="<?php esc_attr_e('Betrag','club-manager'); ?>"><?php echo esc_html( number_format_i18n( (float)$r->total_amount, 2 ) ); ?> €</td>
                <td data-label="<?php esc_attr_e('Status','club-manager'); ?>"><?php echo $r->cancelled_at ? '<span style="color:#b32d2e">' . esc_html__('storniert','club-manager') . '</span>' : esc_html__('gültig','club-manager'); ?></td>
                <td data-label="">
                    <a class="button button-small" target="_blank" href="<?php echo esc_url( $nonce_link( 'tb_view_receipt', ['id' => $r->id] ) ); ?>">📄 <?php _e('Anzeigen / Drucken','club-manager'); ?></a>
                    <?php if ( ! $r->cancelled_at ): ?>
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js(__('Bestätigung stornieren? Die Spenden werden wieder offen; die Nummer bleibt als storniert erhalten.','club-manager')); ?>')">
                        <?php wp_nonce_field('tb_cancel_receipt'); ?><input type="hidden" name="action" value="tb_cancel_receipt"><input type="hidden" name="id" value="<?php echo $r->id; ?>">
                        <button type="submit" class="button button-small button-link-delete"><?php _e('Stornieren','club-manager'); ?></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="description" style="max-width:760px;margin-top:14px"><?php _e('Nur Geldspenden. Mitgliedsbeiträge sind in Sportvereinen steuerlich keine Spenden und dürfen nicht bestätigt werden. Der Verein muss eine Kopie jeder ausgestellten Bestätigung aufbewahren – sie bleibt hier unveränderlich gespeichert.','club-manager'); ?></p>

<?php else: ?>
    <?php $s = TB_Donations::settings(); ?>
    <p class="description" style="max-width:780px"><?php _e('Aufbau und Wortlaut der Zuwendungsbestätigung entsprechen den bisherigen Bescheinigungen des Vereins. Die Angaben aus dem Bescheid des Finanzamts erscheinen unverändert auf jeder Bestätigung und werden bei der Erstellung gespeichert (spätere Änderungen betreffen nur neue Bestätigungen). Stempel und Unterschrift ergänzt ihr wie bisher nach dem Ausdruck.','club-manager'); ?></p>
    <div style="background:#f0f6fc;border:1px solid #b6d4f0;border-radius:6px;padding:12px 16px;margin:14px 0;max-width:840px">
        <strong>👁 <?php _e('Muster-Vorschau zum Prüfen','club-manager'); ?></strong>
        <span class="description"> – <?php _e('zeigt die zuletzt gespeicherten Einstellungen mit Beispieldaten. Nichts wird gespeichert, keine Nummer vergeben; Bestätigungen tragen das Wasserzeichen „MUSTER“.','club-manager'); ?></span>
        <div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap">
            <?php foreach ( [ 'money' => 'Geldzuwendung', 'waiver' => 'Aufwandsspende', 'goods' => 'Sachzuwendung', 'collective' => 'Sammelbestätigung', 'agreement' => 'Vereinbarung (blanko)', 'waiver_form' => 'Verzichtserklärung (blanko)' ] as $pt => $pl ): ?>
            <a class="button" target="_blank" href="<?php echo esc_url( $nonce_link( 'tb_preview_document', [ 'type' => $pt ] ) ); ?>"><?php echo esc_html( $pl ); ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
        <?php wp_nonce_field('tb_save_donation_settings'); ?><input type="hidden" name="action" value="tb_save_donation_settings">
        <h3><?php _e('Verein (Briefkopf von Vereinbarung und Verzichtserklärung)','club-manager'); ?></h3>
        <table class="form-table" style="max-width:840px">
            <tr><th><?php _e('Name des Vereins','club-manager'); ?></th><td><input type="text" name="org_name" class="regular-text" value="<?php echo esc_attr($s['org_name']); ?>"></td></tr>
            <tr><th><?php _e('Straße','club-manager'); ?></th><td><input type="text" name="org_street" class="regular-text" value="<?php echo esc_attr($s['org_street']); ?>"></td></tr>
            <tr><th><?php _e('PLZ / Ort','club-manager'); ?></th><td><input type="text" name="org_zip_city" class="regular-text" value="<?php echo esc_attr($s['org_zip_city']); ?>" placeholder="12345 Musterstadt"></td></tr>
            <tr><th><?php _e('Logo','club-manager'); ?></th><td>
                <?php $logo_url = TB_Club::logo_url(); ?>
                <?php if ( $logo_url ): ?><img src="<?php echo esc_url($logo_url); ?>" alt="" style="max-height:60px;display:block;margin-bottom:6px"><?php endif; ?>
                <p class="description"><?php printf( esc_html__('Das Vereinslogo wird zentral für alle Ausdrucke gepflegt: %s. Es erscheint im Briefkopf von Vereinbarung und Verzichtserklärung sowie – wenn unten aktiviert – im Aussteller-Kasten der Zuwendungsbestätigung.','club-manager'), '<a href="' . esc_url( admin_url( 'admin.php?page=tennis-booking-settings' ) ) . '">' . esc_html__('Verwaltung → Einstellungen → Verein','club-manager') . '</a>' ); ?></p></td></tr>
            <tr><th><?php _e('Web / E-Mail','club-manager'); ?></th><td><input type="text" name="org_web" value="<?php echo esc_attr($s['org_web']); ?>" placeholder="www.verein.de"> <input type="email" name="org_email" value="<?php echo esc_attr($s['org_email']); ?>" placeholder="mail@verein.de"></td></tr>
        </table>

        <h3><?php _e('Aussteller-Kasten der Zuwendungsbestätigung','club-manager'); ?></h3>
        <table class="form-table" style="max-width:840px">
            <tr><th><?php _e('Name auf der Bestätigung','club-manager'); ?></th><td><input type="text" name="receipt_name" class="regular-text" value="<?php echo esc_attr($s['receipt_name']); ?>" placeholder="Tennisclub Beispielstadt e.V."><p class="description"><?php _e('Leer = Vereinsname von oben.','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('PLZ / Ort auf der Bestätigung','club-manager'); ?></th><td><input type="text" name="receipt_zip_city" value="<?php echo esc_attr($s['receipt_zip_city']); ?>" placeholder="69181 Leimen"><p class="description"><?php _e('Leer = PLZ/Ort von oben. Der Ort wird auch für „Ort, Datum“ bei der Unterschrift verwendet.','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('Logo','club-manager'); ?></th><td>
                <label style="display:block"><input type="checkbox" name="receipt_logo" value="1" <?php checked($s['receipt_logo'],'1'); ?>> <?php _e('Vereinslogo im Kasten anzeigen (sofern oben ein Logo gewählt ist)','club-manager'); ?></label>
                <p class="description"><?php _e('Der Kasten zeigt immer Name, Straße und PLZ/Ort (vollständige Anschrift der Einrichtung, Pflichtangabe). Mit Logo wirkt er wie ein Briefkopf.','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('Ort für die Unterschrift','club-manager'); ?></th><td><input type="text" name="place" value="<?php echo esc_attr($s['place']); ?>" placeholder="<?php esc_attr_e('leer = Ort aus PLZ/Ort','club-manager'); ?>"></td></tr>
        </table>

        <h3><?php _e('Gemeinnützigkeit (Angaben des Finanzamts)','club-manager'); ?></h3>
        <table class="form-table" style="max-width:840px">
            <tr><th><?php _e('Finanzamt','club-manager'); ?></th><td><input type="text" name="finanzamt" class="regular-text" value="<?php echo esc_attr($s['finanzamt']); ?>" placeholder="Heidelberg"></td></tr>
            <tr><th><?php _e('Steuernummer','club-manager'); ?></th><td><input type="text" name="steuer_nr" class="regular-text" value="<?php echo esc_attr($s['steuer_nr']); ?>"></td></tr>
            <tr><th><?php _e('Angekreuzte Variante','club-manager'); ?></th><td>
                <label style="display:block"><input type="radio" name="bescheid_type" value="bescheinigung" <?php checked($s['bescheid_type'],'bescheinigung'); ?>> <?php _e('„… durch Bescheinigung des Finanzamtes … für … als gemeinnützig anerkannt“ (wie bisher)','club-manager'); ?></label>
                <label style="display:block"><input type="radio" name="bescheid_type" value="freistellung" <?php checked($s['bescheid_type'],'freistellung'); ?>> <?php _e('„… nach dem letzten uns zugegangenen Freistellungsbescheid bzw. nach der Anlage zum Körperschaftsteuerbescheid …“','club-manager'); ?></label>
                <p class="description"><?php _e('Auf der Bestätigung stehen beide Varianten; die gewählte ist angekreuzt und ausgefüllt, die andere bleibt mit Auslassungslinien leer.','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('Datum des Bescheids','club-manager'); ?></th><td><input type="date" name="bescheid_date" value="<?php echo esc_attr($s['bescheid_date']); ?>"></td></tr>
            <tr><th><?php _e('Zeitraum der Anerkennung','club-manager'); ?></th><td><input type="text" name="bescheid_period" value="<?php echo esc_attr($s['bescheid_period']); ?>" placeholder="2022/2023/2024"><p class="description"><?php _e('Nur bei der Variante „Bescheinigung“ erforderlich.','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('Begünstigter Zweck','club-manager'); ?></th><td><input type="text" name="purpose" class="regular-text" value="<?php echo esc_attr($s['purpose']); ?>"><p class="description"><?php _e('Formulierung nach „Förderung …“, z.B. „des Sports“.','club-manager'); ?></p></td></tr>
        </table>

        <h3><?php _e('Texte','club-manager'); ?></h3>
        <table class="form-table" style="max-width:840px">
            <tr><th><?php _e('Text der angekreuzten Variante','club-manager'); ?></th><td><textarea name="text_bescheid" rows="4" class="large-text"><?php echo esc_textarea( $s['text_bescheid'] ?: TB_Donations::default_bescheid_text($s['bescheid_type']) ); ?></textarea>
                <p class="description"><?php _e('Platzhalter: {finanzamt} {steuer_nr} {bescheid_date} {bescheid_period} {zweck}. Unveränderter Standardtext folgt automatisch der gewählten Variante.','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('Verwendungsbestätigung','club-manager'); ?></th><td><textarea name="text_use" rows="2" class="large-text"><?php echo esc_textarea($s['text_use']); ?></textarea>
                <p class="description"><?php _e('Erscheint im Kasten über der Unterschrift (z.B. „… nur zur Förderung des Jugendsports verwendet wird.“).','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('Hinweis (Haftung)','club-manager'); ?></th><td><textarea name="text_liability" rows="4" class="large-text"><?php echo esc_textarea($s['text_liability']); ?></textarea></td></tr>
            <tr><th><?php _e('Hinweis (Gültigkeit)','club-manager'); ?></th><td><textarea name="text_validity" rows="3" class="large-text"><?php echo esc_textarea($s['text_validity']); ?></textarea></td></tr>
        </table>

        <h3><?php _e('Sachzuwendungen','club-manager'); ?></h3>
        <table class="form-table" style="max-width:840px">
            <tr><th><?php _e('Herkunft / Wertermittlung','club-manager'); ?></th><td>
                <label><input type="checkbox" name="goods_extra" value="1" <?php checked($s['goods_extra'],'1'); ?>> <?php _e('Angaben zu Herkunft und Wertermittlung auf der Sachzuwendungsbestätigung ausgeben','club-manager'); ?></label>
                <p class="description"><?php _e('Standard: aus (Layout wie euer bisheriges Muster). Das amtliche Muster für Sachzuwendungen sieht Aussagen zu Herkunft des Gegenstands und zu den Unterlagen der Wertermittlung vor – bitte mit dem Steuerberater klären, ob ihr sie ausgeben sollt. Die Texte unten sind Vorschläge und vor Einsatz mit dem amtlichen Muster abzugleichen.','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('Betriebsvermögen','club-manager'); ?></th><td><textarea name="text_origin_business" rows="2" class="large-text"><?php echo esc_textarea($s['text_origin_business']); ?></textarea></td></tr>
            <tr><th><?php _e('Privatvermögen','club-manager'); ?></th><td><textarea name="text_origin_private" rows="2" class="large-text"><?php echo esc_textarea($s['text_origin_private']); ?></textarea></td></tr>
            <tr><th><?php _e('Keine Angaben','club-manager'); ?></th><td><textarea name="text_origin_unknown" rows="2" class="large-text"><?php echo esc_textarea($s['text_origin_unknown']); ?></textarea></td></tr>
            <tr><th><?php _e('Unterlagen zur Wertermittlung','club-manager'); ?></th><td><textarea name="text_docs" rows="2" class="large-text"><?php echo esc_textarea($s['text_docs']); ?></textarea></td></tr>
        </table>

        <h3><?php _e('Ehrenamtspauschale','club-manager'); ?></h3>
        <table class="form-table" style="max-width:840px">
            <tr><th><?php _e('Höchstbetrag','club-manager'); ?></th><td>
                <label><?php _e('pro Person und Jahr:','club-manager'); ?> <input type="text" name="max_pauschale" inputmode="decimal" style="width:90px" value="<?php echo esc_attr( number_format( TB_Donations::max_pauschale(), 2, ',', '' ) ); ?>"> €</label>
                <p class="description"><?php _e('Gesetzlicher Höchstbetrag nach § 3 Nr. 26a EStG (laut eurem Formular 960 €) – bei Gesetzesänderung hier anpassen.','club-manager'); ?></p></td></tr>
            <tr><th><?php _e('Satzung','club-manager'); ?></th><td><label><input type="checkbox" name="statute_ok" value="1" <?php checked($s['statute_ok'],'1'); ?>> <?php _e('Die Satzung des Vereins schließt die Gewährung von Aufwandsentschädigungen nicht aus (bestätigt).','club-manager'); ?></label>
                <p class="description"><?php _e('Ohne diese Bestätigung kann kein Verzicht (Aufwandsspende) erfasst werden.','club-manager'); ?></p></td></tr>
        </table>
        <?php submit_button( __('Einstellungen speichern','club-manager') ); ?>
    </form>
    <script>
    jQuery(function ($) {
        let frame;
        $('#tb-logo-pick').on('click', function (e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) { alert('<?php echo esc_js(__('Die Mediathek konnte nicht geladen werden.','club-manager')); ?>'); return; }
            if (!frame) {
                frame = wp.media({ title: '<?php echo esc_js(__('Vereinslogo wählen','club-manager')); ?>', library: { type: 'image' }, multiple: false, button: { text: '<?php echo esc_js(__('Logo übernehmen','club-manager')); ?>' } });
                frame.on('select', function () {
                    const a = frame.state().get('selection').first().toJSON();
                    $('#tb-logo-id').val(a.id);
                    $('#tb-logo-img').attr('src', (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url).show();
                });
            }
            frame.open();
        });
        $('#tb-logo-clear').on('click', function () { $('#tb-logo-id').val(0); $('#tb-logo-img').hide().attr('src', ''); });
    });
    </script>
<?php endif; ?>
</div>
