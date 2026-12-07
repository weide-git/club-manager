<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Hilfe im Club Manager: das Benutzerhandbuch als Seite „📖 Hilfe“ (Suche, Inhaltsverzeichnis, PDF) und auf jeder
 * Club-Manager-Seite ein Knopf „❓ Hilfe“, der direkt zum passenden Abschnitt springt (plus WordPress-Hilfe-Reiter).
 * Inhalt: docs/handbuch/handbuch-web.html – wird von docs/handbuch/build.py zusammen mit dem PDF aus derselben Quelle
 * (handbuch.md) erzeugt, PDF und Hilfeseite sind dadurch immer gleich.
 */
class TB_Help {

    /** Club-Manager-Seite → Abschnitt im Handbuch. */
    const MAP = [
        'tennis-dashboard' => 'die-ubersicht', 'tennis-booking' => 'buchungen', 'tennis-recurring' => 'wiederkehrende-buchungen-serien',
        'tennis-blocked' => 'sperrzeiten', 'tennis-courts' => 'platze-und-ressourcen', 'tennis-reminders' => 'buchungs-erinnerung-und-warteliste-optional',
        'tennis-booking-extras' => 'buchungs-erinnerung-und-warteliste-optional', 'tennis-meters' => 'zahlerstande-optional',
        'tennis-defects' => 'mangel-bearbeiten', 'tennis-inventory' => 'die-inventarliste', 'tennis-members' => 'die-mitgliederliste',
        'tennis-join-archive' => 'beitrittsantrage-und-antrags-archiv', 'tennis-email' => 'e-mail-an-mitglieder', 'tennis-duplicates' => 'dubletten-import-und-export',
        'tennis-import' => 'dubletten-import-und-export', 'tennis-member-settings' => 'mitglieder-einstellungen', 'tennis-fees' => 'beitrage-und-stunden',
        'tennis-open-bookings' => 'offene-buchungen', 'tennis-shifts' => 'dienstplane-optional', 'tennis-tab' => 'getranke-verzehr-optional', 'tennis-budget' => 'wirtschaftsplan-optional', 'tennis-tasks' => 'aufgaben-optional', 'tennis-setup' => 'einrichtung-checkliste', 'tennis-payouts' => 'auszahlungen-sepa-uberweisung-optional', 'tennis-events' => 'veranstaltungen-optional', 'tennis-treasurer' => 'kassierer-startseite-und-jahresabschluss', 'tennis-bank' => 'kontoauszug-import-und-kassenbuch-optional', 'tennis-cash-audit' => 'kassenprufung',
        'tennis-donations' => 'spenden-und-zuwendungsbestatigungen', 'tennis-bsb' => 'bsb-bestandserhebung-optional', 'tennis-reports' => 'berichte', 'tennis-board-report' => 'vorstandsbericht',
        'tennis-utilization' => 'platzauslastung', 'tennis-minutes' => 'protokolle-optional', 'tennis-documents' => 'vereinsdokumente-optional',
        'tennis-helper-area' => 'helfer-bereich-optional', 'tennis-login-security' => 'anmeldung-sicherheit', 'tennis-portal' => 'mitgliederbereich-optional',
        'tennis-requests' => 'antrage-bearbeiten', 'tennis-booking-settings' => 'einstellungen', 'tennis-modules' => 'module', 'tennis-status' => 'systemstatus',
        'tennis-helpers' => 'helfer-und-rechte', 'tennis-audit' => 'anderungsprotokoll',
    ];

    public static function init() {
        add_action( 'admin_menu', [ __CLASS__, 'menu' ], 99 );
        add_action( 'current_screen', [ __CLASS__, 'help_tab' ] );
        add_action( 'admin_footer', [ __CLASS__, 'button' ] );
    }

    public static function file() { return TB_PLUGIN_DIR . 'docs/handbuch/handbuch-web.html'; }
    public static function pdf_url() { return file_exists( TB_PLUGIN_DIR . 'docs/Club-Manager-Handbuch.pdf' ) ? TB_PLUGIN_URL . 'docs/Club-Manager-Handbuch.pdf' : ''; }

    /** Darf die Hilfe sehen: Administratoren und Helfer (alle, die den Club Manager nutzen). */
    public static function allowed() {
        $u = wp_get_current_user();
        return current_user_can( 'manage_options' ) || in_array( 'tb_helper', (array) $u->roles, true );
    }

    public static function url( $anchor = '' ) { return admin_url( 'admin.php?page=tennis-help' ) . ( $anchor ? '#' . $anchor : '' ); }

    private static function current_page() { return sanitize_key( $_GET['page'] ?? '' ); }

    public static function menu() {
        if ( ! self::allowed() ) return;
        add_submenu_page( 'tennis-booking', __( 'Hilfe & Handbuch', 'club-manager' ), __( '📖 Hilfe', 'club-manager' ), 'read', 'tennis-help', [ __CLASS__, 'render' ] );
    }

    /** WordPress-Hilfe-Reiter (oben rechts „Hilfe“) auf allen Club-Manager-Seiten. */
    public static function help_tab( $screen ) {
        $p = self::current_page();
        if ( ! $p || strpos( $p, 'tennis-' ) !== 0 || $p === 'tennis-help' || ! self::allowed() ) return;
        $a = self::MAP[ $p ] ?? '';
        $screen->add_help_tab( [ 'id' => 'tb-help', 'title' => __( 'Club Manager', 'club-manager' ),
            'content' => '<p>' . esc_html__( 'Das Benutzerhandbuch erklärt diese Seite Schritt für Schritt.', 'club-manager' ) . '</p><p><a class="button button-primary" href="' . esc_url( self::url( $a ) ) . '">📖 ' . esc_html__( 'Hilfe zu dieser Seite', 'club-manager' ) . '</a> '
                . ( self::pdf_url() ? '<a class="button" href="' . esc_url( self::pdf_url() ) . '" target="_blank">' . esc_html__( 'Handbuch als PDF', 'club-manager' ) . '</a>' : '' ) . '</p>' ] );
    }

    /** Knopf „❓ Hilfe“ neben der Überschrift jeder Club-Manager-Seite. */
    public static function button() {
        $p = self::current_page();
        if ( ! $p || strpos( $p, 'tennis-' ) !== 0 || $p === 'tennis-help' || ! self::allowed() ) return;
        $u = self::url( self::MAP[ $p ] ?? '' );
        echo '<script>(function(){var h=document.querySelector(".wrap h1");if(!h)return;var a=document.createElement("a");a.href=' . wp_json_encode( $u ) . ';a.className="page-title-action tbh-btn";a.title=' . wp_json_encode( __( 'Hilfe zu dieser Seite im Handbuch', 'club-manager' ) ) . ';a.textContent="❓ ' . esc_js( __( 'Hilfe', 'club-manager' ) ) . '";a.style.marginLeft="10px";a.style.verticalAlign="middle";h.appendChild(a);})();</script>';
    }

    public static function render() {
        if ( ! self::allowed() ) wp_die( esc_html__( 'Keine Berechtigung.', 'club-manager' ) );
        $html = file_exists( self::file() ) ? (string) file_get_contents( self::file() ) : '';
        preg_match( '/data-version="([^"]*)" data-date="([^"]*)"/', $html, $m );
        ?>
        <div class="wrap tbh">
            <h1>📖 <?php _e( 'Hilfe & Handbuch', 'club-manager' ); ?></h1>
            <div class="tbh-bar">
                <input type="search" id="tbh-q" placeholder="<?php esc_attr_e( 'Im Handbuch suchen … (z. B. Lastschrift, Sperrzeit, Zählerstand)', 'club-manager' ); ?>">
                <span id="tbh-hits" class="description"></span>
                <?php if ( self::pdf_url() ): ?><a class="button" href="<?php echo esc_url( self::pdf_url() ); ?>" target="_blank">⬇ <?php _e( 'Handbuch als PDF', 'club-manager' ); ?></a><?php endif; ?>
                <?php if ( $m ): ?><span class="description"><?php printf( esc_html__( 'Stand: Version %1$s, %2$s', 'club-manager' ), esc_html( $m[1] ), esc_html( $m[2] ) ); ?></span><?php endif; ?>
                <?php if ( $m && $m[1] !== TB_VERSION ): ?><span style="color:#b45309"><?php printf( esc_html__( '(Handbuch zu Version %1$s, installiert ist %2$s)', 'club-manager' ), esc_html( $m[1] ), esc_html( TB_VERSION ) ); ?></span><?php endif; ?>
            </div>
            <button type="button" id="tbh-tocbtn" class="tbh-tocbtn" aria-controls="tbh-toc">☰ <?php _e( 'Inhalt', 'club-manager' ); ?></button>
            <?php if ( $html === '' ): ?><div class="notice notice-warning"><p><?php _e( 'Die Hilfe-Datei fehlt (docs/handbuch/handbuch-web.html). Bitte das Plugin-Paket vollständig hochladen.', 'club-manager' ); ?></p></div>
            <?php else: ?><div class="tbh-wrap"><?php echo $html; // eigene, mit dem Plugin ausgelieferte Datei (aus handbuch.md erzeugt) ?></div><?php endif; ?>
        </div>
        <style>
            .tbh-bar{position:sticky;top:32px;z-index:5;background:#f0f0f1;padding:10px 0;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
            #tbh-q{width:min(480px,100%);font-size:15px;padding:6px 10px}
            .tbh-meta{display:none}
            .tbh-wrap{display:grid;grid-template-columns:290px minmax(0,1fr);gap:24px;align-items:start}
            .tbh-toc{grid-column:1;grid-row:1}.tbh-body{grid-column:2;grid-row:1}
            .tbh-tocbtn,.tbh-tocclose{display:none}
            .tbh-toc{position:sticky;top:96px;max-height:calc(100vh - 120px);overflow:auto;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:10px 12px;font-size:13px}
            .tbh-toc ul{margin:0}.tbh-toc li{margin:2px 0}.tbh-toc li.l1{font-weight:600;margin-top:8px}.tbh-toc li.l2{padding-left:14px}.tbh-toc a{text-decoration:none}.tbh-toc li.tbh-off{display:none}
            .tbh-body{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:8px 28px 28px;max-width:900px;font-size:14px;line-height:1.6}
            .tbh-body h1{font-size:22px;color:#b01c2e;border-bottom:2px solid #b01c2e;padding-bottom:6px;margin-top:34px;scroll-margin-top:100px}
            .tbh-body h2{font-size:17px;margin-top:24px;scroll-margin-top:100px}.tbh-body h3{scroll-margin-top:100px}
            .tbh-body .num{color:#8c8f94;margin-right:8px;font-weight:400}
            .tbh-body table{border-collapse:collapse;width:100%;margin:10px 0;font-size:13px}.tbh-body th,.tbh-body td{border:1px solid #dcdcde;padding:5px 8px;text-align:left;vertical-align:top}.tbh-body th{background:#f6f7f7}
            .tbh-body .admonition{border-left:4px solid #2271b1;background:#f0f6fc;padding:6px 12px;margin:12px 0;border-radius:4px}.tbh-body .admonition.warning{border-color:#d63638;background:#fcf0f1}.tbh-body .admonition.tip{border-color:#00a32a;background:#edfaef}.tbh-body .admonition-title{font-weight:600;margin:4px 0}
            .tbh-body code{background:#f0f0f1;padding:1px 4px;border-radius:3px}
            .tbh-body mark{background:#fff3a3;padding:0 1px}.tbh-body .tbh-hide{display:none}
            .tbh-body :target{background:#fff8e5}
            /* Schmale Bildschirme: Text in voller Breite, das Inhaltsverzeichnis öffnet der Knopf „☰ Inhalt“ als Vollbild-Auswahl */
            @media (max-width:900px){
                .tbh-wrap{grid-template-columns:minmax(0,1fr)}.tbh-toc,.tbh-body{grid-column:1}.tbh-body{padding:4px 16px 24px}
                .tbh-bar{position:static}
                .tbh-body h1,.tbh-body h2,.tbh-body h3{scroll-margin-top:60px}
                .tbh-toc{display:none;position:static;max-height:none}
                .tbh-toc.open{display:block;position:fixed;top:0;left:0;right:0;bottom:0;z-index:100000;max-height:none;border:0;border-radius:0;padding:12px 16px 90px;font-size:15px;overflow:auto}
                .tbh-toc.open li{margin:6px 0}.tbh-toc.open li.l1{margin-top:14px}
                .tbh-tocclose{display:block;position:sticky;top:0;width:100%;margin:0 0 6px;padding:12px;background:#b01c2e;color:#fff;border:0;border-radius:8px;font-size:15px;font-weight:600}
                .tbh-tocbtn{display:block;position:fixed;right:14px;bottom:18px;bottom:calc(18px + env(safe-area-inset-bottom,0px));z-index:99999;padding:11px 16px;background:#b01c2e;color:#fff;border:0;border-radius:24px;font-size:15px;font-weight:600;box-shadow:0 3px 12px rgba(0,0,0,.3)}
            }
            @media (max-width:782px){.tbh-bar{padding:8px 0}}
        </style>
        <script>
        (function(){
            var q=document.getElementById('tbh-q'),body=document.querySelector('.tbh-body'),hits=document.getElementById('tbh-hits');if(!q||!body)return;
            // Abschnitte bilden: jede h1/h2 mit allem bis zur nächsten Überschrift
            var secs=[],cur=null;[].slice.call(body.children).forEach(function(el){if(/^H[12]$/.test(el.tagName)){cur={h:el,els:[el]};secs.push(cur);}else if(cur){cur.els.push(el);}});
            secs.forEach(function(s){s.text=s.els.map(function(e){return e.textContent;}).join(' ').toLowerCase();s.html=s.els.map(function(e){return e.innerHTML;});});
            var toc=[].slice.call(document.querySelectorAll('.tbh-toc li'));
            function esc(t){return t.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');}
            var timer;q.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(run,200);});
            function run(){
                var t=q.value.trim().toLowerCase(),n=0,shown={};
                secs.forEach(function(s){s.els.forEach(function(e,i){e.innerHTML=s.html[i];});});
                if(t.length<3){secs.forEach(function(s){s.els.forEach(function(e){e.classList.remove('tbh-hide');});});toc.forEach(function(li){li.classList.remove('tbh-off');});hits.textContent='';return;}
                var re=new RegExp('('+esc(t)+')','gi');
                secs.forEach(function(s){var ok=s.text.indexOf(t)>=0;if(ok){n++;shown[s.h.id]=1;}
                    s.els.forEach(function(e){e.classList.toggle('tbh-hide',!ok);if(ok&&e.tagName!=='TABLE'){e.innerHTML=e.innerHTML.replace(/(>|^)([^<]+)(?=<|$)/g,function(m,a,b){return a+b.replace(re,'<mark>$1</mark>');});}});});
                toc.forEach(function(li){var a=li.querySelector('a');li.classList.toggle('tbh-off',!shown[a.getAttribute('href').slice(1)]);});
                hits.textContent=n?n+' Abschnitt'+(n>1?'e':'')+' gefunden':'Nichts gefunden';
                var first=document.querySelector('.tbh-body mark');if(first)first.scrollIntoView({block:'center'});
            }
            // Inhaltsverzeichnis auf schmalen Bildschirmen: Knopf „☰ Inhalt“ öffnet es als Vollbild, Antippen eines Eintrags schließt es
            var tocEl=document.querySelector('.tbh-toc'),tocBtn=document.getElementById('tbh-tocbtn');
            if(tocEl&&tocBtn){
                tocEl.id='tbh-toc';
                var cl=document.createElement('button');cl.type='button';cl.className='tbh-tocclose';cl.textContent='✕ <?php echo esc_js( __( 'Schließen', 'club-manager' ) ); ?>';tocEl.insertBefore(cl,tocEl.firstChild);
                tocBtn.addEventListener('click',function(){tocEl.classList.add('open');tocEl.scrollTop=0;});
                cl.addEventListener('click',function(){tocEl.classList.remove('open');});
                tocEl.addEventListener('click',function(e){if(e.target.closest('a'))tocEl.classList.remove('open');});
            }
            // Sprung aus dem Hilfe-Knopf: Abschnitt kurz hervorheben
            if(location.hash){var el=document.getElementById(location.hash.slice(1));if(el)setTimeout(function(){el.scrollIntoView();},50);}
        })();
        </script>
        <?php
    }
}
