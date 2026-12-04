<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
$rem_on = TB_Booking_Reminder::enabled();
$wl_on  = TB_Waitlist::enabled();
$badge  = fn( $on ) => '<span class="tb-badge ' . ( $on ? 'tb-badge--confirmed' : 'tb-badge--cancelled' ) . '" style="font-size:11px;vertical-align:middle">' . ( $on ? esc_html__('Aktiv','club-manager') : esc_html__('Ausgeschaltet','club-manager') ) . '</span>';
?>
<div class="wrap tb-admin">
<h1>🔔 <?php _e('Buchungs-Erinnerung & Warteliste', 'club-manager'); ?></h1>
<p class="description" style="max-width:780px"><?php _e('Beide Funktionen sind standardmäßig AUSGESCHALTET und senden/zeigen nichts, solange sie hier nicht aktiviert werden. Sie greifen erst, wenn Mitglieder oder Gäste über den Buchungskalender buchen.','club-manager'); ?></p>

<?php if ( ! empty($_GET['updated']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Einstellungen gespeichert.','club-manager'); ?></p></div><?php endif; ?>
<?php if ( ! empty($_GET['removed']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Eintrag von der Warteliste entfernt.','club-manager'); ?></p></div><?php endif; ?>
<?php if ( isset($_GET['checked']) ): ?><div class="notice notice-success is-dismissible"><p><?php printf( _n('Warteliste geprüft: %d Benachrichtigung gesendet.','Warteliste geprüft: %d Benachrichtigungen gesendet.', absint($_GET['checked']), 'club-manager'), absint($_GET['checked']) ); ?></p></div><?php endif; ?>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:780px;background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px">
    <?php wp_nonce_field('tb_save_booking_extras'); ?><input type="hidden" name="action" value="tb_save_booking_extras">

    <h2 style="margin-top:0">⏰ <?php _e('Buchungs-Erinnerung','club-manager'); ?> <?php echo $badge($rem_on); ?></h2>
    <p><label><input type="checkbox" name="reminder_enabled" value="1" <?php checked($rem_on); ?>> <strong><?php _e('Erinnerungs-E-Mail vor dem Termin senden','club-manager'); ?></strong></label></p>
    <p style="margin-left:22px"><?php _e('Etwa','club-manager'); ?> <input type="number" name="reminder_hours" min="1" max="168" style="width:70px" value="<?php echo TB_Booking_Reminder::hours(); ?>"> <?php _e('Stunden vor Beginn (stündliche Prüfung)','club-manager'); ?></p>
    <p style="margin-left:22px"><label><input type="checkbox" name="reminder_include_recurring" value="1" <?php checked(TB_Booking_Reminder::include_recurring()); ?>> <?php _e('auch für Termine aus wiederkehrenden Serien','club-manager'); ?></label><br>
        <span class="description"><?php _e('Standardmäßig nicht. Pro Buchung wird nur einmal erinnert; wer weniger als die eingestellte Zeit vor dem Termin bucht, bekommt keine Erinnerung. Die Mail enthält den Stornolink. Gesendet wird nur an bestätigte Buchungen mit E-Mail-Adresse.','club-manager'); ?></span></p>
    <hr>

    <h2>⏳ <?php _e('Warteliste','club-manager'); ?> <?php echo $badge($wl_on); ?></h2>
    <p><label><input type="checkbox" name="waitlist_enabled" value="1" <?php checked($wl_on); ?>> <strong><?php _e('Warteliste für belegte Zeitslots anbieten','club-manager'); ?></strong></label><br>
        <span class="description"><?php _e('Im Buchungskalender sind belegte Slots dann anklickbar („Belegt · Warteliste“). Wird ein Slot frei, bekommt der Erste auf der Liste eine E-Mail mit Link zur Buchung und Vorrang für die eingestellte Zeit; danach der Nächste. Es wird nie automatisch gebucht.','club-manager'); ?></span></p>
    <p style="margin-left:22px"><?php _e('Vorrang für den Benachrichtigten:','club-manager'); ?> <input type="number" name="waitlist_hold_hours" min="1" max="48" style="width:70px" value="<?php echo TB_Waitlist::hold_hours(); ?>"> <?php _e('Stunden','club-manager'); ?></p>
    <p style="margin-left:22px"><?php _e('Höchstens','club-manager'); ?> <input type="number" name="waitlist_max_per_email" min="1" max="20" style="width:70px" value="<?php echo TB_Waitlist::max_per_email(); ?>"> <?php _e('gleichzeitige Einträge je E-Mail-Adresse','club-manager'); ?></p>
    <p style="margin-left:22px"><label><?php _e('Link zur Buchungsseite (in der Benachrichtigung):','club-manager'); ?><br>
        <input type="url" name="waitlist_booking_url" class="regular-text" value="<?php echo esc_attr( TB_Database::get_setting('waitlist_booking_url','') ); ?>" placeholder="<?php echo esc_attr( home_url('/buchen/') ); ?>"></label><br>
        <span class="description"><?php _e('Leer = Startseite. Die Seite mit dem Buchungskalender hier eintragen.','club-manager'); ?></span></p>
    <?php submit_button( __('Speichern','club-manager') ); ?>
</form>

<?php if ( $wl_on ): $entries = TB_Waitlist::get_entries(); ?>
<h2 style="margin-top:28px"><?php _e('Aktuelle Warteliste','club-manager'); ?></h2>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-bottom:8px"><?php wp_nonce_field('tb_run_waitlist'); ?><input type="hidden" name="action" value="tb_run_waitlist"><button class="button">↻ <?php _e('Jetzt prüfen und benachrichtigen','club-manager'); ?></button> <span class="description"><?php _e('(läuft sonst stündlich und nach jeder Stornierung automatisch)','club-manager'); ?></span></form>
<table class="widefat striped" style="max-width:900px">
    <thead><tr><th><?php _e('Termin','club-manager'); ?></th><th><?php _e('Name','club-manager'); ?></th><th><?php _e('E-Mail','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th></th></tr></thead>
    <tbody>
    <?php if ( ! $entries ): ?><tr><td colspan="5"><?php _e('Niemand auf der Warteliste.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $entries as $e ): ?>
        <tr>
            <td><?php echo esc_html( ( $e->court_name ?: '—' ) . ' · ' . date_i18n( 'd.m.Y', strtotime($e->booking_date) ) . ' · ' . substr($e->start_time,0,5) . '–' . substr($e->end_time,0,5) ); ?></td>
            <td><?php echo esc_html($e->name); ?></td>
            <td><?php echo esc_html($e->email); ?></td>
            <td><?php echo $e->status === 'notified' ? '✉️ ' . esc_html__('benachrichtigt','club-manager') . ' (' . esc_html( date_i18n( 'd.m. H:i', strtotime($e->notified_at) ) ) . ')' : '⏳ ' . esc_html__('wartet','club-manager'); ?></td>
            <td><form method="post" action="<?php echo admin_url('admin-post.php'); ?>" onsubmit="return confirm('<?php esc_attr_e('Eintrag entfernen?','club-manager'); ?>')"><?php wp_nonce_field('tb_remove_waitlist_entry'); ?><input type="hidden" name="action" value="tb_remove_waitlist_entry"><input type="hidden" name="id" value="<?php echo (int) $e->id; ?>"><button class="button button-small button-link-delete">🗑</button></form></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="description"><?php _e('Einträge werden 30 Tage nach dem Termin automatisch gelöscht.','club-manager'); ?></p>
<?php endif; ?>
</div>
