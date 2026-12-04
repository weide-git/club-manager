<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="tb-wrap" id="tb-calendar-wrap"
     data-default-view="<?php echo esc_attr($default_view); ?>"
     data-allow-switch="<?php echo $allow_switch ? '1' : '0'; ?>"
     data-details-login="<?php echo $details_login ? '1' : '0'; ?>"
     data-is-logged-in="<?php echo $is_logged_in ? '1' : '0'; ?>"
     data-require-payment="<?php echo ( (bool)TB_Database::get_setting('require_payment',1) ) ? '1' : '0'; ?>">

    <!-- ── Toolbar: Wochennavigation + Ansicht-Umschalter ── -->
    <div class="tb-toolbar">

        <div class="tb-week-nav">
            <?php if ( $week_start > $today ) : ?>
                <a href="<?php echo esc_url( add_query_arg('tb_week', $prev_week) ); ?>" class="tb-btn tb-btn--ghost tb-nav-btn">
                    <span aria-hidden="true">←</span> <span class="tb-nav-label"><?php _e('Zurück', 'club-manager'); ?></span>
                </a>
            <?php else : ?>
                <span class="tb-btn tb-btn--disabled tb-nav-btn">← <span class="tb-nav-label"><?php _e('Zurück', 'club-manager'); ?></span></span>
            <?php endif; ?>

            <div class="tb-week-title-wrap">
                <span class="tb-week-title">
                    <?php echo date_i18n('d.m.', strtotime($week_start)); ?> –
                    <?php echo date_i18n('d.m.Y', strtotime($week_end)); ?>
                </span>
                <!-- Tages-Überschrift (nur in Tages- & Platzansicht sichtbar) -->
                <span class="tb-day-title" id="tb-day-title" hidden></span>
            </div>

            <?php if ( $next_week <= $max_date ) : ?>
                <a href="<?php echo esc_url( add_query_arg('tb_week', $next_week) ); ?>" class="tb-btn tb-btn--ghost tb-nav-btn">
                    <span class="tb-nav-label"><?php _e('Weiter', 'club-manager'); ?></span> <span aria-hidden="true">→</span>
                </a>
            <?php else : ?>
                <span class="tb-btn tb-btn--disabled tb-nav-btn"><span class="tb-nav-label"><?php _e('Weiter', 'club-manager'); ?></span> →</span>
            <?php endif; ?>
        </div>

        <?php if ( $allow_switch ) : ?>
        <div class="tb-view-switcher" role="group" aria-label="<?php esc_attr_e('Ansicht wählen', 'club-manager'); ?>">
            <button class="tb-view-btn" data-view="week"   title="<?php esc_attr_e('Wochenübersicht', 'club-manager'); ?>">
                <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true"><rect x="1" y="1" width="3" height="16" rx="1" fill="currentColor" opacity=".4"/><rect x="5" y="1" width="3" height="16" rx="1" fill="currentColor" opacity=".4"/><rect x="9" y="1" width="3" height="16" rx="1" fill="currentColor" opacity=".4"/><rect x="13" y="1" width="3" height="16" rx="1" fill="currentColor" opacity=".4"/></svg>
                <?php _e('Woche', 'club-manager'); ?>
            </button>
            <button class="tb-view-btn" data-view="day"    title="<?php esc_attr_e('Tagesansicht', 'club-manager'); ?>">
                <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true"><rect x="1" y="1" width="16" height="3" rx="1" fill="currentColor" opacity=".4"/><rect x="1" y="5" width="16" height="3" rx="1" fill="currentColor" opacity=".4"/><rect x="1" y="9" width="16" height="3" rx="1" fill="currentColor" opacity=".4"/><rect x="1" y="13" width="16" height="3" rx="1" fill="currentColor" opacity=".4"/></svg>
                <?php _e('Tag', 'club-manager'); ?>
            </button>
            <button class="tb-view-btn" data-view="mobile" title="<?php esc_attr_e('Platz wählen', 'club-manager'); ?>">
                <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true"><rect x="4" y="1" width="10" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/><rect x="7" y="14" width="4" height="1.5" rx=".75" fill="currentColor"/></svg>
                <?php _e('Platz', 'club-manager'); ?>
            </button>
        </div>
        <?php endif; ?>

    </div><!-- /.tb-toolbar -->

    <!-- ── Wochenansicht: 7 Day-Tabs ── -->
    <div class="tb-day-tabs" id="tb-day-tabs" role="tablist">
        <?php
        $day_names = [1=>'Mo',2=>'Di',3=>'Mi',4=>'Do',5=>'Fr',6=>'Sa',7=>'So'];
        for ($d = 0; $d < 7; $d++):
            $date     = date('Y-m-d', strtotime($week_start . " +{$d} days"));
            $day_num  = (int) date('N', strtotime($date));
            $is_today = ($date === $today);
            $is_past  = ($date < $today);
            $active   = ($date === $today || ($d === 0 && $today < $week_start)) ? ' tb-day-tab--active' : '';
        ?>
        <button class="tb-day-tab<?php echo $active . ($is_past ? ' tb-day-tab--past' : ''); ?>"
                role="tab" data-date="<?php echo esc_attr($date); ?>"
                <?php echo $is_past ? 'disabled' : ''; ?>>
            <span class="tb-day-tab__name"><?php echo $day_names[$day_num]; ?></span>
            <span class="tb-day-tab__date"><?php echo date_i18n('d.m.', strtotime($date)); ?></span>
            <?php if ($is_today): ?><span class="tb-day-tab__today"><?php _e('Heute','club-manager'); ?></span><?php endif; ?>
        </button>
        <?php endfor; ?>
    </div>

    <!-- ── Platz-Tabs (Mobile-Ansicht) ── -->
    <div class="tb-court-tabs" id="tb-court-tabs" role="tablist" hidden>
        <?php foreach ($courts as $i => $c) : ?>
        <button class="tb-court-tab<?php echo ($i===0) ? ' tb-court-tab--active' : ''; ?>"
                role="tab" data-court="<?php echo $c->id; ?>">
            <?php echo esc_html($c->name); ?>
            <?php if ($c->type === 'clubhouse'): ?><span class="tb-tag">🏠</span><?php endif; ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- ── Hauptgitter ── -->
    <div class="tb-grid" id="tb-grid">
        <!-- Header: Platz-Spalten (Wochen- und Tagesansicht) -->
        <div class="tb-grid__header" id="tb-grid-header">
            <div class="tb-grid__time-col"></div>
            <?php foreach ($courts as $c) : ?>
            <div class="tb-grid__court-col">
                <strong><?php echo esc_html($c->name); ?></strong>
                <span class="tb-court-price"><?php echo number_format($c->price_per_hour, 2, ',', '.'); ?> €/h</span>
            </div>
            <?php endforeach; ?>
        </div>
        <!-- Slots werden per JS geladen -->
        <div id="tb-slots-container">
            <div class="tb-slots-loading"><div class="tb-spinner"></div></div>
        </div>
    </div>

    <!-- ── Buchungs-Modal ── -->
    <div id="tb-modal" class="tb-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="tb-modal-title">
        <div class="tb-modal__backdrop"></div>
        <div class="tb-modal__box">
            <button class="tb-modal__close" aria-label="<?php _e('Schließen','club-manager'); ?>">✕</button>

            <!-- Login-Hinweis (wenn details_login = 1 und nicht eingeloggt) -->
            <?php if ( $details_login && ! $is_logged_in ) : ?>
            <div id="tb-login-hint">
                <div class="tb-success-icon" style="background:var(--tb-clay)">🔒</div>
                <h3 class="tb-modal__title"><?php _e('Anmeldung erforderlich', 'club-manager'); ?></h3>
                <p style="color:var(--tb-gray);margin:0 0 20px"><?php _e('Bitte melde dich an, um die Buchungsdetails zu sehen und zu buchen.', 'club-manager'); ?></p>
                <div class="tb-modal__summary" id="tb-modal-summary-login"></div>
                <div class="tb-modal__actions" style="margin-top:20px">
                    <button type="button" class="tb-btn tb-btn--ghost" id="tb-btn-cancel"><?php _e('Abbrechen','club-manager'); ?></button>
                    <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" class="tb-btn tb-btn--primary"><?php _e('Anmelden','club-manager'); ?></a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Buchungsformular -->
            <div id="tb-booking-form" <?php echo ($details_login && !$is_logged_in) ? 'hidden' : ''; ?>>
                <h3 class="tb-modal__title" id="tb-modal-title"><?php _e('Platz buchen','club-manager'); ?></h3>
                <div class="tb-modal__summary" id="tb-modal-summary"></div>

                <div id="tb-form-wrap">
                    <div class="tb-field">
                        <label for="tb-name"><?php _e('Name','club-manager'); ?> *</label>
                        <input type="text" id="tb-name" name="guest_name" required autocomplete="name"
                            value="<?php echo esc_attr( wp_get_current_user()->display_name ); ?>">
                    </div>
                    <div class="tb-field">
                        <label for="tb-email"><?php _e('E-Mail','club-manager'); ?> *</label>
                        <input type="email" id="tb-email" name="guest_email" required autocomplete="email"
                            value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
                    </div>
                    <div class="tb-field">
                        <label for="tb-phone"><?php _e('Telefon','club-manager'); ?></label>
                        <input type="tel" id="tb-phone" name="guest_phone" autocomplete="tel">
                    </div>
                    <div class="tb-field">
                        <label for="tb-notes"><?php _e('Anmerkungen','club-manager'); ?></label>
                        <textarea id="tb-notes" name="notes" rows="2" placeholder="<?php esc_attr_e('Optional…','club-manager'); ?>"></textarea>
                    </div>
                    <div class="tb-field tb-field--checkbox">
                        <label>
                            <input type="checkbox" id="tb-private-event" name="is_private_event" value="1">
                            <?php _e('Als private Feier kennzeichnen','club-manager'); ?>
                        </label>
                        <p class="tb-field__hint"><?php echo $type === 'clubhouse'
                            ? esc_html__('Im öffentlichen Kalender erscheint dann nur "Private Feier" statt deines Namens – für andere ist trotzdem sichtbar, dass das Clubhaus belegt ist.','club-manager')
                            : esc_html__('Im öffentlichen Kalender erscheint dann nur "Private Feier" statt deines Namens – für andere ist trotzdem sichtbar, dass der Platz belegt ist.','club-manager'); ?></p>
                    </div>

                    <div class="tb-modal__price" id="tb-price-display"></div>
                    <?php echo TB_Captcha::render(); ?>
                    <div class="tb-modal__error" id="tb-error" role="alert" hidden></div>

                    <div class="tb-modal__actions">
                        <button type="button" class="tb-btn tb-btn--ghost" id="tb-btn-cancel"><?php _e('Abbrechen','club-manager'); ?></button>
                        <button type="button" class="tb-btn tb-btn--primary" id="tb-btn-confirm">
                            <?php echo ( (bool)TB_Database::get_setting('require_payment',1) )
                                ? __('Weiter zur Zahlung','club-manager')
                                : __('Jetzt buchen','club-manager'); ?>
                        </button>
                    </div>
                </div>

                <div id="tb-success-wrap" hidden>
                    <div class="tb-success-icon">✓</div>
                    <p id="tb-success-msg"></p>
                    <button type="button" class="tb-btn tb-btn--primary tb-modal__close"><?php _e('Schließen','club-manager'); ?></button>
                </div>
            </div>

        </div>
    </div>

    <!-- Daten für JS -->
    <script>
    window.TB_COURTS       = <?php echo json_encode( array_map(fn($c) => ['id'=>(int)$c->id,'name'=>$c->name,'price'=>(float)$c->price_per_hour], $courts) ); ?>;
    window.TB_INITIAL_DATE = "<?php echo esc_js( $today >= $week_start && $today <= $week_end ? $today : $week_start ); ?>";
    window.TB_WEEK_START   = "<?php echo esc_js($week_start); ?>";
    window.TB_WEEK_END     = "<?php echo esc_js($week_end); ?>";
    window.TB_TODAY        = "<?php echo esc_js($today); ?>";
    </script>
</div>
