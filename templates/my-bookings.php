<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="tb-wrap">
    <h3><?php _e('Meine Buchungen', 'club-manager'); ?></h3>
    <?php if ( empty($bookings) ): ?>
        <div class="tb-notice tb-notice--info">
            <?php _e('Du hast noch keine Buchungen.', 'club-manager'); ?>
        </div>
    <?php else: ?>
    <table class="tb-bookings-table">
        <thead>
            <tr>
                <th><?php _e('Platz', 'club-manager'); ?></th>
                <th><?php _e('Datum', 'club-manager'); ?></th>
                <th><?php _e('Zeit', 'club-manager'); ?></th>
                <th><?php _e('Preis', 'club-manager'); ?></th>
                <th><?php _e('Status', 'club-manager'); ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?php echo esc_html($b->court_name); ?></td>
                <td><?php echo date_i18n('d.m.Y', strtotime($b->booking_date)); ?></td>
                <td><?php echo esc_html( TB_Labels::time( $b->start_time ) . '–' . TB_Labels::time( $b->end_time ) ); ?></td>
                <td><?php echo number_format($b->total_price, 2, ',', '.'); ?> €</td>
                <td><span class="tb-badge tb-badge--<?php echo esc_attr($b->status); ?>"><?php echo esc_html(ucfirst($b->status)); ?></span></td>
                <td>
                    <?php if ( $b->status === 'confirmed' && strtotime($b->booking_date) >= strtotime('today') ): ?>
                    <button class="tb-btn tb-btn--ghost" style="font-size:12px;padding:5px 12px;"
                        onclick="if(confirm('Buchung wirklich stornieren?')) {
                            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                                method:'POST',
                                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                                body:'action=tb_cancel_booking&nonce=<?php echo wp_create_nonce('tb_nonce'); ?>&token=<?php echo esc_js($b->token); ?>'
                            }).then(r=>r.json()).then(d=>{ if(d.success) location.reload(); else alert(d.data.message); });
                        }">
                        <?php _e('Stornieren', 'club-manager'); ?>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
