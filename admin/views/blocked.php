<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap tb-admin">
    <h1><?php _e('Sperrzeiten verwalten', 'club-manager'); ?></h1>
    <p><?php _e('Blockiere einzelne Zeitslots, ganze Tage oder wiederkehrende Sperren (z.B. für Turniere oder Wartungsarbeiten).', 'club-manager'); ?></p>

    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
        <?php wp_nonce_field('tb_block_slot'); ?>
        <input type="hidden" name="action" value="tb_block_slot">
        <table class="form-table">
            <tr>
                <th><?php _e('Plätze', 'club-manager'); ?></th>
                <td>
                    <div style="display:flex;flex-wrap:wrap;gap:6px 16px;padding:8px;background:#f9f9f9;border:1px solid #ddd;border-radius:4px;max-width:500px">
                        <label style="display:flex;align-items:center;gap:5px;width:100%;margin-bottom:4px;font-weight:600">
                            <input type="checkbox" id="tb-blk-all" name="all_courts" value="1" checked
                                onchange="document.querySelectorAll('.tb-blk-court').forEach(cb=>cb.checked=this.checked)">
                            <em><?php _e('Alle Plätze', 'club-manager'); ?></em>
                        </label>
                        <?php foreach ($courts as $c): ?>
                        <label style="display:flex;align-items:center;gap:5px;min-width:120px;font-size:13px">
                            <input type="checkbox" class="tb-blk-court" name="court_ids[]" value="<?php echo $c->id; ?>" checked
                                onchange="document.getElementById('tb-blk-all').checked=[...document.querySelectorAll('.tb-blk-court')].every(cb=>cb.checked)">
                            <?php echo esc_html($c->name); ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="description"><?php _e('Beliebig viele Plätze gleichzeitig wählbar. Sind alle abgehakt, gilt die Sperre für alle Plätze (auch später neu angelegte).', 'club-manager'); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php _e('Datum', 'club-manager'); ?></th>
                <td>
                    <input type="date" name="block_date" required value="<?php echo date('Y-m-d'); ?>">
                    <span style="margin:0 6px"><?php _e('bis', 'club-manager'); ?></span>
                    <input type="date" name="block_date_end">
                    <p class="description"><?php _e('"Bis" leer lassen für einen einzelnen Tag, sonst Zeitraum (beide Tage einschließlich).', 'club-manager'); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php _e('Von (leer = ganzer Tag)', 'club-manager'); ?></th>
                <td><input type="time" name="start_time"></td>
            </tr>
            <tr>
                <th><?php _e('Bis', 'club-manager'); ?></th>
                <td><input type="time" name="end_time"></td>
            </tr>
            <tr>
                <th><?php _e('Grund', 'club-manager'); ?></th>
                <td><input type="text" name="reason" class="regular-text" placeholder="z.B. Vereinsturnier"></td>
            </tr>
            <tr>
                <th><?php _e('Wiederkehrend', 'club-manager'); ?></th>
                <td>
                    <select name="recurring">
                        <option value="none"><?php _e('Nein', 'club-manager'); ?></option>
                        <option value="weekly"><?php _e('Wöchentlich', 'club-manager'); ?></option>
                        <option value="monthly"><?php _e('Monatlich', 'club-manager'); ?></option>
                    </select>
                </td>
            </tr>
        </table>
        <?php submit_button(__('Sperre hinzufügen', 'club-manager')); ?>
    </form>

    <hr>
    <h2><?php _e('Aktive Sperren', 'club-manager'); ?></h2>
    <?php if (empty($blocked)): ?>
        <p><?php _e('Keine Sperrzeiten vorhanden.', 'club-manager'); ?></p>
    <?php else: ?>
    <table class="widefat tb-responsive-table">
        <thead>
            <tr>
                <th><?php _e('Datum', 'club-manager'); ?></th>
                <th><?php _e('Zeit', 'club-manager'); ?></th>
                <th><?php _e('Platz', 'club-manager'); ?></th>
                <th><?php _e('Grund', 'club-manager'); ?></th>
                <th><?php _e('Wiederkehrend', 'club-manager'); ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($blocked as $b): ?>
            <tr>
                <td data-label="<?php esc_attr_e('Datum', 'club-manager'); ?>"><?php
                    echo date_i18n('d.m.Y', strtotime($b->block_date));
                    if ($b->date_end && $b->date_end !== $b->block_date) echo ' – ' . date_i18n('d.m.Y', strtotime($b->date_end));
                ?></td>
                <td data-label="<?php esc_attr_e('Zeit', 'club-manager'); ?>">
                    <?php if ($b->start_time && $b->end_time): ?>
                        <?php echo esc_html( TB_Labels::time( $b->start_time ) . '–' . TB_Labels::time( $b->end_time ) ); ?>
                    <?php else: ?>
                        <?php _e('Ganzer Tag', 'club-manager'); ?>
                    <?php endif; ?>
                </td>
                <td data-label="<?php esc_attr_e('Platz', 'club-manager'); ?>"><?php echo $b->court_name ? esc_html($b->court_name) : __('Alle', 'club-manager'); ?></td>
                <td data-label="<?php esc_attr_e('Grund', 'club-manager'); ?>"><?php echo esc_html($b->reason); ?></td>
                <td data-label="<?php esc_attr_e('Wiederkehrend', 'club-manager'); ?>"><?php echo esc_html(ucfirst($b->recurring)); ?></td>
                <td data-label="">
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Sperre wirklich löschen?', 'club-manager'); ?>')">
                        <?php wp_nonce_field('tb_delete_block'); ?>
                        <input type="hidden" name="action" value="tb_delete_block">
                        <input type="hidden" name="block_id" value="<?php echo (int) $b->id; ?>">
                        <button type="submit" class="button button-small button-link-delete">🗑 <?php _e('Löschen', 'club-manager'); ?></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
