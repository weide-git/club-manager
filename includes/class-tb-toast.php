<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Rückmeldungen sichtbar machen. Meldungen („Gespeichert“, Fehler, …) stehen oben auf der Seite; wer weiter unten
 * einen Knopf gedrückt hat, sieht sie sonst nicht. Backend: Liegt eine Erfolgs-/Fehler-/Warnmeldung außerhalb des
 * sichtbaren Bereichs, erscheint sie zusätzlich als Hinweis am unteren Bildschirmrand (auch bei Rückmeldungen, die ohne
 * Neuladen eingeblendet werden, z. B. Testmail). Erfolg blendet sich aus, Fehler bleiben bis zum Schließen. Webseite
 * (Mitgliederbereich, Helfer-Bereich): Die Seite scrollt zur Meldung.
 */
class TB_Toast {

    private static $front_done = false;

    public static function init() {
        add_action( 'admin_footer', [ __CLASS__, 'admin_script' ], 5 );
    }

    /** Nur auf Club-Manager-Seiten. */
    public static function admin_script() {
        $p = sanitize_key( $_GET['page'] ?? '' );
        if ( strpos( $p, 'tennis-' ) !== 0 ) return;
        ?>
<style id="tb-toast-css">
#tb-toasts{position:fixed;left:50%;transform:translateX(-50%);bottom:calc(22px + env(safe-area-inset-bottom,0px));z-index:100001;display:flex;flex-direction:column;gap:8px;width:min(640px,calc(100vw - 24px));pointer-events:none}
.tb-toast{pointer-events:auto;display:flex;align-items:flex-start;gap:10px;background:#fff;border:1px solid #c3c4c7;border-left-width:6px;border-radius:8px;box-shadow:0 6px 24px rgba(0,0,0,.28);padding:12px 14px;font-size:14px;line-height:1.45;color:#1d2327;animation:tbtoast .22s ease-out}
.tb-toast-success{border-left-color:#00a32a}.tb-toast-warning{border-left-color:#dba617}.tb-toast-error{border-left-color:#d63638;background:#fcf0f1}
.tb-toast-i{font-weight:700;font-size:16px;line-height:1.3}.tb-toast-success .tb-toast-i{color:#00a32a}.tb-toast-warning .tb-toast-i{color:#996800}.tb-toast-error .tb-toast-i{color:#d63638}
.tb-toast-t{flex:1;cursor:pointer;word-break:break-word}.tb-toast-t small{display:block;color:#646970;margin-top:2px}
.tb-toast-x{background:none;border:0;font-size:22px;line-height:1;cursor:pointer;color:#50575e;padding:0 4px}
@keyframes tbtoast{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
@media (prefers-reduced-motion:reduce){.tb-toast{animation:none}}
</style>
<script id="tb-toast-js">
(function(){
    var MS = window.tbToastMs || { success: 10000, warning: 15000 };
    var SEL = '#wpbody-content .notice, #wpbody-content div.updated, #wpbody-content div.error';
    var seen = new WeakSet(), box = null;
    var HINT = <?php echo wp_json_encode( __( 'Antippen: zur Meldung springen', 'club-manager' ) ); ?>;
    var CLOSE = <?php echo wp_json_encode( __( 'Schließen', 'club-manager' ) ); ?>;
    function kind(el){
        var c = el.classList;
        if ( c.contains('inline') || c.contains('update-nag') || c.contains('notice-info') || c.contains('tb-no-toast') ) return '';
        if ( c.contains('notice-error') || c.contains('error') ) return 'error';
        if ( c.contains('notice-warning') ) return 'warning';
        if ( c.contains('notice-success') || c.contains('updated') ) return 'success';
        return '';
    }
    function hidden(el){ if ( el.closest('[hidden]') ) return true; var cs = window.getComputedStyle(el); return cs.display === 'none' || cs.visibility === 'hidden'; }
    function inView(el){ var r = el.getBoundingClientRect(), vh = window.innerHeight || document.documentElement.clientHeight; return r.top >= 36 && r.bottom <= vh; }
    function text(el){ var c = el.cloneNode(true); [].forEach.call(c.querySelectorAll('.notice-dismiss,script,style,.screen-reader-text'), function(n){ n.remove(); }); return (c.textContent || '').replace(/\s+/g, ' ').trim(); }
    function container(){ if ( box ) return box; box = document.createElement('div'); box.id = 'tb-toasts'; document.body.appendChild(box); return box; }
    function show(el){
        var k = kind(el);
        if ( ! k || seen.has(el) || hidden(el) || inView(el) ) return;
        var msg = text(el); if ( ! msg ) return;
        seen.add(el);
        var c = container();
        if ( [].some.call(c.children, function(x){ return x.getAttribute('data-msg') === msg; }) ) return;
        if ( c.children.length >= 3 ) c.removeChild(c.firstChild);
        var d = document.createElement('div');
        d.className = 'tb-toast tb-toast-' + k; d.setAttribute('data-msg', msg); d.setAttribute('role', k === 'error' ? 'alert' : 'status');
        d.innerHTML = '<span class="tb-toast-i"></span><span class="tb-toast-t" title=""></span><button type="button" class="tb-toast-x"></button>';
        d.querySelector('.tb-toast-i').textContent = { success: '✓', warning: '⚠', error: '✕' }[k];
        var t = d.querySelector('.tb-toast-t'); t.textContent = msg.length > 400 ? msg.slice(0, 397) + '…' : msg; t.title = HINT;
        var x = d.querySelector('.tb-toast-x'); x.textContent = '×'; x.setAttribute('aria-label', CLOSE); x.title = CLOSE;
        function close(){ if ( d.parentNode ) d.parentNode.removeChild(d); }
        x.addEventListener('click', close);
        t.addEventListener('click', function(){ el.scrollIntoView({ behavior: 'smooth', block: 'center' }); close(); });
        c.appendChild(d);
        var ms = k === 'success' ? MS.success : ( k === 'warning' ? MS.warning : 0 );
        if ( ms ) setTimeout(close, ms);
    }
    function scan(){ [].forEach.call(document.querySelectorAll(SEL), show); }
    // 1) Meldungen, die beim Laden der Seite schon da sind (z. B. wenn der Browser die Scroll-Position wiederherstellt)
    if ( document.readyState === 'complete' ) setTimeout(scan, 300); else window.addEventListener('load', function(){ setTimeout(scan, 300); });
    // 2) Meldungen, die später eingeblendet werden (Ajax, z. B. Testmail, Verbindungstest)
    var root = document.getElementById('wpbody-content') || document.body;
    new MutationObserver(function(muts){
        muts.forEach(function(m){ [].forEach.call(m.addedNodes, function(n){
            if ( n.nodeType !== 1 ) return;
            if ( n.matches && n.matches('.notice, div.updated, div.error') ) show(n);
            if ( n.querySelectorAll ) [].forEach.call(n.querySelectorAll('.notice, div.updated, div.error'), show);
        }); });
    }).observe(root, { childList: true, subtree: true });
})();
</script>
        <?php
    }

    /** Webseite: zur Meldung scrollen, wenn sie außerhalb des sichtbaren Bereichs liegt (einmal je Seite ausgeben). */
    public static function frontend_script() {
        if ( self::$front_done ) return '';
        self::$front_done = true;
        return '<script>(function(){var s=".tbp-box.ok,.tbp-box.err,.tbha-ok,.tbha-err";function go(){var e=document.querySelector(s);if(!e)return;var r=e.getBoundingClientRect(),vh=window.innerHeight||document.documentElement.clientHeight;if(r.top<60||r.bottom>vh)e.scrollIntoView({behavior:"smooth",block:"center"});}if(document.readyState==="complete")setTimeout(go,150);else window.addEventListener("load",function(){setTimeout(go,150);});})();</script>';
    }
}
