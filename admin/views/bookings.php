<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap tb-admin">
    <h1><?php _e('Buchungen', 'club-manager'); ?>
        <?php
        $export_url = wp_nonce_url(
            admin_url('admin-post.php?action=tb_export_bookings&year='.date('Y')),
            'tb_export'
        );
        ?>
        <?php if ( TB_Roles::user_can('tb_manage_bookings') ): ?>
        <a href="#tb-new-booking" class="page-title-action tb-new-btn" data-target="tb-new-booking">＋ <?php _e('Neuer Termin','club-manager'); ?></a>
        <?php endif; ?>
        <a href="<?php echo esc_url($export_url); ?>" class="page-title-action">📥 CSV Export</a>
        <?php if ( TB_Roles::user_can('tb_manage_bookings') ): ?>
        <a href="<?php echo esc_url( wp_nonce_url( add_query_arg(['action'=>'tb_recalc_all_prices'], admin_url('admin-post.php')), 'tb_recalc_all_prices' ) ); ?>"
           class="page-title-action"
           onclick="return confirm('<?php echo esc_js(__('Preise ALLER (auch bereits vergangenen, nicht stornierten) Buchungen gemäß aktueller Preislogik neu berechnen? Löscht/erzeugt keine Buchungen, ändert nur die Beträge. Bereits als bezahlt markierte Buchungen bleiben unangetastet, außer der neue Preis ist 0.','club-manager')); ?>')">💶 <?php _e('Alle Preise neu berechnen','club-manager'); ?></a>
        <?php endif; ?>
    </h1>
    <?php if ( isset($_GET['recalculated']) ): ?>
    <div class="notice notice-success is-dismissible"><p><?php printf(__('%d Buchungen wurden preislich aktualisiert.','club-manager'), absint($_GET['recalculated'])); ?></p></div>
    <?php endif; ?>

    <?php if ( TB_Roles::user_can('tb_manage_bookings') ): ?>
    <!-- ── Einzeltermin anlegen ─────────────────────────────────── -->
    <details id="tb-new-booking" class="tb-new-form" style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px;margin-bottom:20px" <?php echo ( ! empty($_GET['error']) && isset($_GET['single']) ) || ! empty($_GET['new']) ? 'open' : ''; ?>>
        <summary style="cursor:pointer;font-weight:600;font-size:14px"><?php _e('➕ Einzeltermin anlegen (einmalig, Platz optional)','club-manager'); ?></summary>
        <p class="description" style="margin-top:10px"><?php _e('Für einmalige Termine wie z.B. eine Vereinsversammlung oder eine Turnier-Ankündigung – anders als bei "Wiederkehrende Buchungen" ohne Wiederholung, und der Platz muss nicht zwingend angegeben werden (dann erscheint der Termin im Kalender, ohne einen Platz zu blockieren).','club-manager'); ?></p>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:10px">
            <?php wp_nonce_field('tb_create_single_booking'); ?>
            <input type="hidden" name="action" value="tb_create_single_booking">
            <table class="form-table" style="margin:0">
                <tr>
                    <th><?php _e('Titel / Name','club-manager'); ?></th>
                    <td><input type="text" name="guest_name" class="regular-text" required placeholder="z.B. Vereinsversammlung"></td>
                </tr>
                <tr>
                    <th><?php _e('Platz','club-manager'); ?></th>
                    <td><select name="court_id">
                        <option value=""><?php _e('— kein Platz / nur Termin —','club-manager'); ?></option>
                        <?php foreach ($courts as $c): ?>
                        <option value="<?php echo $c->id; ?>"><?php echo esc_html($c->name); ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
                <tr>
                    <th><?php _e('Datum','club-manager'); ?></th>
                    <td><input type="date" name="booking_date" required value="<?php echo date('Y-m-d'); ?>"></td>
                </tr>
                <tr>
                    <th><?php _e('Uhrzeit','club-manager'); ?></th>
                    <td>
                        <input type="time" name="start_time" required value="09:00">
                        &nbsp;bis&nbsp;
                        <input type="time" name="end_time" required value="10:00">
                    </td>
                </tr>
                <tr>
                    <th><?php _e('Link','club-manager'); ?></th>
                    <td><input type="url" name="link_url" class="regular-text" placeholder="https://www.tennis.de/…">
                        <p class="description"><?php _e('Optional: erscheint im öffentlichen Kalender-Popup als Link.','club-manager'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e('Notizen','club-manager'); ?></th>
                    <td><textarea name="notes" rows="2" class="large-text"></textarea>
                        <p class="description"><?php _e('Nur intern sichtbar.','club-manager'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e('Privatveranstaltung','club-manager'); ?></th>
                    <td><label><input type="hidden" name="is_private_event" value="0">
                        <input type="checkbox" name="is_private_event" value="1">
                        <?php _e('Als private Feier kennzeichnen','club-manager'); ?></label>
                    </td>
                </tr>
            </table>
            <?php submit_button(__('Termin anlegen','club-manager'), 'primary', 'submit', false); ?>
        </form>
    </details>
    <?php endif; // tb_manage_bookings ?>

    <!-- Filters -->
    <form method="get" class="tb-filter-bar" style="flex-wrap:wrap;gap:10px;align-items:flex-start">
        <input type="hidden" name="page" value="tennis-booking">

        <input type="search" name="q" value="<?php echo esc_attr( $search ); ?>" placeholder="🔍 <?php esc_attr_e('Suchen: Name, E-Mail, Platz, Notiz …','club-manager'); ?>" style="min-width:270px;max-width:100%" aria-label="<?php esc_attr_e('Buchungen durchsuchen','club-manager'); ?>">

        <div style="display:flex;gap:8px;align-items:center">
            <input type="date" name="date_from" value="<?php echo esc_attr($date_from); ?>">
            <span>bis</span>
            <input type="date" name="date_to" value="<?php echo esc_attr($date_to); ?>">
        </div>

        <!-- Platz Multi-Checkbox -->
        <div style="background:#fff;border:1px solid #ddd;border-radius:4px;padding:6px 12px;display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center">
            <strong style="font-size:12px;color:#6b7280;margin-right:4px"><?php _e('Plätze:','club-manager'); ?></strong>
            <label style="font-size:13px;display:flex;align-items:center;gap:4px;cursor:pointer">
                <input type="checkbox" id="tb-court-all" onchange="
                    document.querySelectorAll('.tb-court-cb').forEach(cb => cb.checked = this.checked);
                " checked> <em><?php _e('Alle','club-manager'); ?></em>
            </label>
            <?php
            $selected_courts = isset($_GET['courts']) ? array_map('absint',(array)$_GET['courts']) : [];
            foreach ($courts as $c):
                $checked = empty($selected_courts) || in_array($c->id, $selected_courts, true);
            ?>
            <label style="font-size:13px;display:flex;align-items:center;gap:4px;cursor:pointer">
                <input type="checkbox" name="courts[]" value="<?php echo $c->id; ?>"
                    class="tb-court-cb"
                    <?php echo $checked ? 'checked' : ''; ?>
                    onchange="document.getElementById('tb-court-all').checked = [...document.querySelectorAll('.tb-court-cb')].every(cb=>cb.checked)">
                <span style="width:10px;height:10px;border-radius:50%;background:<?php echo esc_attr($c->color ?? '#2D6A3F'); ?>;display:inline-block"></span>
                <?php echo esc_html($c->name); ?>
            </label>
            <?php endforeach; ?>
        </div>

        <select name="status">
            <option value=""><?php _e('Alle Status', 'club-manager'); ?></option>
            <option value="confirmed" <?php selected($status,'confirmed'); ?>><?php _e('Bestätigt', 'club-manager'); ?></option>
            <option value="pending"   <?php selected($status,'pending'); ?>><?php _e('Ausstehend', 'club-manager'); ?></option>
            <option value="cancelled" <?php selected($status,'cancelled'); ?>><?php _e('Storniert', 'club-manager'); ?></option>
        </select>

        <button type="submit" class="button button-primary"><?php _e('Filtern', 'club-manager'); ?></button>
        <a href="<?php echo admin_url('admin.php?page=tennis-booking'); ?>" class="button"><?php _e('Zurücksetzen', 'club-manager'); ?></a>
    </form>

    <?php if ( isset($_GET['updated']) ): ?>
    <div class="notice notice-success is-dismissible"><p><?php _e('Buchung gespeichert.','club-manager'); ?></p></div>
    <?php endif; ?>
    <?php if ( isset($_GET['deleted']) ): ?>
    <div class="notice notice-success is-dismissible"><p><?php _e('Buchung gelöscht.','club-manager'); ?></p></div>
    <?php endif; ?>

    <?php if ( $edit_booking ): ?>
    <div style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:20px;margin-bottom:20px;max-width:700px">
        <h2 style="margin-top:0"><?php printf(__('Buchung #%d bearbeiten','club-manager'), $edit_booking->id); ?></h2>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('tb_update_booking'); ?>
            <input type="hidden" name="action" value="tb_update_booking">
            <input type="hidden" name="booking_id" value="<?php echo $edit_booking->id; ?>">
            <table class="form-table" style="margin:0">
                <tr>
                    <th><?php _e('Platz','club-manager'); ?></th>
                    <td><select name="court_id">
                        <option value="" <?php selected(empty($edit_booking->court_id)); ?>><?php _e('— kein Platz / nur Termin —','club-manager'); ?></option>
                        <?php foreach ($courts as $c): ?>
                        <option value="<?php echo $c->id; ?>" <?php selected($edit_booking->court_id, $c->id); ?>><?php echo esc_html($c->name); ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
                <tr>
                    <th><?php _e('Datum','club-manager'); ?></th>
                    <td><input type="date" name="booking_date" value="<?php echo esc_attr($edit_booking->booking_date); ?>" required></td>
                </tr>
                <tr>
                    <th><?php _e('Zeit','club-manager'); ?></th>
                    <td>
                        <input type="time" name="start_time" value="<?php echo esc_attr(substr($edit_booking->start_time,0,5)); ?>" required>
                        &nbsp;bis&nbsp;
                        <input type="time" name="end_time" value="<?php echo esc_attr(substr($edit_booking->end_time,0,5)); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th><?php _e('Name','club-manager'); ?></th>
                    <td><input type="text" name="guest_name" value="<?php echo esc_attr($edit_booking->guest_name); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><?php _e('E-Mail','club-manager'); ?></th>
                    <td><input type="email" name="guest_email" value="<?php echo esc_attr($edit_booking->guest_email); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><?php _e('Telefon','club-manager'); ?></th>
                    <td><input type="text" name="guest_phone" value="<?php echo esc_attr($edit_booking->guest_phone); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><?php _e('Link','club-manager'); ?></th>
                    <td><input type="url" name="link_url" class="regular-text" placeholder="https://www.tennis.de/…" value="<?php echo esc_attr($edit_booking->link_url ?? ''); ?>">
                        <p class="description"><?php _e('Optional: erscheint im öffentlichen Kalender-Popup als Link.','club-manager'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e('Preis (€)','club-manager'); ?></th>
                    <td><input type="text" name="price_override" inputmode="decimal" style="width:120px" value="<?php echo ! empty($edit_booking->price_manual) ? esc_attr( number_format( (float) $edit_booking->total_price, 2, ',', '' ) ) : ''; ?>" placeholder="<?php echo esc_attr( number_format( (float) $edit_booking->total_price, 2, ',', '' ) ); ?>">
                        <input type="text" name="price_reason" maxlength="120" class="regular-text" placeholder="<?php esc_attr_e('Grund, z. B. Nachlass Vorstand (optional)','club-manager'); ?>">
                        <p class="description"><?php echo ! empty($edit_booking->price_manual) ? esc_html__('Der Preis wurde von Hand festgelegt und wird nicht automatisch neu berechnet. Feld leeren = wieder automatisch (Tarif).','club-manager') : esc_html__('Leer lassen = automatisch nach Tarif (angezeigt im Feld). Einen Betrag eintragen, um z. B. einen Nachlass zu gewähren – 0 = kostenlos.','club-manager'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php _e('Notizen','club-manager'); ?></th>
                    <td><textarea name="notes" rows="2" class="large-text"><?php echo esc_textarea($edit_booking->notes); ?></textarea></td>
                </tr>
                <tr>
                    <th><?php _e('Status','club-manager'); ?></th>
                    <td><select name="status">
                        <?php foreach (['pending','confirmed','cancelled','refunded'] as $s): ?>
                        <option value="<?php echo $s; ?>" <?php selected($edit_booking->status, $s); ?>><?php echo esc_html( TB_Labels::status( $s ) ); ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
                <tr>
                    <th><?php _e('Privatveranstaltung','club-manager'); ?></th>
                    <td><label><input type="hidden" name="is_private_event" value="0">
                        <input type="checkbox" name="is_private_event" value="1" <?php checked($edit_booking->is_private_event ?? 0, 1); ?>>
                        <?php _e('Als private Feier kennzeichnen','club-manager'); ?></label>
                        <p class="description"><?php _e('Im öffentlichen Kalender erscheint dann nur "Private Feier" statt Name/Details.','club-manager'); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(__('Speichern','club-manager'), 'primary', 'submit', false); ?>
            <a href="<?php echo admin_url('admin.php?page=tennis-booking'); ?>" class="button"><?php _e('Abbrechen','club-manager'); ?></a>
        </form>
    </div>
    <?php endif; ?>

    <p><?php printf( _n('%d Buchung', '%d Buchungen', count($bookings), 'club-manager'), count($bookings) ); ?>
        <?php if ( $search !== '' ): ?> <?php printf( esc_html__('für „%s“','club-manager'), esc_html( $search ) ); ?>
            <?php if ( $date_from || $date_to ): ?> · <?php printf( esc_html__('im Zeitraum %1$s bis %2$s','club-manager'), esc_html( date_i18n( 'd.m.Y', strtotime( $date_from ?: 'now' ) ) ), esc_html( date_i18n( 'd.m.Y', strtotime( $date_to ?: 'now' ) ) ) ); ?>
            – <a href="<?php echo esc_url( add_query_arg( [ 'page' => 'tennis-booking', 'q' => $search, 'date_from' => '', 'date_to' => '' ], admin_url('admin.php') ) ); ?>"><?php _e('in allen Zeiträumen suchen','club-manager'); ?></a><?php endif; ?>
        <?php endif; ?></p>

    <?php if ( empty($bookings) ): ?>
        <p><?php _e('Keine Buchungen gefunden.', 'club-manager'); ?></p>
    <?php else: ?>
    <table class="widefat fixed striped tb-responsive-table">
        <thead>
            <tr>
                <th>ID</th>
                <th><?php _e('Platz', 'club-manager'); ?></th>
                <th><?php _e('Datum', 'club-manager'); ?></th>
                <th><?php _e('Zeit', 'club-manager'); ?></th>
                <th><?php _e('Name', 'club-manager'); ?></th>
                <th><?php _e('E-Mail', 'club-manager'); ?></th>
                <th><?php _e('Preis', 'club-manager'); ?></th>
                <th><?php _e('Status', 'club-manager'); ?></th>
                <th><?php _e('Zahlung', 'club-manager'); ?></th>
                <th><?php _e('Aktion', 'club-manager'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $b): ?>
            <tr>
                <td data-label="ID">#<?php echo $b->id; ?></td>
                <td data-label="<?php esc_attr_e('Platz', 'club-manager'); ?>"><?php echo $b->court_name ? esc_html($b->court_name) : '<em style="color:#9ca3af">— '.__('kein Platz','club-manager').' —</em>'; ?>
                    <?php if ($b->court_type === 'clubhouse'): ?>
                        <span class="tb-badge tb-badge--clubhouse">Clubhaus</span>
                    <?php endif; ?>
                    <?php if ( ! empty($b->is_private_event) ): ?>
                        <span class="tb-badge" style="background:#fce7f3;color:#9d174d" title="<?php esc_attr_e('Im öffentlichen Kalender wird nur „Private Feier“ ohne Name/Kontaktdaten angezeigt.','club-manager'); ?>">🔒 <?php _e('Private Feier','club-manager'); ?></span>
                    <?php endif; ?>
                </td>
                <td data-label="<?php esc_attr_e('Datum', 'club-manager'); ?>"><?php echo date_i18n('d.m.Y', strtotime($b->booking_date)); ?></td>
                <td data-label="<?php esc_attr_e('Zeit', 'club-manager'); ?>"><?php echo esc_html( TB_Labels::span( $b->start_time, $b->end_time ) ); ?></td>
                <td data-label="<?php esc_attr_e('Name', 'club-manager'); ?>"><?php echo esc_html($b->guest_name); ?></td>
                <td data-label="<?php esc_attr_e('E-Mail', 'club-manager'); ?>"><a href="mailto:<?php echo esc_attr($b->guest_email); ?>"><?php echo esc_html($b->guest_email); ?></a></td>
                <td data-label="<?php esc_attr_e('Preis', 'club-manager'); ?>"><?php echo number_format($b->total_price, 2, ',', '.'); ?> €<?php if ( ! empty($b->price_manual) ): ?> <span title="<?php esc_attr_e('Preis von Hand festgelegt','club-manager'); ?>">✎</span><?php endif; ?>
                    <?php // Wie kommt der Preis zustande? (z. B. Pauschale oder Stunden × Stundenpreis)
                    if ( (float) $b->total_price > 0 && ! empty( $b->court_id ) && ( $tb_c = TB_Courts::get( $b->court_id ) ) ):
                        if ( ( $tb_c->type ?? '' ) === 'clubhouse' ): ?><br><span class="description" style="font-size:11px"><?php _e('Pauschale private Feier','club-manager'); ?></span>
                        <?php else: ?><br><span class="description" style="font-size:11px"><?php echo esc_html( rtrim( rtrim( number_format( (float) $b->duration_hours, 2, ',', '' ), '0' ), ',' ) . ' Std. × ' . number_format( (float) $tb_c->price_per_hour, 2, ',', '.' ) . ' €' ); ?></span><?php endif;
                    endif; ?></td>
                <td data-label="<?php esc_attr_e('Status', 'club-manager'); ?>">
                    <span class="tb-status tb-status--<?php echo esc_attr($b->status); ?>">
                        <?php echo esc_html( TB_Labels::status( $b->status ) ); ?>
                    </span>
                </td>
                <td data-label="<?php esc_attr_e('Zahlung', 'club-manager'); ?>">
                    <span class="tb-payment tb-payment--<?php echo esc_attr($b->payment_status); ?>">
                        <?php echo esc_html( TB_Labels::status( $b->payment_status ) ); ?><?php [ $tb_pp ] = TB_Payments::ref( $b ); if ( $tb_pp && in_array( $b->payment_status, [ 'paid', 'free' ], true ) ): ?><br><span class="description" style="font-size:11px"><?php echo esc_html( [ 'stripe' => 'Stripe', 'paypal' => 'PayPal', 'mollie' => 'Mollie' ][ $tb_pp ] ?? $tb_pp ); ?></span><?php endif; ?>
                    </span>
                </td>
                <td data-label="<?php esc_attr_e('Aktion', 'club-manager'); ?>">
                    <?php if ( TB_Roles::user_can('tb_manage_bookings') ): ?>
                    <a href="<?php echo admin_url('admin.php?page=tennis-booking&edit='.$b->id); ?>" class="button button-small">✏️ <?php _e('Bearbeiten','club-manager'); ?></a>
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline">
                        <?php wp_nonce_field('tb_booking_status'); ?>
                        <input type="hidden" name="action" value="tb_update_booking_status">
                        <input type="hidden" name="booking_id" value="<?php echo $b->id; ?>">
                        <select name="status">
                            <?php foreach (['pending','confirmed','cancelled','refunded'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php selected($b->status ?? '', $s); ?>><?php echo esc_html( TB_Labels::status( $s ) ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="button button-small"><?php _e('Speichern', 'club-manager'); ?></button>
                    </form>
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"
                          onsubmit="return confirm('<?php echo esc_js( sprintf(__('"%s" endgültig löschen? Das kann nicht rückgängig gemacht werden.','club-manager'), $b->guest_name) ); ?>')">
                        <?php wp_nonce_field('tb_delete_booking'); ?>
                        <input type="hidden" name="action" value="tb_delete_booking">
                        <input type="hidden" name="booking_id" value="<?php echo $b->id; ?>">
                        <button type="submit" class="button button-small button-link-delete">🗑 <?php _e('Löschen','club-manager'); ?></button>
                    </form>
                    <?php else: ?>
                    <span style="color:#999;font-size:12px">🔒 <?php _e('Nur Ansicht','club-manager'); ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
