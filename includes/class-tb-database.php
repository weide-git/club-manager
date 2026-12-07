<?php
/**
 * TB_Database – Datenbanktabellen, Settings, Cleanup-Cron
 * Kompatibel mit PHP 8.0+ und WordPress 6.0+
 *
 * dbDelta() Regeln (WICHTIG für korrekte Erstellung):
 * - Zwei Leerzeichen zwischen Feldname und Typ
 * - PRIMARY KEY muss alleine auf einer Zeile stehen
 * - Kein Semikolon am Ende der Feldliste
 * - UNIQUE INDEX statt UNIQUE KEY
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Database {

    public static function install() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // courts
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_court_types (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            icon VARCHAR(20) NOT NULL DEFAULT '🎾',
            color VARCHAR(7) NOT NULL DEFAULT '#2D6A3F',
            description TEXT,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_courts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            type VARCHAR(50) NOT NULL DEFAULT 'court',
            type_id INT UNSIGNED DEFAULT NULL,
            description TEXT,
            price_per_hour DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            price_per_day DECIMAL(10,2) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            show_in_calendar TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            color VARCHAR(7) NOT NULL DEFAULT '#2D6A3F',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_bookings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            court_id INT UNSIGNED DEFAULT NULL,
            user_id INT UNSIGNED DEFAULT NULL,
            member_id INT UNSIGNED DEFAULT NULL,
            guest_name VARCHAR(150) DEFAULT NULL,
            guest_email VARCHAR(200) DEFAULT NULL,
            guest_phone VARCHAR(50) DEFAULT NULL,
            booking_date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            duration_hours DECIMAL(4,2) NOT NULL DEFAULT 1.00,
            total_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            price_manual TINYINT(1) NOT NULL DEFAULT 0,
            status ENUM('pending','confirmed','cancelled','refunded') NOT NULL DEFAULT 'pending',
            payment_status ENUM('unpaid','paid','refunded','free') NOT NULL DEFAULT 'unpaid',
            is_recurring TINYINT(1) NOT NULL DEFAULT 0,
            recurring_id INT UNSIGNED DEFAULT NULL,
            is_private_event TINYINT(1) NOT NULL DEFAULT 0,
            link_url VARCHAR(255) DEFAULT NULL,
            stripe_session_id VARCHAR(255) DEFAULT NULL,
            stripe_payment_intent VARCHAR(255) DEFAULT NULL,
            notes TEXT,
            token VARCHAR(64) DEFAULT NULL,
            cancelled_by INT UNSIGNED DEFAULT NULL,
            cancelled_at DATETIME DEFAULT NULL,
            reminder_sent_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_date_court (booking_date, court_id),
            KEY idx_user (user_id),
            KEY idx_token (token)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_recurring (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            court_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED DEFAULT NULL,
            member_id INT UNSIGNED DEFAULT NULL,
            title VARCHAR(200) DEFAULT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            days_of_week VARCHAR(20) NOT NULL DEFAULT '1',
            date_start DATE NOT NULL,
            date_end DATE DEFAULT NULL,
            price_per_slot DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            notes TEXT,
            link_url VARCHAR(255) DEFAULT NULL,
            excluded_dates TEXT,
            event_type VARCHAR(20) DEFAULT NULL,
            hosting_fee_per_day DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            series_group VARCHAR(40) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_private_event TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_series_group (series_group)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_blocked_slots (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            court_id INT UNSIGNED DEFAULT NULL,
            block_date DATE NOT NULL,
            start_time TIME DEFAULT NULL,
            end_time TIME DEFAULT NULL,
            reason VARCHAR(255) DEFAULT NULL,
            recurring ENUM('none','weekly','monthly') NOT NULL DEFAULT 'none',
            date_end DATE DEFAULT NULL,
            block_group VARCHAR(40) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_date (block_date)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_members (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            wp_user_id INT UNSIGNED DEFAULT NULL,
            member_number VARCHAR(50) DEFAULT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(200) DEFAULT NULL,
            email2 VARCHAR(200) DEFAULT NULL,
            phone VARCHAR(50) DEFAULT NULL,
            mobile VARCHAR(50) DEFAULT NULL,
            street VARCHAR(200) DEFAULT NULL,
            zip VARCHAR(20) DEFAULT NULL,
            city VARCHAR(100) DEFAULT NULL,
            birthdate DATE DEFAULT NULL,
            gender ENUM('m','f','d','') DEFAULT '',
            entry_date DATE DEFAULT NULL,
            exit_date DATE DEFAULT NULL,
            cancellation_date DATE DEFAULT NULL,
            planned_exit_date DATE DEFAULT NULL,
            anonymized_at DATETIME DEFAULT NULL,
            entry_reason VARCHAR(200) DEFAULT NULL,
            exit_reason VARCHAR(200) DEFAULT NULL,
            membership_type VARCHAR(100) DEFAULT NULL,
            departments VARCHAR(100) DEFAULT NULL,
            status ENUM('active','inactive','pending','pending_approval') NOT NULL DEFAULT 'active',
            category_id INT UNSIGNED DEFAULT NULL,
            group_id INT UNSIGNED DEFAULT NULL,
            iban VARCHAR(400) DEFAULT NULL,
            bic VARCHAR(200) DEFAULT NULL,
            account_holder VARCHAR(400) DEFAULT NULL,
            sepa_mandate VARCHAR(200) DEFAULT NULL,
            sepa_signed DATE DEFAULT NULL,
            notes TEXT,
            family_group_id VARCHAR(40) DEFAULT NULL,
            paid_via_member_id INT UNSIGNED DEFAULT NULL,
            fee_override DECIMAL(10,2) DEFAULT NULL,
            fee_override_until SMALLINT UNSIGNED DEFAULT NULL,
            fee_override_reason VARCHAR(200) DEFAULT NULL,
            work_override DECIMAL(5,2) DEFAULT NULL,
            work_override_until SMALLINT UNSIGNED DEFAULT NULL,
            work_override_reason VARCHAR(200) DEFAULT NULL,
            approval_token VARCHAR(64) DEFAULT NULL,
            approval_requested_at DATETIME DEFAULT NULL,
            approved_by INT UNSIGNED DEFAULT NULL,
            approved_at DATETIME DEFAULT NULL,
            imported_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_family_group (family_group_id),
            KEY idx_paid_via (paid_via_member_id),
            KEY idx_approval_token (approval_token)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_member_categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            age_from TINYINT UNSIGNED DEFAULT NULL,
            age_to TINYINT UNSIGNED DEFAULT NULL,
            annual_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            dual_membership_fee_discount DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            dual_membership_hours_discount DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            work_hours_halve_age SMALLINT UNSIGNED DEFAULT NULL,
            work_hours_waive_age SMALLINT UNSIGNED DEFAULT NULL,
            PRIMARY KEY (id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_member_groups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            can_book TINYINT(1) NOT NULL DEFAULT 1,
            max_days_ahead INT NOT NULL DEFAULT 14,
            max_hours_per_day INT NOT NULL DEFAULT 3,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id)
        ) {$charset}" );

        // Zentral gepflegte Altersstufen für die Statistik (bisher fest im
        // Code verdrahtet). max_age = NULL bedeutet "und älter" (offene
        // oberste Stufe).
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_age_brackets (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            label VARCHAR(50) NOT NULL,
            min_age SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            max_age SMALLINT UNSIGNED DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_fee_records (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED NOT NULL,
            category_id INT UNSIGNED DEFAULT NULL,
            year YEAR NOT NULL,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            due_date DATE DEFAULT NULL,
            paid_date DATE DEFAULT NULL,
            paid_by INT UNSIGNED DEFAULT NULL,
            status ENUM('open','paid','waived','cancelled') NOT NULL DEFAULT 'open',
            payment_method ENUM('sepa','transfer','cash','other') DEFAULT 'sepa',
            notes TEXT,
            sepa_export_id INT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id),
            KEY idx_year (year),
            KEY idx_sepa_export (sepa_export_id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_work_hours (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED NOT NULL,
            date DATE NOT NULL,
            hours DECIMAL(4,2) NOT NULL DEFAULT 0.00,
            description VARCHAR(255) DEFAULT NULL,
            reference VARCHAR(100) DEFAULT NULL,
            confirmed_by INT UNSIGNED DEFAULT NULL,
            confirmed_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_work_requirements (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            category_id INT UNSIGNED DEFAULT NULL,
            year YEAR NOT NULL,
            required_hours DECIMAL(4,2) NOT NULL DEFAULT 0.00,
            penalty_per_hour DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (id)
        ) {$charset}" );

        // Archiv aller SEPA-Exports (Jahresbeitrag UND Arbeitsstunden getrennt
        // nachvollziehbar), damit sich prüfen lässt, ob ein Betrag bereits
        // über einen Export eingezogen wurde.
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_sepa_exports (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            type ENUM('beitrag','arbeitsstunden') NOT NULL,
            year YEAR NOT NULL,
            message_id VARCHAR(50) NOT NULL,
            record_count INT UNSIGNED NOT NULL DEFAULT 0,
            total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            exported_by BIGINT UNSIGNED DEFAULT NULL,
            exported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_type_year (type, year)
        ) {$charset}" );

        // Arbeitsstunden-Fälligkeiten, analog zu tb_fee_records – wird pro
        // Jahr aus tb_work_hours + tb_work_requirements generiert und ist die
        // Grundlage für den separaten Arbeitsstunden-SEPA-Export.
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_work_hours_dues (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED NOT NULL,
            year YEAR NOT NULL,
            missing_hours DECIMAL(4,2) NOT NULL DEFAULT 0.00,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            due_date DATE DEFAULT NULL,
            paid_date DATE DEFAULT NULL,
            status ENUM('open','paid','waived','cancelled') NOT NULL DEFAULT 'open',
            payment_method ENUM('sepa','transfer','cash','other') DEFAULT 'sepa',
            notes TEXT,
            sepa_export_id INT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id),
            KEY idx_year (year),
            KEY idx_sepa_export (sepa_export_id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_settings (
            setting_key VARCHAR(100) NOT NULL,
            setting_value LONGTEXT,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (setting_key)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_member_notes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED NOT NULL,
            type ENUM('note','entry_reason','exit_reason','report','document') NOT NULL DEFAULT 'note',
            title VARCHAR(200) DEFAULT NULL,
            content TEXT NOT NULL,
            is_private TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_reports (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(200) NOT NULL,
            category VARCHAR(100) DEFAULT NULL,
            content LONGTEXT NOT NULL,
            report_date DATE DEFAULT NULL,
            is_published TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_member_reasons (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            type ENUM('entry','exit') NOT NULL,
            reason VARCHAR(200) NOT NULL,
            PRIMARY KEY (id),
            KEY idx_type (type)
        ) {$charset}" );

        // Archiv aller eingegangenen Beitrittsanträge: speichert den kompletten,
        // unveränderten Formular-Snapshot als JSON – unabhängig davon, was später
        // beim Anlegen/Freigeben des Mitgliedsdatensatzes daraus gemacht wird.
        // Dient der Nachvollziehbarkeit, falls beim Übertrag mal Daten verloren
        // gehen oder ein Antrag falsch verarbeitet wurde.
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_join_submissions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED DEFAULT NULL,
            family_group_id VARCHAR(40) DEFAULT NULL,
            submission_type ENUM('main','family_member') NOT NULL DEFAULT 'main',
            first_name VARCHAR(100) DEFAULT NULL,
            last_name VARCHAR(100) DEFAULT NULL,
            email VARCHAR(200) DEFAULT NULL,
            raw_data LONGTEXT NOT NULL,
            ip_address VARCHAR(64) DEFAULT NULL,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id),
            KEY idx_family_group (family_group_id),
            KEY idx_submitted_at (submitted_at)
        ) {$charset}" );

        // Merkt sich Mitglieds-Gruppen, die ein Admin bewusst als "keine
        // Dubletten" markiert hat (z.B. Vater/Sohn oder Zwillinge mit
        // gleichem Namen). Diese Gruppen werden danach dauerhaft aus der
        // automatischen Dubletten-Erkennung ausgeblendet.
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_duplicate_ignores (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_ids VARCHAR(255) NOT NULL,
            ignored_by INT UNSIGNED DEFAULT NULL,
            ignored_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            note VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_member_ids (member_ids)
        ) {$charset}" );

        // E-Mail an Mitglieder: Kampagne (Betreff/Inhalt/Absender/Anhänge)
        // + einzelne Empfänger-Datensätze für Fortschritt/Fehler-Tracking
        // beim Batch-Versand.
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_email_campaigns (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            subject VARCHAR(255) NOT NULL,
            body LONGTEXT,
            from_name VARCHAR(190) DEFAULT NULL,
            from_email VARCHAR(190) DEFAULT NULL,
            reply_to VARCHAR(190) DEFAULT NULL,
            attachments TEXT,
            filter_desc VARCHAR(255) DEFAULT NULL,
            total_count INT UNSIGNED NOT NULL DEFAULT 0,
            status ENUM('draft','sending','completed') NOT NULL DEFAULT 'draft',
            created_by BIGINT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            completed_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_email_recipients (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            campaign_id INT UNSIGNED NOT NULL,
            member_id INT UNSIGNED DEFAULT NULL,
            email VARCHAR(190) NOT NULL,
            name VARCHAR(190) DEFAULT NULL,
            status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
            sent_at DATETIME DEFAULT NULL,
            error_message VARCHAR(255) DEFAULT NULL,
            vars TEXT DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_campaign (campaign_id),
            KEY idx_status (status)
        ) {$charset}" );

        // Jubiläums-/Geburtstags-Erinnerungsregeln: 'anniversary' (Mitgliedschaftsjubiläen,
        // 'years' = kommagetrennte Jahreszahlen wie "10,20,25") oder 'birthday'
        // (Geburtstage, 'category_ids' = kommagetrennte Kategorie-IDs, damit z.B.
        // Kinder/Jugendliche an einen anderen Empfänger gehen als Erwachsene).
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_reminder_rules (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            type ENUM('anniversary','birthday') NOT NULL,
            label VARCHAR(190) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            years VARCHAR(190) DEFAULT NULL,
            category_ids VARCHAR(190) DEFAULT NULL,
            days_before SMALLINT UNSIGNED NOT NULL DEFAULT 14,
            recipients VARCHAR(500) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_type (type)
        ) {$charset}" );

        // Inventar (siehe TB_Inventory): Gegenstände, Prüfungen/Wartung, Ausleihe
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_inventory_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            inv_no VARCHAR(30) NOT NULL DEFAULT '',
            name VARCHAR(150) NOT NULL,
            category VARCHAR(80) NOT NULL DEFAULT '',
            location VARCHAR(150) NOT NULL DEFAULT '',
            responsible_user_id BIGINT UNSIGNED DEFAULT NULL,
            responsible_name VARCHAR(120) NOT NULL DEFAULT '',
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            manufacturer VARCHAR(120) NOT NULL DEFAULT '',
            serial_no VARCHAR(80) NOT NULL DEFAULT '',
            purchase_date DATE DEFAULT NULL,
            purchase_price DECIMAL(10,2) DEFAULT NULL,
            current_value DECIMAL(10,2) DEFAULT NULL,
            supplier VARCHAR(150) NOT NULL DEFAULT '',
            warranty_until DATE DEFAULT NULL,
            insured TINYINT(1) NOT NULL DEFAULT 0,
            photo_id INT UNSIGNED DEFAULT NULL,
            inspection_interval_months SMALLINT UNSIGNED DEFAULT NULL,
            next_inspection DATE DEFAULT NULL,
            inspection_task VARCHAR(255) NOT NULL DEFAULT '',
            inspection_reminded_for DATE DEFAULT NULL,
            lendable TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            retired_at DATE DEFAULT NULL,
            retired_reason VARCHAR(255) NOT NULL DEFAULT '',
            notes TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_next (next_inspection)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_inventory_events (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            item_id INT UNSIGNED NOT NULL,
            type VARCHAR(20) NOT NULL DEFAULT 'note',
            event_date DATE NOT NULL,
            result VARCHAR(20) NOT NULL DEFAULT '',
            note TEXT DEFAULT NULL,
            cost DECIMAL(10,2) DEFAULT NULL,
            user_id BIGINT UNSIGNED DEFAULT NULL,
            photo_id INT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_item (item_id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_inventory_loans (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            item_id INT UNSIGNED NOT NULL,
            member_id INT UNSIGNED DEFAULT NULL,
            borrower_name VARCHAR(150) NOT NULL DEFAULT '',
            borrower_email VARCHAR(190) NOT NULL DEFAULT '',
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            lent_at DATE NOT NULL,
            due_at DATE DEFAULT NULL,
            returned_at DATE DEFAULT NULL,
            note VARCHAR(255) NOT NULL DEFAULT '',
            lent_by BIGINT UNSIGNED DEFAULT NULL,
            returned_by BIGINT UNSIGNED DEFAULT NULL,
            reminded_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_item (item_id),
            KEY idx_open (returned_at)
        ) {$charset}" );

        // Protokolle (siehe TB_Minutes): Sitzungen, Tagesordnung/Beschlüsse, Versionen nach Freigabe
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_minutes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            type VARCHAR(10) NOT NULL DEFAULT 'board',
            title VARCHAR(200) NOT NULL,
            meeting_date DATE NOT NULL,
            start_time TIME DEFAULT NULL,
            end_time TIME DEFAULT NULL,
            location VARCHAR(150) NOT NULL DEFAULT '',
            chair VARCHAR(120) NOT NULL DEFAULT '',
            recorder VARCHAR(120) NOT NULL DEFAULT '',
            present_count INT UNSIGNED DEFAULT NULL,
            entitled_count INT UNSIGNED DEFAULT NULL,
            guests_count INT UNSIGNED DEFAULT NULL,
            attendees TEXT DEFAULT NULL,
            attendee_ids TEXT DEFAULT NULL,
            quorum VARCHAR(5) NOT NULL DEFAULT '',
            quorum_note VARCHAR(255) NOT NULL DEFAULT '',
            content LONGTEXT DEFAULT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'draft',
            version SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            member_visible TINYINT(1) NOT NULL DEFAULT 0,
            source_file_id INT UNSIGNED DEFAULT NULL,
            released_at DATETIME DEFAULT NULL,
            released_by BIGINT UNSIGNED DEFAULT NULL,
            created_by BIGINT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_date (meeting_date),
            KEY idx_type (type, status)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_minutes_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            minutes_id INT UNSIGNED NOT NULL,
            position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            top_no VARCHAR(20) NOT NULL DEFAULT '',
            title VARCHAR(255) NOT NULL DEFAULT '',
            resolution TEXT DEFAULT NULL,
            votes_yes INT UNSIGNED DEFAULT NULL,
            votes_no INT UNSIGNED DEFAULT NULL,
            votes_abstain INT UNSIGNED DEFAULT NULL,
            result VARCHAR(12) NOT NULL DEFAULT '',
            PRIMARY KEY (id),
            KEY idx_minutes (minutes_id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_minutes_versions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            minutes_id INT UNSIGNED NOT NULL,
            version SMALLINT UNSIGNED NOT NULL,
            snapshot LONGTEXT NOT NULL,
            reason VARCHAR(255) NOT NULL DEFAULT '',
            changed_by BIGINT UNSIGNED DEFAULT NULL,
            changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_minutes (minutes_id)
        ) {$charset}" );

        // Abgeholte Mails zum Weiterleiten an Mitglieder (siehe TB_Inbox)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_inbox (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            folder VARCHAR(100) NOT NULL DEFAULT 'INBOX',
            uidvalidity BIGINT UNSIGNED NOT NULL DEFAULT 0,
            uid BIGINT UNSIGNED NOT NULL DEFAULT 0,
            message_id VARCHAR(255) NOT NULL DEFAULT '',
            from_name VARCHAR(190) NOT NULL DEFAULT '',
            from_email VARCHAR(190) NOT NULL DEFAULT '',
            subject VARCHAR(255) NOT NULL DEFAULT '',
            mail_date DATETIME DEFAULT NULL,
            body_html LONGTEXT DEFAULT NULL,
            body_text LONGTEXT DEFAULT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'new',
            campaign_id INT UNSIGNED DEFAULT NULL,
            fetched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            used_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_msg (folder, uidvalidity, uid),
            KEY idx_status (status)
        ) {$charset}" );

        // Vereinsdokumente (siehe TB_Documents): Satzung, Ordnungen … mit Fassungen
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_documents (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(190) NOT NULL,
            category VARCHAR(20) NOT NULL DEFAULT 'other',
            description VARCHAR(255) NOT NULL DEFAULT '',
            member_visible TINYINT(1) NOT NULL DEFAULT 0,
            is_public TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_document_versions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            document_id INT UNSIGNED NOT NULL,
            version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            status VARCHAR(10) NOT NULL DEFAULT 'draft',
            valid_from DATE DEFAULT NULL,
            content LONGTEXT DEFAULT NULL,
            file_id INT UNSIGNED DEFAULT NULL,
            minutes_item_id INT UNSIGNED DEFAULT NULL,
            change_note VARCHAR(255) NOT NULL DEFAULT '',
            created_by BIGINT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            released_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_doc (document_id, status)
        ) {$charset}" );

        // Mängelmeldungen (siehe TB_Defects)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_defects (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ref VARCHAR(20) NOT NULL DEFAULT '',
            title VARCHAR(150) NOT NULL,
            description TEXT DEFAULT NULL,
            location VARCHAR(150) NOT NULL DEFAULT '',
            item_id INT UNSIGNED DEFAULT NULL,
            priority VARCHAR(10) NOT NULL DEFAULT 'normal',
            status VARCHAR(20) NOT NULL DEFAULT 'new',
            source VARCHAR(10) NOT NULL DEFAULT 'backend',
            reporter_name VARCHAR(120) NOT NULL DEFAULT '',
            reporter_email VARCHAR(190) NOT NULL DEFAULT '',
            member_id INT UNSIGNED DEFAULT NULL,
            user_id BIGINT UNSIGNED DEFAULT NULL,
            assigned_user_id BIGINT UNSIGNED DEFAULT NULL,
            resolution TEXT DEFAULT NULL,
            resolved_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_item (item_id),
            KEY idx_member (member_id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_defect_notes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            defect_id INT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED DEFAULT NULL,
            user_name VARCHAR(120) NOT NULL DEFAULT '',
            note TEXT DEFAULT NULL,
            status_from VARCHAR(20) NOT NULL DEFAULT '',
            status_to VARCHAR(20) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_defect (defect_id)
        ) {$charset}" );

        // Zählerstände (siehe TB_Meters) und geschützte Fotos (siehe TB_Media)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_meters (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            type VARCHAR(20) NOT NULL DEFAULT 'other',
            unit VARCHAR(12) NOT NULL DEFAULT '',
            location VARCHAR(150) NOT NULL DEFAULT '',
            meter_number VARCHAR(60) NOT NULL DEFAULT '',
            price_per_unit DECIMAL(10,4) DEFAULT NULL,
            photo_required TINYINT(1) NOT NULL DEFAULT 0,
            allow_backwards TINYINT(1) NOT NULL DEFAULT 0,
            digits_int TINYINT UNSIGNED DEFAULT NULL,
            ignore_decimals TINYINT(1) NOT NULL DEFAULT 0,
            api_token VARCHAR(64) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            notes TEXT DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_meter_readings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            meter_id INT UNSIGNED NOT NULL,
            reading_date DATE NOT NULL,
            reading_value DECIMAL(14,3) NOT NULL,
            kind VARCHAR(10) NOT NULL DEFAULT 'regular',
            source VARCHAR(10) NOT NULL DEFAULT 'manual',
            photo_id INT UNSIGNED DEFAULT NULL,
            note VARCHAR(255) NOT NULL DEFAULT '',
            created_by BIGINT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_meter_date (meter_id, reading_date)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_media (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            owner_type VARCHAR(20) NOT NULL,
            owner_id INT UNSIGNED NOT NULL DEFAULT 0,
            file VARCHAR(190) NOT NULL,
            original_name VARCHAR(190) NOT NULL DEFAULT '',
            mime VARCHAR(100) NOT NULL DEFAULT '',
            label VARCHAR(60) NOT NULL DEFAULT '',
            size INT UNSIGNED NOT NULL DEFAULT 0,
            taken_at DATETIME DEFAULT NULL,
            taken_source VARCHAR(10) NOT NULL DEFAULT '',
            created_by BIGINT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_owner (owner_type, owner_id),
            KEY idx_created (created_at)
        ) {$charset}" );

        // Warteliste für belegte Zeitslots (siehe TB_Waitlist)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_waitlist (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            court_id INT UNSIGNED NOT NULL,
            booking_date DATE NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(200) NOT NULL,
            phone VARCHAR(50) DEFAULT NULL,
            user_id BIGINT UNSIGNED DEFAULT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'waiting',
            notified_at DATETIME DEFAULT NULL,
            token VARCHAR(40) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_slot (court_id, booking_date, start_time),
            KEY idx_status (status),
            KEY idx_token (token)
        ) {$charset}" );

        // Arbeitsstunden-Meldungen von der Webseite (ohne Anmeldung), warten auf Zuordnung und Bestätigung – siehe TB_Work_Reports
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_work_reports (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            first_name VARCHAR(60) NOT NULL,
            last_name VARCHAR(60) NOT NULL,
            work_date DATE NOT NULL,
            hours DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            description VARCHAR(200) DEFAULT NULL,
            batch VARCHAR(12) DEFAULT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'pending',
            member_id INT UNSIGNED DEFAULT NULL,
            decided_by BIGINT UNSIGNED DEFAULT NULL,
            decided_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status)
        ) {$charset}" );

        // Mitgliederbereich: Anträge der Mitglieder (Datenänderung, Arbeitsstunden-Selbstmeldung) – siehe TB_Portal
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_member_requests (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED NOT NULL,
            type VARCHAR(20) NOT NULL,
            payload LONGTEXT NOT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            decided_by BIGINT UNSIGNED DEFAULT NULL,
            decided_at DATETIME DEFAULT NULL,
            decision_note VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_status (status),
            KEY idx_member (member_id)
        ) {$charset}" );

        // Spenden / Zuwendungsbestätigungen (siehe TB_Donations)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_donors (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED DEFAULT NULL,
            organization VARCHAR(190) NOT NULL DEFAULT '',
            first_name VARCHAR(100) NOT NULL DEFAULT '',
            last_name VARCHAR(100) NOT NULL DEFAULT '',
            street VARCHAR(190) NOT NULL DEFAULT '',
            zip VARCHAR(20) NOT NULL DEFAULT '',
            city VARCHAR(100) NOT NULL DEFAULT '',
            email VARCHAR(190) NOT NULL DEFAULT '',
            notes TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_donations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            donor_id INT UNSIGNED NOT NULL,
            donation_date DATE NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_method VARCHAR(60) NOT NULL DEFAULT '',
            purpose VARCHAR(190) NOT NULL DEFAULT '',
            receipt_id INT UNSIGNED DEFAULT NULL,
            is_waiver TINYINT(1) NOT NULL DEFAULT 0,
            agreement_id INT UNSIGNED DEFAULT NULL,
            kind VARCHAR(10) NOT NULL DEFAULT 'money',
            item_description VARCHAR(255) NOT NULL DEFAULT '',
            item_origin VARCHAR(10) NOT NULL DEFAULT '',
            item_docs TINYINT(1) NOT NULL DEFAULT 0,
            created_by BIGINT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_donor (donor_id),
            KEY idx_date (donation_date),
            KEY idx_receipt (receipt_id)
        ) {$charset}" );
        // Ehrenamtspauschale (§ 3 Nr. 26a EStG): Vorab-Vereinbarung und Verzicht (Aufwandsspende)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_honorary_agreements (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            donor_id INT UNSIGNED NOT NULL,
            year SMALLINT UNSIGNED NOT NULL,
            activity VARCHAR(255) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            agreement_date DATE DEFAULT NULL,
            work_start DATE DEFAULT NULL,
            board_date DATE DEFAULT NULL,
            waiver_date DATE DEFAULT NULL,
            waiver_amount DECIMAL(10,2) DEFAULT NULL,
            donation_id INT UNSIGNED DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_donor_year (donor_id, year)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_donation_receipts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            receipt_number VARCHAR(20) NOT NULL,
            donor_id INT UNSIGNED NOT NULL,
            type ENUM('single','collective') NOT NULL DEFAULT 'single',
            issue_date DATE NOT NULL,
            period_from DATE DEFAULT NULL,
            period_to DATE DEFAULT NULL,
            total_amount DECIMAL(10,2) NOT NULL,
            snapshot LONGTEXT NOT NULL,
            created_by BIGINT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            cancelled_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY idx_number (receipt_number),
            KEY idx_donor (donor_id)
        ) {$charset}" );

        // Änderungsprotokoll (siehe TB_Audit)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_audit_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            user_id BIGINT UNSIGNED DEFAULT NULL,
            user_name VARCHAR(190) DEFAULT NULL,
            action VARCHAR(30) NOT NULL,
            object_type VARCHAR(30) NOT NULL,
            object_id BIGINT UNSIGNED DEFAULT NULL,
            object_label VARCHAR(190) DEFAULT NULL,
            details LONGTEXT DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_object (object_type, object_id),
            KEY idx_created (created_at)
        ) {$charset}" );

        // Verhindert Doppel-Versand: pro Regel+Mitglied+Jahr wird nur einmal
        // erinnert, selbst wenn der tägliche Cron mehrfach läuft oder nach
        // einem Ausfall nachholt.
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_reminder_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            rule_id INT UNSIGNED NOT NULL,
            member_id INT UNSIGNED NOT NULL,
            reminder_year SMALLINT UNSIGNED NOT NULL,
            sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_unique (rule_id, member_id, reminder_year)
        ) {$charset}" );

        // Kontoauszug-Import & Kassenbuch (Modul „bank“)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_bank_tx (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            source VARCHAR(10) NOT NULL DEFAULT 'bank',
            account_id INT UNSIGNED DEFAULT NULL,
            tx_date DATE NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            counterparty VARCHAR(190) NOT NULL DEFAULT '',
            iban VARCHAR(40) NOT NULL DEFAULT '',
            purpose TEXT,
            tx_hash CHAR(40) NOT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'new',
            match_type VARCHAR(12) NOT NULL DEFAULT '',
            match_ids VARCHAR(255) NOT NULL DEFAULT '',
            member_id INT UNSIGNED DEFAULT NULL,
            category_id INT UNSIGNED DEFAULT NULL,
            suggestion TEXT,
            note VARCHAR(255) NOT NULL DEFAULT '',
            created_by BIGINT UNSIGNED DEFAULT NULL,
            booked_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_hash (tx_hash),
            KEY idx_date (tx_date),
            KEY idx_status (status)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_bank_accounts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            kind VARCHAR(8) NOT NULL DEFAULT 'bank',
            iban VARCHAR(40) NOT NULL DEFAULT '',
            start_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            sort_order INT NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_bank_categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            kind VARCHAR(8) NOT NULL DEFAULT 'expense',
            sphere VARCHAR(10) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_bank_rules (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            match_iban VARCHAR(40) NOT NULL DEFAULT '',
            match_name VARCHAR(190) NOT NULL DEFAULT '',
            category_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_cash_audits (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            year SMALLINT UNSIGNED NOT NULL,
            auditors VARCHAR(255) NOT NULL DEFAULT '',
            audit_date DATE DEFAULT NULL,
            counted_cash DECIMAL(10,2) DEFAULT NULL,
            counted_bank DECIMAL(10,2) DEFAULT NULL,
            counted_paypal DECIMAL(10,2) DEFAULT NULL,
            counted TEXT,
            sample LONGTEXT,
            findings TEXT,
            result VARCHAR(10) NOT NULL DEFAULT '',
            status VARCHAR(8) NOT NULL DEFAULT 'draft',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_year (year)
        ) {$charset}" );

        // Veranstaltungen (Modul „events“): Termine und Teilnehmer
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_events (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            event_date DATE NOT NULL,
            start_time TIME DEFAULT NULL,
            location VARCHAR(200) DEFAULT NULL,
            max_participants SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            max_party TINYINT UNSIGNED NOT NULL DEFAULT 0,
            fee DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            fee_billing TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(8) NOT NULL DEFAULT 'active',
            token VARCHAR(32) NOT NULL,
            public_on TINYINT(1) NOT NULL DEFAULT 0,
            public_guests TINYINT(1) NOT NULL DEFAULT 0,
            allow_cancel TINYINT(1) NOT NULL DEFAULT 1,
            signup_until DATE DEFAULT NULL,
            remind_days VARCHAR(20) NOT NULL DEFAULT '',
            remind_note VARCHAR(255) DEFAULT NULL,
            bring_on TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_token (token),
            KEY idx_date (event_date)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_event_part (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id INT UNSIGNED NOT NULL,
            member_id INT UNSIGNED DEFAULT NULL,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(200) DEFAULT NULL,
            persons TINYINT UNSIGNED NOT NULL DEFAULT 1,
            status VARCHAR(10) NOT NULL DEFAULT 'invited',
            token VARCHAR(32) NOT NULL,
            note VARCHAR(255) DEFAULT NULL,
            fee_amount DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            fee_status VARCHAR(6) NOT NULL DEFAULT '',
            fee_paid_date DATE DEFAULT NULL,
            attended TINYINT NOT NULL DEFAULT 0,
            queue VARCHAR(8) NOT NULL DEFAULT '',
            reminded VARCHAR(30) NOT NULL DEFAULT '',
            wait_since DATETIME DEFAULT NULL,
            answered_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_token (token),
            KEY idx_event (event_id),
            KEY idx_member (member_id),
            KEY idx_queue (queue)
        ) {$charset}" );

        // Getränke & Verzehr (Modul „tab“): Artikel, Verzehr, Monatsrechnungen, PINs
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_tab_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            price DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            guest_price DECIMAL(8,2) DEFAULT NULL,
            sort_order SMALLINT NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_tab_invoices (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED NOT NULL,
            period CHAR(7) NOT NULL,
            amount DECIMAL(9,2) NOT NULL DEFAULT 0.00,
            status VARCHAR(8) NOT NULL DEFAULT 'open',
            sent_at DATETIME DEFAULT NULL,
            paid_date DATE DEFAULT NULL,
            paid_via VARCHAR(12) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id),
            KEY idx_status (status)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_tab_entries (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED DEFAULT NULL,
            guest_name VARCHAR(80) DEFAULT NULL,
            item_id INT UNSIGNED DEFAULT NULL,
            item_name VARCHAR(120) NOT NULL,
            qty SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            unit_price DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            amount DECIMAL(9,2) NOT NULL DEFAULT 0.00,
            settled VARCHAR(6) NOT NULL DEFAULT '',
            source VARCHAR(8) NOT NULL DEFAULT 'kiosk',
            undo_token VARCHAR(16) DEFAULT NULL,
            invoice_id INT UNSIGNED DEFAULT NULL,
            voided TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id),
            KEY idx_invoice (invoice_id),
            KEY idx_created (created_at),
            KEY idx_undo (undo_token)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_tab_pins (
            member_id INT UNSIGNED NOT NULL,
            pin_hash VARCHAR(255) NOT NULL,
            PRIMARY KEY (member_id)
        ) {$charset}" );

        // Dienstpläne (Modul „shifts“): Pläne, Dienste, Eintragungen
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_shift_plans (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            token VARCHAR(32) NOT NULL,
            status VARCHAR(8) NOT NULL DEFAULT 'open',
            signup_until DATETIME DEFAULT NULL,
            show_names VARCHAR(6) NOT NULL DEFAULT 'short',
            send_mail TINYINT(1) NOT NULL DEFAULT 1,
            ask_phone TINYINT(1) NOT NULL DEFAULT 0,
            allow_cancel TINYINT(1) NOT NULL DEFAULT 0,
            cancel_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            cancel_info VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_token (token)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_shift_slots (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            plan_id INT UNSIGNED NOT NULL,
            title VARCHAR(200) NOT NULL,
            slot_date DATE NOT NULL,
            start_time TIME DEFAULT NULL,
            end_time TIME DEFAULT NULL,
            needed SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            hours DECIMAL(4,2) NOT NULL DEFAULT 0.00,
            note VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_plan (plan_id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_shift_signups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            plan_id INT UNSIGNED NOT NULL,
            slot_id INT UNSIGNED NOT NULL,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(200) DEFAULT NULL,
            phone VARCHAR(50) DEFAULT NULL,
            note VARCHAR(255) DEFAULT NULL,
            member_id INT UNSIGNED DEFAULT NULL,
            match_kind VARCHAR(8) NOT NULL DEFAULT '',
            status VARCHAR(10) NOT NULL DEFAULT 'signed',
            work_hours_id INT UNSIGNED DEFAULT NULL,
            cancel_token VARCHAR(32) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_plan (plan_id),
            KEY idx_slot (slot_id),
            KEY idx_member (member_id),
            KEY idx_cancel (cancel_token)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_budget_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            year SMALLINT UNSIGNED NOT NULL,
            title VARCHAR(160) NOT NULL,
            kind VARCHAR(8) NOT NULL DEFAULT 'expense',
            category_id INT UNSIGNED DEFAULT NULL,
            sphere VARCHAR(10) NOT NULL DEFAULT '',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            status VARCHAR(10) NOT NULL DEFAULT 'planned',
            due_date DATE DEFAULT NULL,
            note TEXT,
            event_id INT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_year (year),
            KEY idx_event (event_id)
        ) {$charset}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_budget_links (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            item_id INT UNSIGNED NOT NULL,
            tx_id INT UNSIGNED NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            PRIMARY KEY (id),
            KEY idx_item (item_id),
            KEY idx_tx (tx_id)
        ) {$charset}" );

        // Auszahlungen / SEPA-Überweisung (Modul „payouts“, optional); fremde IBANs verschlüsselt
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_payouts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED NULL,
            payee_name VARCHAR(140) NOT NULL DEFAULT '',
            iban TEXT NULL,
            bic VARCHAR(11) NOT NULL DEFAULT '',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            purpose VARCHAR(140) NOT NULL DEFAULT '',
            status VARCHAR(10) NOT NULL DEFAULT 'open',
            batch_id VARCHAR(40) NOT NULL DEFAULT '',
            exported_at DATETIME NULL,
            created_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_status (status)
        ) {$charset}" );

        // Aufgabenliste (Modul „tasks“, optional)
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_tasks (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(200) NOT NULL,
            note TEXT NULL,
            due_date DATE NULL,
            assignee VARCHAR(120) NOT NULL DEFAULT '',
            status VARCHAR(10) NOT NULL DEFAULT 'open',
            done_by VARCHAR(120) NOT NULL DEFAULT '',
            done_at DATETIME NULL,
            created_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_status (status, due_date)
        ) {$charset}" );

        self::insert_default_data();
        self::run_migrations();
        update_option( 'tb_db_version', TB_VERSION );

        if ( ! wp_next_scheduled('tb_cleanup_cron') ) {
            wp_schedule_event( time(), 'daily', 'tb_cleanup_cron' );
        }
        if ( ! wp_next_scheduled('tb_reminder_cron') ) {
            wp_schedule_event( time(), 'daily', 'tb_reminder_cron' );
        }
        if ( ! wp_next_scheduled('tb_booking_hourly_cron') ) {
            wp_schedule_event( time(), 'hourly', 'tb_booking_hourly_cron' );
        }
    }

    // ── Default-Daten ─────────────────────────────────────────────

    private static function insert_default_data() {
        global $wpdb;

        // Nur einfügen wenn Tabellen noch leer sind
        if ( $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tb_courts") > 0 ) return;

        // Court types
        $types = [
            ['name'=>'Platz',  'icon'=>'🎾', 'color'=>'#2D6A3F', 'sort_order'=>1],
            ['name'=>'Clubhaus',     'icon'=>'🏠', 'color'=>'#C17A3F', 'sort_order'=>2],
            ['name'=>'Trainingsraum','icon'=>'🏋️', 'color'=>'#1D4ED8', 'sort_order'=>3],
        ];
        foreach ( $types as $t ) {
            $wpdb->insert( $wpdb->prefix . 'tb_court_types', $t );
        }

        // Courts
        for ( $i = 1; $i <= 4; $i++ ) {
            $wpdb->insert( $wpdb->prefix . 'tb_courts', [
                'name'           => "Platz $i",
                'type'           => 'court',
                'type_id'        => 1,
                'price_per_hour' => 8.00,
                'sort_order'     => $i,
                'color'          => '#2D6A3F',
            ] );
        }
        $wpdb->insert( $wpdb->prefix . 'tb_courts', [
            'name'           => 'Clubhaus',
            'type'           => 'clubhouse',
            'type_id'        => 2,
            'description'    => 'Für Feiern & Veranstaltungen bis 80 Personen.',
            'price_per_hour' => 50.00,
            'sort_order'     => 5,
            'color'          => '#C17A3F',
        ] );

        // Beispiel-Mitgliedschaftsarten mit Beispielbeiträgen – bitte unter Mitglieder → Einstellungen an den eigenen Verein anpassen.
        // Die Namen werden vom Beitrittsformular genutzt (siehe TB_Joinform::map_to_category_id).
        $cats = [
            ['name'=>'Familie & Ehepaare',                           'annual_fee'=>200.00,'sort_order'=>1],
            ['name'=>'Familienmitglied / Partner',                   'annual_fee'=>  0.00,'sort_order'=>2],
            ['name'=>'Erwachsene',                                   'annual_fee'=>120.00,'sort_order'=>3],
            ['name'=>'Jugendliche, Schüler, Stud., Azubis Ü18',     'annual_fee'=> 60.00,'sort_order'=>4],
            ['name'=>'Jugendliche, Schüler, Stud., Azubis unter 18','annual_fee'=> 40.00,'sort_order'=>5],
            ['name'=>'Passiv',                                       'annual_fee'=> 50.00,'sort_order'=>6],
            ['name'=>'Ehrenmitglied',                                'annual_fee'=>  0.00,'sort_order'=>7],
        ];
        foreach ( $cats as $c ) {
            $wpdb->insert( $wpdb->prefix . 'tb_member_categories', $c );
        }

        // Member groups
        $groups = [
            ['name'=>'Mitglieder','can_book'=>1,'max_days_ahead'=>14,'max_hours_per_day'=>3,'sort_order'=>1],
            ['name'=>'Gäste',     'can_book'=>1,'max_days_ahead'=> 7,'max_hours_per_day'=>2,'sort_order'=>2],
            ['name'=>'Trainer',   'can_book'=>1,'max_days_ahead'=>60,'max_hours_per_day'=>8,'sort_order'=>3],
        ];
        foreach ( $groups as $g ) {
            $wpdb->insert( $wpdb->prefix . 'tb_member_groups', $g );
        }

        // Work requirements default
        $wpdb->insert( $wpdb->prefix . 'tb_work_requirements', [
            'category_id'      => 3, // Erwachsene
            'year'             => (int) date('Y'),
            'required_hours'   => 5.0,
            'penalty_per_hour' => 15.00,
        ] );

        // Entry/exit reasons
        $entry_reasons = ['Internet','Mundpropaganda','Herrenmannschaft','Kindertraining',
                          'Kerwe','Geburt','Umzug','Mannschaft','Freizeitgruppe','Vorstand'];
        $exit_reasons  = ['kein Interesse mehr','keine Zeit','Keine Lust','Tod','Umzug',
                          'Ende 1€ Mitgliedschaft','spielt nicht mehr','nicht mehr in der Mannschaft'];
        foreach ( $entry_reasons as $r ) {
            $wpdb->insert( $wpdb->prefix . 'tb_member_reasons', ['type'=>'entry','reason'=>$r] );
        }
        foreach ( $exit_reasons as $r ) {
            $wpdb->insert( $wpdb->prefix . 'tb_member_reasons', ['type'=>'exit','reason'=>$r] );
        }

        // Settings
        $settings = [
            'open_time'             => '07:00',
            'close_time'            => '22:00',
            'slot_duration'         => '60',
            'max_advance_days'      => '14',
            'stripe_public_key'     => '',
            'stripe_secret_key'     => '',
            'stripe_webhook_secret' => '',
            'admin_email'           => get_option('admin_email',''),
            'currency'              => 'EUR',
            'require_login'         => '0',
            'require_payment'       => '0',
            'details_require_login' => '1',
            'auto_create_wp_user'   => '1',
            'member_invite_wp_user' => '0',
            'default_view'          => 'day',
            'allow_view_switch'     => '1',
            'ical_require_token'    => '0',
            'ical_token'            => wp_generate_password(32, false),
            'ical_preheat_minutes'  => '30',
            'captcha_enabled'       => '0',
            'captcha_provider'      => 'hcaptcha',
            'captcha_site_key'      => '',
            'captcha_secret_key'    => '',
            'cleanup_enabled'       => '1',
            'cleanup_after_weeks'   => '8',
            'cleanup_keep_visible'  => '1',
            'display_refresh_secs'  => '60',
            'club_name'             => get_option('blogname','Mein Verein'),
            'sepa_creditor_id'      => '',
            'sepa_creditor_name'    => get_option('blogname','Mein Verein'),
            'sepa_creditor_iban'    => '',
            'sepa_creditor_bic'     => '',
            'default_hosting_fee_per_day' => '50',
            'bulk_email_from_name'  => get_option('blogname','Mein Verein'),
            'bulk_email_from'       => get_option('admin_email',''),
            'bulk_email_reply_to'   => get_option('admin_email',''),
            'bulk_email_signature'  => '',
            'smtp_enabled'          => '0',
            'smtp_host'             => '',
            'smtp_port'             => '587',
            'smtp_encryption'       => 'tls',
            'smtp_username'         => '',
            'smtp_password'         => '',
            'imap_host'             => '',
            'imap_port'             => '993',
            'imap_encryption'       => 'ssl',
            'imap_sent_folder'      => 'Sent',
            'work_hours_year'       => (string) date('Y'),
            'paypal_client_id'      => '',
            'paypal_secret'         => '',
            'paypal_sandbox'        => '1',
            'payment_provider'      => 'stripe',
            // Beitritts-/Freigabe-Workflow
            'join_approver_email'   => get_option('admin_email',''),
            'join_email_subject'    => 'Neuer Beitrittsantrag – Freigabe erforderlich',
            'join_email_body'       => "Hallo,\n\nes liegt ein neuer Beitrittsantrag vor:\n\nName: {vorname} {nachname}\nArt der Mitgliedschaft: {mitgliedschaft}\nGeburtsdatum: {geburtsdatum}\nAdresse: {strasse}, {plz} {ort}\nE-Mail: {email}\nIBAN: {iban}\nBank: {bank}\n\nBitte prüfe den Antrag und gib ihn über folgenden Link frei:\n{freigabe_link}\n\nViele Grüße\n{vereinsname}",
            'welcome_email_subject' => 'Willkommen im {vereinsname}!',
            'welcome_email_body'    => "{anrede},\n\nherzlich willkommen im {vereinsname}! Dein Beitritt wurde soeben bestätigt.\n\nMitgliedsnummer: {mitgliedsnummer}\nMitgliedschaftsart: {mitgliedschaft}\n\nFalls du Zugangsdaten für unsere Buchungsplattform benötigst, erhältst du diese in einer separaten E-Mail.\n\nWir freuen uns auf dich!\n\nSportliche Grüße\n{vereinsname}",
        ];
        foreach ( $settings as $key => $value ) {
            $wpdb->insert( $wpdb->prefix . 'tb_settings', [
                'setting_key'   => $key,
                'setting_value' => $value,
            ] );
        }
    }

    /**
     * Versionsspezifische Migrationen für bestehende Installationen.
     * Läuft bei jedem Update (get_option('tb_db_version') !== TB_VERSION).
     * Jede Migration prüft selbst ob sie nötig ist – sicher mehrfach ausführbar.
     */
    private static function run_migrations() {
        global $wpdb;
        $old_version = get_option( 'tb_db_version', '0' );

        // Migration: Willkommensmail-Vorlage auf {anrede}-Platzhalter umstellen.
        // Nur wenn die Vorlage noch exakt dem alten Standardtext entspricht –
        // individuell angepasste Vorlagen bleiben unangetastet.
        if ( version_compare( $old_version, '2.3.0', '<' ) ) {
            $current_body = self::get_setting( 'welcome_email_body', '' );
            $old_default  = "Hallo {vorname},\n\nherzlich willkommen im {vereinsname}! Dein Beitritt wurde soeben bestätigt.\n\nDeine Mitgliedsnummer: {mitgliedsnummer}\nMitgliedschaftsart: {mitgliedschaft}\n\nFalls du Zugangsdaten für unsere Buchungsplattform benötigst, erhältst du diese in einer separaten E-Mail.\n\nWir freuen uns auf dich!\n\nSportliche Grüße\n{vereinsname}";

            if ( trim($current_body) === trim($old_default) || $current_body === '' ) {
                self::update_setting( 'welcome_email_body',
                    "{anrede},\n\nherzlich willkommen im {vereinsname}! Dein Beitritt wurde soeben bestätigt.\n\nMitgliedsnummer: {mitgliedsnummer}\nMitgliedschaftsart: {mitgliedschaft}\n\nFalls du Zugangsdaten für unsere Buchungsplattform benötigst, erhältst du diese in einer separaten E-Mail.\n\nWir freuen uns auf dich!\n\nSportliche Grüße\n{vereinsname}"
                );
            }
        }

        // Standard-Altersstufen anlegen (nur falls die Tabelle noch leer
        // ist – z.B. nach manuellem Löschen aller Stufen nicht erneut
        // befüllen) und bestehende freitext Eintritts-/Austrittsgründe aus
        // tb_members in die neue Auswahlliste übernehmen, damit beim
        // Umstieg auf Dropdown-Auswahl keine bisherigen Werte "verloren"
        // wirken (sie bleiben in der DB ohnehin unverändert, werden aber
        // sonst in keinem Dropdown als Option auftauchen).
        if ( version_compare( $old_version, '2.26.0', '<' ) ) {
            if ( (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tb_age_brackets") === 0 ) {
                $defaults = [
                    ['label' => '0–11',  'min_age' => 0,  'max_age' => 11, 'sort_order' => 1],
                    ['label' => '12–17', 'min_age' => 12, 'max_age' => 17, 'sort_order' => 2],
                    ['label' => '18–25', 'min_age' => 18, 'max_age' => 25, 'sort_order' => 3],
                    ['label' => '26–35', 'min_age' => 26, 'max_age' => 35, 'sort_order' => 4],
                    ['label' => '36–45', 'min_age' => 36, 'max_age' => 45, 'sort_order' => 5],
                    ['label' => '46–55', 'min_age' => 46, 'max_age' => 55, 'sort_order' => 6],
                    ['label' => '56–65', 'min_age' => 56, 'max_age' => 65, 'sort_order' => 7],
                    ['label' => '66+',   'min_age' => 66, 'max_age' => null, 'sort_order' => 8],
                ];
                foreach ( $defaults as $d ) $wpdb->insert( $wpdb->prefix . 'tb_age_brackets', $d );
            }

            // Bestehende Freitext-Werte aus den Mitgliedsdaten, die noch nicht in
            // der (schon vorhandenen) Gründe-Liste stehen, dort ergänzen.
            foreach ( ['entry' => 'entry_reason', 'exit' => 'exit_reason'] as $type => $col ) {
                $existing = $wpdb->get_col(
                    "SELECT DISTINCT {$col} FROM {$wpdb->prefix}tb_members WHERE {$col} IS NOT NULL AND {$col} != ''"
                );
                foreach ( $existing as $label ) {
                    $exists = $wpdb->get_var( $wpdb->prepare(
                        "SELECT id FROM {$wpdb->prefix}tb_member_reasons WHERE type = %s AND reason = %s", $type, $label
                    ) );
                    if ( ! $exists ) $wpdb->insert( $wpdb->prefix . 'tb_member_reasons', ['type' => $type, 'reason' => $label] );
                }
            }
        }

        // Spalten-Migration: CREATE TABLE IF NOT EXISTS legt bei bereits
        // bestehenden Tabellen KEINE neuen Spalten an. Diese Prüfung läuft
        // bei jedem Versions-Update unabhängig vom alten Versionsstand und
        // ergänzt fehlende Spalten gezielt per ALTER TABLE – so kann eine
        // verpasste Migration nie dauerhaft zu Datenbankfehlern führen.
        self::ensure_columns_exist();
    }

    /**
     * Prüft für jede betroffene Tabelle, ob alle erwarteten Spalten existieren,
     * und ergänzt fehlende per ALTER TABLE. Sicher mehrfach ausführbar.
     */
    public static function ensure_columns_exist() {
        global $wpdb;

        // Fotos: Aufnahmezeitpunkt (aus den Foto-Metadaten bzw. Dateidatum) als Beleg
        $media_table   = $wpdb->prefix . 'tb_media';
        $media_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$media_table}" );
        if ( $media_columns && ! in_array( 'taken_at', $media_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$media_table} ADD COLUMN taken_at DATETIME DEFAULT NULL, ADD COLUMN taken_source VARCHAR(10) NOT NULL DEFAULT ''" );
        }

        // SEPA-Archiv: Exporte zurücknehmen (Bank hat Datei abgelehnt)
        $scols = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}tb_sepa_exports" );
        if ( $scols && ! in_array( 'withdrawn_at', $scols, true ) ) $wpdb->query( "ALTER TABLE {$wpdb->prefix}tb_sepa_exports ADD COLUMN withdrawn_at DATETIME DEFAULT NULL" );

        // Rundmails: persönliche Platzhalterwerte je Empfänger (z. B. fehlende Arbeitsstunden)
        $rcols = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}tb_email_recipients" );
        if ( $rcols && ! in_array( 'vars', $rcols, true ) ) $wpdb->query( "ALTER TABLE {$wpdb->prefix}tb_email_recipients ADD COLUMN vars TEXT DEFAULT NULL" );

        // Rundmails: Versandart (einzeln/BCC) und „schon im Gesendet-Ordner abgelegt“
        $camp_table = $wpdb->prefix . 'tb_email_campaigns';
        $camp_cols  = $wpdb->get_col( "SHOW COLUMNS FROM {$camp_table}" );
        if ( $camp_cols && ! in_array( 'send_mode', $camp_cols, true ) ) $wpdb->query( "ALTER TABLE {$camp_table} ADD COLUMN send_mode VARCHAR(10) NOT NULL DEFAULT 'single'" );
        if ( $camp_cols && ! in_array( 'archived', $camp_cols, true ) )  $wpdb->query( "ALTER TABLE {$camp_table} ADD COLUMN archived TINYINT(1) NOT NULL DEFAULT 0" );
        if ( $camp_cols && ! in_array( 'inbox_id', $camp_cols, true ) )  $wpdb->query( "ALTER TABLE {$camp_table} ADD COLUMN inbox_id INT UNSIGNED DEFAULT NULL" );

        // 2.61.2: Reparatur – Ressourcen mit Clubhaus-Typ, die beim Speichern fälschlich zum „Tennisplatz“ wurden,
        // zurück auf Clubhaus; Preise ihrer noch nicht bezahlten Buchungen neu berechnen (bezahlte bleiben unangetastet).
        if ( TB_Database::get_setting( 'fix_clubhouse_type_2612', '0' ) !== '1' && class_exists( 'TB_Courts' ) ) {
            $fixed = [];
            foreach ( (array) $wpdb->get_results( "SELECT id, name, type, type_id FROM {$wpdb->prefix}tb_courts WHERE type_id IS NOT NULL AND type <> 'clubhouse'" ) as $c ) {
                if ( TB_Courts::kind_for_type( (int) $c->type_id ) === 'clubhouse' ) { $wpdb->update( $wpdb->prefix . 'tb_courts', [ 'type' => 'clubhouse' ], [ 'id' => $c->id ] ); $fixed[] = (int) $c->id; }
            }
            $re = 0;
            if ( $fixed ) {
                foreach ( $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tb_bookings WHERE court_id IN (" . implode( ',', $fixed ) . ") AND status <> 'cancelled' AND payment_status <> 'paid'" ) as $b ) {
                    $price = TB_Courts::calculate_price( TB_Courts::get( $b->court_id ), (float) $b->duration_hours, (bool) $b->is_private_event, (bool) $b->is_recurring );
                    if ( abs( $price - (float) $b->total_price ) > 0.004 ) { $wpdb->update( $wpdb->prefix . 'tb_bookings', [ 'total_price' => $price ] + ( $price <= 0 ? [ 'payment_status' => 'free' ] : [] ), [ 'id' => $b->id ] ); $re++; }
                }
                if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'update', 'booking', 0, 'Reparatur Clubhaus-Preisart (2.61.2)', [ 'Ressourcen' => count( $fixed ), 'Buchungspreise korrigiert' => $re ] );
            }
            TB_Database::update_setting( 'fix_clubhouse_type_2612', '1' );
        }

        // 2.70.2: doppelte Arbeitsstunden-Pflichten je Kategorie und Jahr bereinigen (neueste Zeile = zuletzt gespeicherter Stand bleibt)
        if ( self::get_setting( 'dedupe_work_req_2702', '0' ) !== '1' ) {
            $t = $wpdb->prefix . 'tb_work_requirements'; $removed = 0;
            foreach ( $wpdb->get_results( "SELECT category_id, year FROM {$t} GROUP BY category_id, year HAVING COUNT(*) > 1" ) as $g ) {
                $ids = $g->category_id === null
                    ? $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE category_id IS NULL AND year = %d ORDER BY id DESC", $g->year ) )
                    : $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE category_id = %d AND year = %d ORDER BY id DESC", $g->category_id, $g->year ) );
                array_shift( $ids );
                foreach ( $ids as $id ) { $wpdb->delete( $t, [ 'id' => (int) $id ] ); $removed++; }
            }
            if ( $removed && class_exists( 'TB_Audit' ) ) TB_Audit::log( 'update', 'settings', 0, 'Bereinigung Arbeitsstunden-Pflichten (2.70.2)', [ 'doppelte Zeilen entfernt' => $removed ] );
            self::update_setting( 'dedupe_work_req_2702', '1' );
        }

        // Module 2.54: bestehende Installationen behalten ihren Stand
        if ( class_exists( 'TB_Modules' ) ) TB_Modules::migrate();

        // Zähler: Stellen vor dem Komma und „Nachkommastellen ignorieren“ (Hilfe für die KI-Auslesung)
        $mcols = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}tb_meters" );
        if ( $mcols && ! in_array( 'digits_int', $mcols, true ) )      $wpdb->query( "ALTER TABLE {$wpdb->prefix}tb_meters ADD COLUMN digits_int TINYINT UNSIGNED DEFAULT NULL" );
        if ( $mcols && ! in_array( 'ignore_decimals', $mcols, true ) ) $wpdb->query( "ALTER TABLE {$wpdb->prefix}tb_meters ADD COLUMN ignore_decimals TINYINT(1) NOT NULL DEFAULT 0" );

        // Ablage: Bezeichnung je Datei (z. B. „Rechnung“ bei Inventar-Belegen)
        $med_cols = $wpdb->get_col( "SHOW COLUMNS FROM {$wpdb->prefix}tb_media" );
        if ( $med_cols && ! in_array( 'label', $med_cols, true ) ) $wpdb->query( "ALTER TABLE {$wpdb->prefix}tb_media ADD COLUMN label VARCHAR(60) NOT NULL DEFAULT '' AFTER mime" );

        // Protokolle: ausgewählte anwesende Mitglieder
        $min_table = $wpdb->prefix . 'tb_minutes';
        $min_cols  = $wpdb->get_col( "SHOW COLUMNS FROM {$min_table}" );
        if ( $min_cols && ! in_array( 'attendee_ids', $min_cols, true ) ) {
            $wpdb->query( "ALTER TABLE {$min_table} ADD COLUMN attendee_ids TEXT DEFAULT NULL AFTER attendees" );
        }

        // Ablage: Dateityp-Feld für Dokumente (DOCX-Typ hat 71 Zeichen) verlängern
        $media_table = $wpdb->prefix . 'tb_media';
        $mime_col = $wpdb->get_row( "SHOW COLUMNS FROM {$media_table} LIKE 'mime'" );
        if ( $mime_col && preg_match( '/varchar\((\d+)\)/i', $mime_col->Type, $mm ) && (int) $mm[1] < 100 ) {
            $wpdb->query( "ALTER TABLE {$media_table} MODIFY mime VARCHAR(100) NOT NULL DEFAULT ''" );
        }

        // Zähler: darf rückwärts laufen (z. B. Ferraris-Stromzähler bei PV-Einspeisung)
        $meters_table   = $wpdb->prefix . 'tb_meters';
        $meters_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$meters_table}" );
        if ( $meters_columns && ! in_array( 'allow_backwards', $meters_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$meters_table} ADD COLUMN allow_backwards TINYINT(1) NOT NULL DEFAULT 0 AFTER photo_required" );
            $meters_columns[] = 'allow_backwards';
        }
        // Einmalig (2.45.7): Stromzähler dürfen standardmäßig rückwärts laufen (pro Zähler abschaltbar)
        if ( $meters_columns && in_array( 'allow_backwards', $meters_columns, true ) && get_option( 'tb_meters_backwards_default' ) !== '1' ) {
            $wpdb->query( "UPDATE {$meters_table} SET allow_backwards = 1 WHERE type = 'electricity'" );
            update_option( 'tb_meters_backwards_default', '1', false );
        }

        // Buchungen: Zeitpunkt der versendeten Erinnerung
        $bookings_table   = $wpdb->prefix . 'tb_bookings';
        $bookings_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$bookings_table}" );
        if ( $bookings_columns && ! in_array( 'reminder_sent_at', $bookings_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$bookings_table} ADD COLUMN reminder_sent_at DATETIME DEFAULT NULL" );
        }

        // Spenden: Kennzeichnung Aufwandsspende (Verzicht auf Ehrenamtspauschale) + Verweis auf Vereinbarung
        $donations_table = $wpdb->prefix . 'tb_donations';
        $donation_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$donations_table}" );
        if ( $donation_columns && ! in_array( 'is_waiver', $donation_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$donations_table} ADD COLUMN is_waiver TINYINT(1) NOT NULL DEFAULT 0" );
        }
        if ( $donation_columns && ! in_array( 'agreement_id', $donation_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$donations_table} ADD COLUMN agreement_id INT UNSIGNED DEFAULT NULL" );
        }
        // Sachspenden: Art, genaue Bezeichnung, Herkunft (private|business|unknown), Wertermittlungs-Unterlagen
        foreach ( [ 'kind' => "VARCHAR(10) NOT NULL DEFAULT 'money'", 'item_description' => "VARCHAR(255) NOT NULL DEFAULT ''",
                    'item_origin' => "VARCHAR(10) NOT NULL DEFAULT ''", 'item_docs' => "TINYINT(1) NOT NULL DEFAULT 0" ] as $col => $def ) {
            if ( $donation_columns && ! in_array( $col, $donation_columns, true ) ) {
                $wpdb->query( "ALTER TABLE {$donations_table} ADD COLUMN {$col} {$def}" );
            }
        }

        // Sperrzeiten: Zeitraum (date_end, NULL = einzelner Tag) und Gruppen-ID,
        // um mehrere gleichzeitig gesperrte Plätze als EINE Sperre zu führen.
        $blocked_table   = $wpdb->prefix . 'tb_blocked_slots';
        $blocked_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$blocked_table}" );
        if ( ! in_array( 'date_end', $blocked_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$blocked_table} ADD COLUMN date_end DATE DEFAULT NULL" );
        }
        if ( ! in_array( 'block_group', $blocked_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$blocked_table} ADD COLUMN block_group VARCHAR(40) DEFAULT NULL" );
        }

        $members_table = $wpdb->prefix . 'tb_members';
        $existing = $wpdb->get_col( "SHOW COLUMNS FROM {$members_table}" );

        // Spalte → vollständige Definition für ALTER TABLE ... ADD COLUMN
        $required_columns = [
            'entry_reason'           => "VARCHAR(200) DEFAULT NULL",
            'exit_reason'            => "VARCHAR(200) DEFAULT NULL",
            'membership_type'        => "VARCHAR(100) DEFAULT NULL",
            'family_group_id'        => "VARCHAR(40) DEFAULT NULL",
            'approval_token'         => "VARCHAR(64) DEFAULT NULL",
            'approval_requested_at'  => "DATETIME DEFAULT NULL",
            'approved_by'            => "INT UNSIGNED DEFAULT NULL",
            'approved_at'            => "DATETIME DEFAULT NULL",
            'paid_via_member_id'     => "INT UNSIGNED DEFAULT NULL",
            'is_dual_membership'     => "TINYINT(1) NOT NULL DEFAULT 0",
            'fee_override'           => "DECIMAL(10,2) DEFAULT NULL",
            'fee_override_until'     => "SMALLINT UNSIGNED DEFAULT NULL",
            'fee_override_reason'    => "VARCHAR(200) DEFAULT NULL",
            'work_override'          => "DECIMAL(5,2) DEFAULT NULL",
            'work_override_until'    => "SMALLINT UNSIGNED DEFAULT NULL",
            'work_override_reason'   => "VARCHAR(200) DEFAULT NULL",
            'cancellation_date'      => "DATE DEFAULT NULL",
            'planned_exit_date'      => "DATE DEFAULT NULL",
            'anonymized_at'          => "DATETIME DEFAULT NULL",
            'email2'                 => "VARCHAR(200) DEFAULT NULL",
            'departments'            => "VARCHAR(100) DEFAULT NULL",
        ];

        foreach ( $required_columns as $column => $definition ) {
            if ( ! in_array( $column, $existing, true ) ) {
                $wpdb->query( "ALTER TABLE {$members_table} ADD COLUMN {$column} {$definition}" );
            }
        }

        // Index für family_group_id nachtragen, falls Spalte gerade neu angelegt wurde
        $indexes = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS
                 WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s",
                DB_NAME, $members_table
            )
        );
        if ( ! in_array( 'idx_family_group', $indexes, true ) ) {
            $wpdb->query( "ALTER TABLE {$members_table} ADD KEY idx_family_group (family_group_id)" );
        }
        if ( ! in_array( 'idx_approval_token', $indexes, true ) ) {
            $wpdb->query( "ALTER TABLE {$members_table} ADD KEY idx_approval_token (approval_token)" );
        }
        if ( ! in_array( 'idx_paid_via', $indexes, true ) ) {
            $wpdb->query( "ALTER TABLE {$members_table} ADD KEY idx_paid_via (paid_via_member_id)" );
        }

        // status-ENUM um 'pending_approval' erweitern, falls noch nicht enthalten
        $status_col = $wpdb->get_row( "SHOW COLUMNS FROM {$members_table} WHERE Field = 'status'" );
        if ( $status_col && strpos( $status_col->Type, 'pending_approval' ) === false ) {
            $wpdb->query(
                "ALTER TABLE {$members_table}
                 MODIFY COLUMN status ENUM('active','inactive','pending','pending_approval') NOT NULL DEFAULT 'active'"
            );
        }

        // Sicherheitsnetz: Antrags-Archiv-Tabelle nachträglich anlegen,
        // falls eine bestehende Installation diese noch nicht hat.
        $charset = $wpdb->get_charset_collate();
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_join_submissions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED DEFAULT NULL,
            family_group_id VARCHAR(40) DEFAULT NULL,
            submission_type ENUM('main','family_member') NOT NULL DEFAULT 'main',
            first_name VARCHAR(100) DEFAULT NULL,
            last_name VARCHAR(100) DEFAULT NULL,
            email VARCHAR(200) DEFAULT NULL,
            raw_data LONGTEXT NOT NULL,
            ip_address VARCHAR(64) DEFAULT NULL,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id),
            KEY idx_family_group (family_group_id),
            KEY idx_submitted_at (submitted_at)
        ) {$charset}" );

        // Sicherheitsnetz: Dubletten-Ausschlussliste nachträglich anlegen.
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_duplicate_ignores (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_ids VARCHAR(255) NOT NULL,
            ignored_by INT UNSIGNED DEFAULT NULL,
            ignored_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            note VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_member_ids (member_ids)
        ) {$charset}" );

        // Sicherheitsnetz: SEPA-Export-Archiv + Arbeitsstunden-Fälligkeiten
        // nachträglich anlegen (getrennte SEPA-Exports Jahresbeitrag/Arbeitsstunden).
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_sepa_exports (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            type ENUM('beitrag','arbeitsstunden') NOT NULL,
            year YEAR NOT NULL,
            message_id VARCHAR(50) NOT NULL,
            record_count INT UNSIGNED NOT NULL DEFAULT 0,
            total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            exported_by BIGINT UNSIGNED DEFAULT NULL,
            exported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_type_year (type, year)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_work_hours_dues (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            member_id INT UNSIGNED NOT NULL,
            year YEAR NOT NULL,
            missing_hours DECIMAL(4,2) NOT NULL DEFAULT 0.00,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            due_date DATE DEFAULT NULL,
            paid_date DATE DEFAULT NULL,
            status ENUM('open','paid','waived','cancelled') NOT NULL DEFAULT 'open',
            payment_method ENUM('sepa','transfer','cash','other') DEFAULT 'sepa',
            notes TEXT,
            sepa_export_id INT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_member (member_id),
            KEY idx_year (year),
            KEY idx_sepa_export (sepa_export_id)
        ) {$charset}" );

        $fee_table = $wpdb->prefix . 'tb_fee_records';
        $fee_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$fee_table}" );
        if ( ! in_array( 'sepa_export_id', $fee_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$fee_table} ADD COLUMN sepa_export_id INT UNSIGNED DEFAULT NULL, ADD KEY idx_sepa_export (sepa_export_id)" );
        }

        // Zweitmitgliedschafts-Rabatt + Alters-Ermäßigung Arbeitsstunden,
        // pro Kategorie einstellbar (nicht global, da z.B. Jugend-Kategorien
        // sowas nicht brauchen).
        $cat_table   = $wpdb->prefix . 'tb_member_categories';
        $cat_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$cat_table}" );
        $cat_new_columns = [
            'dual_membership_fee_discount'   => "DECIMAL(5,2) NOT NULL DEFAULT 0.00",
            'dual_membership_hours_discount' => "DECIMAL(5,2) NOT NULL DEFAULT 0.00",
            'work_hours_halve_age'           => "SMALLINT UNSIGNED DEFAULT NULL",
            'work_hours_waive_age'           => "SMALLINT UNSIGNED DEFAULT NULL",
        ];
        foreach ( $cat_new_columns as $col => $def ) {
            if ( ! in_array( $col, $cat_columns, true ) ) {
                $wpdb->query( "ALTER TABLE {$cat_table} ADD COLUMN {$col} {$def}" );
            }
        }

        $courts_table   = $wpdb->prefix . 'tb_courts';
        $courts_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$courts_table}" );
        if ( ! in_array( 'show_in_calendar', $courts_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$courts_table} ADD COLUMN show_in_calendar TINYINT(1) NOT NULL DEFAULT 1" );
        }
        if ( ! in_array( 'price_per_day', $courts_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$courts_table} ADD COLUMN price_per_day DECIMAL(10,2) DEFAULT NULL" );
        }

        $bookings_table   = $wpdb->prefix . 'tb_bookings';
        $bookings_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$bookings_table}" );
        if ( ! in_array( 'is_private_event', $bookings_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$bookings_table} ADD COLUMN is_private_event TINYINT(1) NOT NULL DEFAULT 0" );
        }
        if ( ! in_array( 'price_manual', $bookings_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$bookings_table} ADD COLUMN price_manual TINYINT(1) NOT NULL DEFAULT 0" );
        }
        if ( ! in_array( 'link_url', $bookings_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$bookings_table} ADD COLUMN link_url VARCHAR(255) DEFAULT NULL" );
        }
        // Für "Einzeltermin ohne Platz" muss court_id NULL erlauben – bei
        // Neuinstallationen schon so angelegt, bei Bestandsinstallationen
        // hier per ALTER TABLE nachziehen (idempotent, MODIFY ist ungefährlich
        // auch wenn schon nullable).
        $court_col = $wpdb->get_row( "SHOW COLUMNS FROM {$bookings_table} WHERE Field = 'court_id'" );
        if ( $court_col && stripos( $court_col->Null, 'NO' ) === 0 ) {
            $wpdb->query( "ALTER TABLE {$bookings_table} MODIFY court_id INT UNSIGNED DEFAULT NULL" );
        }

        $recurring_table   = $wpdb->prefix . 'tb_recurring';
        $recurring_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$recurring_table}" );
        if ( ! in_array( 'is_private_event', $recurring_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$recurring_table} ADD COLUMN is_private_event TINYINT(1) NOT NULL DEFAULT 0" );
        }
        if ( ! in_array( 'series_group', $recurring_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$recurring_table} ADD COLUMN series_group VARCHAR(40) DEFAULT NULL, ADD KEY idx_series_group (series_group)" );

            // Einmalige Nachgruppierung: bereits bestehende Serien (aus der
            // Zeit vor diesem Feature), die exakt dieselben Eckdaten teilen
            // (z.B. ein Turnier über mehrere Plätze, jeweils als eigene
            // Serie angelegt), werden hier automatisch zu einem Bündel
            // zusammengefasst – sonst würde ein bereits existierendes
            // Turnier weiterhin als 7 Einzelzeilen erscheinen.
            $candidates = $wpdb->get_results(
                "SELECT id, title, days_of_week, start_time, end_time, date_start, date_end
                 FROM {$recurring_table} WHERE series_group IS NULL"
            );
            $buckets = [];
            foreach ( $candidates as $row ) {
                $key = md5( $row->title . '|' . $row->days_of_week . '|' . $row->start_time . '|' . $row->end_time . '|' . $row->date_start . '|' . $row->date_end );
                $buckets[ $key ][] = $row->id;
            }
            foreach ( $buckets as $ids ) {
                if ( count( $ids ) < 2 ) continue; // nur echte Mehrfach-Serien gruppieren
                $group_id = uniqid('grp_', true);
                $wpdb->query( "UPDATE {$recurring_table} SET series_group = '{$group_id}' WHERE id IN (" . implode(',', array_map('intval',$ids)) . ")" );
            }
        }
        if ( ! in_array( 'link_url', $recurring_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$recurring_table} ADD COLUMN link_url VARCHAR(255) DEFAULT NULL" );
        }
        if ( ! in_array( 'excluded_dates', $recurring_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$recurring_table} ADD COLUMN excluded_dates TEXT" );
        }
        if ( ! in_array( 'event_type', $recurring_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$recurring_table} ADD COLUMN event_type VARCHAR(20) DEFAULT NULL" );
        }
        if ( in_array( 'fee_amount', $recurring_columns, true ) && ! in_array( 'hosting_fee_per_day', $recurring_columns, true ) ) {
            // Umbenennung: das Feld war ursprünglich als "Teilnahmegebühr"
            // (einmalig pro Termin) gedacht, tatsächlich soll es aber eine
            // Ausrichtungsgebühr PRO TAG für den Turnier-Veranstalter sein –
            // per ALTER TABLE umbenannt statt eine zusätzliche Spalte
            // anzulegen, da die alte Spalte praktisch noch nirgends befüllt
            // war.
            $wpdb->query( "ALTER TABLE {$recurring_table} CHANGE COLUMN fee_amount hosting_fee_per_day DECIMAL(10,2) NOT NULL DEFAULT 0.00" );
        } elseif ( ! in_array( 'hosting_fee_per_day', $recurring_columns, true ) ) {
            $wpdb->query( "ALTER TABLE {$recurring_table} ADD COLUMN hosting_fee_per_day DECIMAL(10,2) NOT NULL DEFAULT 0.00" );
        }

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_email_campaigns (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            subject VARCHAR(255) NOT NULL,
            body LONGTEXT,
            from_name VARCHAR(190) DEFAULT NULL,
            from_email VARCHAR(190) DEFAULT NULL,
            reply_to VARCHAR(190) DEFAULT NULL,
            attachments TEXT,
            filter_desc VARCHAR(255) DEFAULT NULL,
            total_count INT UNSIGNED NOT NULL DEFAULT 0,
            status ENUM('draft','sending','completed') NOT NULL DEFAULT 'draft',
            created_by BIGINT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            completed_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id)
        ) {$charset}" );

        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}tb_email_recipients (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            campaign_id INT UNSIGNED NOT NULL,
            member_id INT UNSIGNED DEFAULT NULL,
            email VARCHAR(190) NOT NULL,
            name VARCHAR(190) DEFAULT NULL,
            status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
            sent_at DATETIME DEFAULT NULL,
            error_message VARCHAR(255) DEFAULT NULL,
            vars TEXT DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_campaign (campaign_id),
            KEY idx_status (status)
        ) {$charset}" );
    }

    // ── Deactivation ──────────────────────────────────────────────

    public static function deactivate() {
        wp_clear_scheduled_hook('tb_cleanup_cron');
        wp_clear_scheduled_hook('tb_reminder_cron');
        wp_clear_scheduled_hook('tb_booking_hourly_cron');
    }

    // ── Settings ──────────────────────────────────────────────────

    /**
     * Liefert die für einen bestimmten Absender geltende E-Mail-Signatur:
     * eigene, persönlich hinterlegte Signatur (Nutzer-Meta 'tb_email_signature'),
     * falls vorhanden – sonst die globale Standard-Signatur aus den
     * Einstellungen. Ermöglicht z.B. Helfern, mit ihrer eigenen Signatur
     * statt der des Vereins zu senden.
     */
    public static function get_email_signature_for_user( $user_id ) {
        $personal = get_user_meta( $user_id, 'tb_email_signature', true );
        if ( $personal ) return $personal;
        return self::get_setting( 'bulk_email_signature', '' );
    }

    /** Zwischenspeicher der Einstellungen (pro Seitenaufruf); wird von update_setting() aktuell gehalten. */
    private static $setting_cache = [];

    public static function get_setting( $key, $default = null ) {
        global $wpdb;
        $cache = &self::$setting_cache;
        if ( array_key_exists($key, $cache) ) return $cache[$key] ?? $default;

        $val = $wpdb->get_var( $wpdb->prepare(
            "SELECT setting_value FROM {$wpdb->prefix}tb_settings WHERE setting_key = %s",
            $key
        ) );

        if ( $val === null ) {
            $cache[$key] = null;   // „nicht gesetzt“ merken, Standardwert gilt je Aufruf
            return $default;
        }

        // Decrypt sensitive settings transparently
        if ( class_exists('TB_Security') && in_array($key, TB_Security::sensitive_settings(), true) ) {
            $val = TB_Security::decrypt_api_key($val);
        }

        $cache[$key] = $val;
        return $val;
    }

    public static function update_setting( $key, $value ) {
        global $wpdb;
        // Zwischenspeicher aktualisieren (Klartext), damit spätere Abfragen im selben Aufruf den neuen Wert sehen
        self::$setting_cache[ $key ] = $value;

        // Encrypt sensitive settings transparently
        if ( class_exists('TB_Security')
            && in_array($key, TB_Security::sensitive_settings(), true)
            && $value !== ''
            && ! TB_Security::is_encrypted($value) ) {
            $value = TB_Security::encrypt_api_key($value);
        }

        $wpdb->replace( $wpdb->prefix . 'tb_settings', [
            'setting_key'   => $key,
            'setting_value' => $value,
        ] );
    }

    // ── Cleanup ───────────────────────────────────────────────────

    public static function run_cleanup() {
        global $wpdb;
        TB_Audit::purge(); // Änderungsprotokoll: Einträge älter als 24 Monate entfernen
        $enabled = (bool) self::get_setting('cleanup_enabled', 1);
        if ( ! $enabled ) return;

        $weeks  = max(1, (int) self::get_setting('cleanup_after_weeks', 8));
        $cutoff = date('Y-m-d', strtotime("-{$weeks} weeks"));

        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}tb_bookings
             WHERE booking_date < %s AND status IN ('cancelled','pending')",
            $cutoff
        ) );

        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}tb_blocked_slots
             WHERE COALESCE(date_end, block_date) < %s AND recurring = 'none'",
            $cutoff
        ) );

        $wpdb->query( "OPTIMIZE TABLE {$wpdb->prefix}tb_bookings" );
        $wpdb->query( "OPTIMIZE TABLE {$wpdb->prefix}tb_blocked_slots" );
    }
}
