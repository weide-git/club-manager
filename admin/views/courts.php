<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap tb-admin">
    <h1><?php _e('Plätze & Clubhaus', 'club-manager'); ?></h1>

    <h2><?php _e('Neuen Platz / Clubhaus hinzufügen', 'club-manager'); ?></h2>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" class="tb-admin-form">
        <?php wp_nonce_field('tb_court'); ?>
        <input type="hidden" name="action" value="tb_save_court">
        <input type="hidden" name="court_id" value="0">
        <table class="form-table">
            <tr>
                <th><label for="court-name"><?php _e('Name', 'club-manager'); ?></label></th>
                <td><input type="text" id="court-name" name="name" class="regular-text" required placeholder="z.B. Platz 7"></td>
            </tr>
            <tr>
                <th><label><?php _e('Typ', 'club-manager'); ?></label></th>
                <td>
                    <select name="type" id="court-type">
                        <option value="court"><?php _e('Platz', 'club-manager'); ?></option>
                        <option value="clubhouse"><?php _e('Clubhaus', 'club-manager'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="court-price" id="court-price-label"><?php _e('Preis / Stunde (€)', 'club-manager'); ?></label></th>
                <td><input type="number" id="court-price" name="price_per_hour" step="0.50" min="0" value="8.00" class="small-text">
                    <p class="description" id="court-price-hint-court"><?php _e('Wird mit der Dauer der Buchung multipliziert (z. B. 1,5 Std. × 8,00 €).','club-manager'); ?></p>
                    <p class="description" id="court-price-hint-club" style="display:none"><?php _e('Pauschale je private Feier – unabhängig von der Dauer. Normale Nutzung (z. B. Versammlung) und Termine aus Serien bleiben kostenlos.','club-manager'); ?></p>
                    <script>(function(){var t=document.getElementById('court-type'),l=document.getElementById('court-price-label'),a=document.getElementById('court-price-hint-court'),b=document.getElementById('court-price-hint-club');function u(){var c=t.value==='clubhouse';l.textContent=c?<?php echo wp_json_encode( __('Pauschale je private Feier (€)','club-manager') ); ?>:<?php echo wp_json_encode( __('Preis / Stunde (€)','club-manager') ); ?>;a.style.display=c?'none':'';b.style.display=c?'':'none';}t.addEventListener('change',u);new MutationObserver(u).observe(t,{attributes:true});setInterval(function(){if(t.dataset.v!==t.value){t.dataset.v=t.value;u();}},400);})();</script></td>
            </tr>
            <tr>
                <th><label for="court-desc"><?php _e('Beschreibung', 'club-manager'); ?></label></th>
                <td><textarea id="court-desc" name="description" rows="3" class="large-text"></textarea></td>
            </tr>
            <tr>
                <th><label for="court-order"><?php _e('Reihenfolge', 'club-manager'); ?></label></th>
                <td><input type="number" id="court-order" name="sort_order" value="0" class="small-text"></td>
            </tr>
            <tr>
                <th><?php _e('Aktiv', 'club-manager'); ?></th>
                <td><input type="checkbox" name="is_active" value="1" checked></td>
            </tr>
        </table>
        <?php submit_button(__('Platz hinzufügen', 'club-manager')); ?>
    </form>

    <hr>
    <h2><?php _e('Vorhandene Plätze', 'club-manager'); ?></h2>
    <table class="widefat fixed">
        <thead>
            <tr>
                <th>ID</th>
                <th><?php _e('Name', 'club-manager'); ?></th>
                <th><?php _e('Typ', 'club-manager'); ?></th>
                <th><?php _e('Preis/Std.', 'club-manager'); ?></th>
                <th><?php _e('Aktiv', 'club-manager'); ?></th>
                <th><?php _e('Aktionen', 'club-manager'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($courts as $c): ?>
            <tr>
                <td><?php echo $c->id; ?></td>
                <td><?php echo esc_html($c->name); ?></td>
                <td><?php echo $c->type === 'clubhouse' ? '🏠 Clubhaus' : '🎾 Platz'; ?></td>
                <td><?php echo number_format($c->price_per_hour, 2, ',', '.'); ?> € <span class="description"><?php echo $c->type === 'clubhouse' ? esc_html__('je private Feier','club-manager') : esc_html__('je Stunde','club-manager'); ?></span>
                    <?php if ( $c->type !== 'clubhouse' && preg_match( '/club|vereinsheim|halle|raum|saal/i', $c->name ) ): ?><br><span style="color:#b45309;font-size:12px"><?php _e('Hinweis: als Tennisplatz angelegt – Preis wird je Stunde berechnet. Ist das ein Clubhaus, Typ auf „Clubhaus“ ändern.','club-manager'); ?></span><?php endif; ?></td>
                <td><?php echo $c->is_active ? '✔️' : '✖️'; ?></td>
                <td>
                    <button class="button button-small tb-edit-court" 
                        data-id="<?php echo $c->id; ?>"
                        data-name="<?php echo esc_attr($c->name); ?>"
                        data-type="<?php echo esc_attr($c->type); ?>"
                        data-price="<?php echo esc_attr($c->price_per_hour); ?>"
                        data-desc="<?php echo esc_attr($c->description); ?>"
                        data-order="<?php echo esc_attr($c->sort_order); ?>"
                        data-active="<?php echo $c->is_active; ?>">
                        <?php _e('Bearbeiten', 'club-manager'); ?>
                    </button>
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('Wirklich deaktivieren?')">
                        <?php wp_nonce_field('tb_delete_court'); ?>
                        <input type="hidden" name="action" value="tb_delete_court">
                        <input type="hidden" name="court_id" value="<?php echo $c->id; ?>">
                        <button type="submit" class="button button-small button-link-delete"><?php _e('Deaktivieren', 'club-manager'); ?></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
