<?php if ( ! defined('ABSPATH') ) exit;
global $wpdb;
$is_admin = current_user_can('administrator');
$tabs = [ 'capture' => 'Ablesung erfassen', 'backfill' => 'Nachträglich erfassen', 'history' => 'Verlauf', 'report' => 'Auswertung' ] + ( $is_admin ? [ 'meters' => 'Zähler', 'settings' => 'Einstellungen & Fotos' ] : [] );
$tab = sanitize_key( $_GET['tab'] ?? 'capture' ); if ( ! isset( $tabs[ $tab ] ) ) $tab = 'capture';
$all_meters    = TB_Meters::get_meters( false );
$active_meters = TB_Meters::get_meters( true );
$sel = absint( $_GET['meter'] ?? 0 );
$nonce_url = fn( $action, $args = [] ) => wp_nonce_url( add_query_arg( array_merge( [ 'action' => $action ], $args ), admin_url('admin-post.php') ), $action );
$fmt = fn( $v ) => TB_Meters::fmt( $v );
$ocr = TB_Meter_Reader::enabled();
$ocr_nonce = wp_create_nonce( 'tb_meter_ocr' );
?>
<div class="wrap tb-admin">
<h1>📟 <?php _e('Zählerstände', 'club-manager'); ?></h1>
<h2 class="nav-tab-wrapper">
    <?php foreach ( $tabs as $k => $label ): ?><a href="<?php echo esc_url( admin_url('admin.php?page=tennis-meters&tab=' . $k) ); ?>" class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?>
</h2>
<?php if ( ! empty($_GET['models_ok']) ): ?><div class="notice notice-success is-dismissible"><p><?php printf( esc_html__('%d Gemini-Modelle von Google abgerufen. Bitte im Feld „Modell“ wählen und speichern (empfohlen: ein Flash-Modell).','club-manager'), (int) $_GET['models_ok'] ); ?></p></div><?php endif; ?>
<?php if ( ! empty($_GET['ocr_ok']) ): ?><div class="notice notice-success is-dismissible"><p><?php printf( esc_html__('Verbindung zum KI-Dienst funktioniert (%s).','club-manager'), esc_html( TB_Meter_Reader::provider_label() ) ); ?></p></div><?php endif; ?>
<?php if ( ! empty($_GET['saved']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.','club-manager'); ?></p></div><?php endif; ?>

<script>
/* Liest das Aufnahmedatum (YYYY-MM-DD) aus einem JPEG im Browser; null, wenn nicht vorhanden. */
window.tbExifDate = function (file) {
    return new Promise(function (resolve) {
        const fr = new FileReader();
        fr.onload = function () {
            try {
                const v = new DataView(fr.result), len = v.byteLength;
                if (v.getUint16(0) !== 0xFFD8) return resolve(null);
                let p = 2;
                while (p + 4 <= len && v.getUint8(p) === 0xFF) {
                    const mk = v.getUint8(p + 1);
                    if (mk === 0xD9 || mk === 0xDA) break;
                    const size = v.getUint16(p + 2);
                    if (mk === 0xE1 && v.getUint32(p + 4) === 0x45786966) {
                        const t = p + 10, le = v.getUint16(t) === 0x4949;
                        const u16 = o => v.getUint16(t + o, le), u32 = o => v.getUint32(t + o, le);
                        const find = (ifd, tag) => { const n = Math.min(u16(ifd), 200); for (let i = 0; i < n; i++) { const e = ifd + 2 + i * 12; if (u16(e) === tag) return { count: u32(e + 4), value: u32(e + 8) }; } return null; };
                        const str = en => { if (!en || en.count < 19) return null; let s = ''; for (let i = 0; i < 19; i++) s += String.fromCharCode(v.getUint8(t + en.value + i)); const m = s.match(/^(\d{4}):(\d{2}):(\d{2})/); return m ? m[1] + '-' + m[2] + '-' + m[3] : null; };
                        const ifd0 = u32(4), ex = find(ifd0, 0x8769);
                        let d = ex ? (str(find(ex.value, 0x9003)) || str(find(ex.value, 0x9004))) : null;
                        return resolve(d || str(find(ifd0, 0x0132)));
                    }
                    p += 2 + size;
                }
                resolve(null);
            } catch (e) { resolve(null); }
        };
        fr.onerror = function () { resolve(null); };
        fr.readAsArrayBuffer(file.slice(0, 262144));
    });
};
window.tbDownscale = function (file, maxEdge) {   /* verkleinerte JPEG-Kopie fürs Auslesen (schnell, spart Kosten) */
    return new Promise(function (resolve) {
        const img = new Image(), url = URL.createObjectURL(file);
        img.onload = function () {
            const k = Math.min(1, maxEdge / Math.max(img.width, img.height)), c = document.createElement('canvas');
            c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            c.toBlob(function (b) { URL.revokeObjectURL(url); resolve(b || file); }, 'image/jpeg', 0.85);
        };
        img.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
        img.src = url;
    });
};
window.tbFileDate = function (file) {   /* Aufnahmedatum aus Foto, sonst Dateidatum des Geräts */
    return window.tbExifDate(file).then(function (d) {
        if (d) return { date: d, source: 'exif' };
        if (file.lastModified && Date.now() - file.lastModified > 86400000) return { date: new Date(file.lastModified).toISOString().slice(0, 10), source: 'file' };
        return { date: '', source: '' };
    });
};
</script>
<?php if ( $tab === 'capture' ): ?>
    <?php if ( ! $active_meters ): ?>
        <p><?php echo $is_admin ? sprintf( esc_html__('Es ist noch kein Zähler angelegt. Lege ihn im Reiter %s an.','club-manager'), '<a href="' . esc_url( admin_url('admin.php?page=tennis-meters&tab=meters') ) . '">' . esc_html__('Zähler','club-manager') . '</a>' ) : esc_html__('Es ist noch kein Zähler angelegt. Bitte einen Administrator bitten, die Zähler anzulegen.','club-manager'); ?></p>
    <?php else: ?>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" enctype="multipart/form-data" style="max-width:560px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:16px 20px">
        <?php wp_nonce_field('tb_meter_add_reading'); ?><input type="hidden" name="action" value="tb_meter_add_reading">
        <p><label><strong><?php _e('Zähler','club-manager'); ?></strong><br>
            <select name="meter_id" id="tb-m-sel" required style="width:100%;font-size:16px;padding:6px">
                <?php foreach ( $active_meters as $m ): $l = TB_Meters::last_reading( $m->id ); ?>
                <option value="<?php echo (int) $m->id; ?>" data-unit="<?php echo esc_attr($m->unit); ?>" data-photo="<?php echo (int) $m->photo_required; ?>" data-last="<?php echo esc_attr( $l ? sprintf( __('Letzter Stand: %1$s %2$s am %3$s','club-manager'), $fmt($l->reading_value), $m->unit, date_i18n('d.m.Y', strtotime($l->reading_date)) ) : __('Noch keine Ablesung','club-manager') ); ?>" <?php selected($sel,(int)$m->id); ?>><?php echo esc_html( $m->name . ( $m->location ? ' – ' . $m->location : '' ) ); ?></option>
                <?php endforeach; ?>
            </select></label><br><span class="description" id="tb-m-last"></span></p>
        <p style="display:flex;gap:12px;flex-wrap:wrap">
            <label style="flex:1;min-width:150px"><strong><?php _e('Datum','club-manager'); ?></strong><br><input type="date" name="date" value="<?php echo esc_attr( current_time('Y-m-d') ); ?>" max="<?php echo esc_attr( current_time('Y-m-d') ); ?>" required style="width:100%;font-size:16px;padding:6px"></label>
            <label style="flex:1;min-width:150px"><strong><?php _e('Zählerstand','club-manager'); ?></strong> <span id="tb-m-unit" class="description"></span><br><input type="text" name="value" inputmode="decimal" autocomplete="off" required placeholder="12345,678" value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_GET['v'] ?? '' ) ) ); ?>" style="width:100%;font-size:18px;padding:6px">
                <?php if ( ! empty( $_GET['unusual'] ) ): ?><br><label style="color:#b32d2e"><input type="checkbox" name="confirm_unusual" value="1"> <?php _e('Wert stimmt trotzdem','club-manager'); ?></label><?php endif; ?></label>
        </p>
        <p><label><strong><?php _e('Art','club-manager'); ?></strong><br><select name="kind" style="width:100%;padding:6px">
            <?php foreach ( TB_Meters::KINDS as $k => $label ): ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?>
        </select></label><br><span class="description"><?php _e('Normalerweise „Ablesung“. Nur bei einem Zählerwechsel erst „Endstand alter Zähler“, danach „Anfangsstand neuer Zähler“ erfassen.','club-manager'); ?></span></p>
        <p><label><strong><?php _e('Foto vom Zähler (Beleg)','club-manager'); ?></strong> <span id="tb-m-photo-req" class="description"></span><br><span style="display:flex;gap:8px;flex-wrap:wrap;margin:4px 0"><button type="button" class="button" id="tb-m-cam" style="display:none">📷 <?php _e('Foto aufnehmen','club-manager'); ?></button><button type="button" class="button" id="tb-m-pick">🖼 <?php _e('Vorhandenes Foto wählen','club-manager'); ?></button></span>
            <input type="file" id="tb-m-cam-in" accept="image/*" capture="environment" style="display:none">
            <input type="file" name="photo" id="tb-m-photo" accept="image/*" style="width:100%"></label>
            <input type="hidden" name="photo_lm" id="tb-m-lm" value="">
            <span id="tb-m-suggest" class="description" style="display:none;color:#1a5fa8"></span>
            <?php if ( $ocr ): ?><br><button type="button" id="tb-m-ocr" class="button" style="display:none;margin-top:6px">🔍 <?php _e('Zählerstand vom Foto lesen (KI)','club-manager'); ?></button> <span id="tb-m-ocr-msg" style="display:block;margin-top:4px"></span><?php endif; ?></p>
        <p><label><strong><?php _e('Notiz (optional)','club-manager'); ?></strong><br><input type="text" name="note" maxlength="255" style="width:100%;padding:6px"></label></p>
        <button type="submit" class="button button-primary button-hero"><?php _e('Zählerstand speichern','club-manager'); ?></button>
    </form>
    <script>
    (function () {
        const sel = document.getElementById('tb-m-sel');
        function upd() {
            const o = sel.options[sel.selectedIndex];
            document.getElementById('tb-m-last').textContent = o.dataset.last || '';
            document.getElementById('tb-m-unit').textContent = o.dataset.unit ? '(' + o.dataset.unit + ')' : '';
            document.getElementById('tb-m-photo-req').textContent = o.dataset.photo === '1' ? '– <?php echo esc_js(__('Pflicht bei diesem Zähler','club-manager')); ?>' : '';
        }
        sel.addEventListener('change', upd); upd();
        const photo = document.getElementById('tb-m-photo'), box = document.getElementById('tb-m-suggest'), dateIn = document.querySelector('input[name=date]');
        // Kamera ODER vorhandenes Foto: Die Kamera-Aufnahme wird in das eigentliche Feld übernommen (nur wenn der Browser das kann)
        (function () {
            const cam = document.getElementById('tb-m-cam'), camIn = document.getElementById('tb-m-cam-in');
            document.getElementById('tb-m-pick').addEventListener('click', () => photo.click());
            let canCopy = false; try { canCopy = typeof DataTransfer !== 'undefined' && !!new DataTransfer().items; } catch (x) {}
            if (!canCopy) return;
            cam.style.display = '';
            cam.addEventListener('click', () => camIn.click());
            camIn.addEventListener('change', function () {
                if (!camIn.files.length) return;
                const dt = new DataTransfer(); dt.items.add(camIn.files[0]); photo.files = dt.files;
                photo.dispatchEvent(new Event('change', { bubbles: true }));
                camIn.value = '';
            });
        })();
        <?php if ( $ocr ): ?>
        const ocrBtn = document.getElementById('tb-m-ocr'), ocrMsg = document.getElementById('tb-m-ocr-msg'), valueIn = document.querySelector('input[name=value]');
        ocrBtn.addEventListener('click', async function () {
            const f = photo.files[0]; if (!f) return;
            ocrBtn.disabled = true; ocrMsg.style.color = '#555'; ocrMsg.textContent = '<?php echo esc_js(__('Foto wird ausgewertet …','club-manager')); ?>';
            const fd = new FormData();
            fd.append('action', 'tb_meter_read_upload'); fd.append('nonce', <?php echo wp_json_encode( $ocr_nonce ); ?>); fd.append('meter_id', sel.value); fd.append('date', dateIn.value);
            fd.append('photo', await window.tbDownscale(f, 1400), 'zaehler.jpg');
            try {
                const res = await (await fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
                if (!res.success) { ocrMsg.style.color = '#b32d2e'; ocrMsg.textContent = (res.data && res.data.message) || 'Fehler'; }
                else {
                    const d = res.data;
                    if (d.value_text) { valueIn.value = d.value_text; valueIn.style.background = '#fff8d6'; }
                    const lvl = { high: '<?php echo esc_js(__('Sicherheit: hoch','club-manager')); ?>', medium: '<?php echo esc_js(__('Sicherheit: mittel','club-manager')); ?>', low: '<?php echo esc_js(__('Sicherheit: gering','club-manager')); ?>' }[d.confidence] || '';
                    ocrMsg.style.color = d.warning ? '#b45309' : '#1a7f37';
                    ocrMsg.textContent = (d.value_text ? '<?php echo esc_js(__('Vorschlag der KI:','club-manager')); ?> ' + d.value_text + ' (' + lvl + '). <?php echo esc_js(__('Bitte mit dem Foto vergleichen.','club-manager')); ?> ' : '') + (d.note ? d.note + ' ' : '') + (d.warning ? '⚠ ' + d.warning : '');
                }
            } catch (x) { ocrMsg.style.color = '#b32d2e'; ocrMsg.textContent = '<?php echo esc_js(__('Verbindungsfehler.','club-manager')); ?>'; }
            ocrBtn.disabled = false;
        });
        valueIn.addEventListener('input', function () { valueIn.style.background = ''; });
        photo.addEventListener('change', function () { ocrBtn.style.display = photo.files.length ? 'inline-block' : 'none'; ocrMsg.textContent = ''; });
        <?php endif; ?>
        photo.addEventListener('change', function () {
            box.style.display = 'none'; box.textContent = '';
            const f = photo.files[0];
            document.getElementById('tb-m-lm').value = f && f.lastModified ? f.lastModified : '';
            if (!f) return;
            window.tbFileDate(f).then(function (r) {
                if (!r.date || r.date === dateIn.value) return;
                const nice = r.date.split('-').reverse().join('.');
                box.innerHTML = (r.source === 'exif' ? '<?php echo esc_js(__('Das Foto wurde am','club-manager')); ?> ' : '<?php echo esc_js(__('Die Fotodatei ist vom','club-manager')); ?> ') + nice + ' <?php echo esc_js(__('aufgenommen/erstellt.','club-manager')); ?> <a href="#" id="tb-m-take"><?php echo esc_js(__('Als Datum der Ablesung übernehmen','club-manager')); ?></a>';
                box.style.display = 'block';
                document.getElementById('tb-m-take').addEventListener('click', function (e) { e.preventDefault(); dateIn.value = r.date; box.style.display = 'none'; });
            });
        });
    })();
    </script>
    <h2 style="margin-top:26px"><?php _e('Zuletzt erfasst','club-manager'); ?></h2>
    <table class="widefat striped" style="max-width:760px"><thead><tr><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Zähler','club-manager'); ?></th><th><?php _e('Stand','club-manager'); ?></th><th><?php _e('Foto','club-manager'); ?></th></tr></thead><tbody>
    <?php $recent = TB_Meters::recent( 10 ); if ( ! $recent ): ?><tr><td colspan="4"><?php _e('Noch nichts erfasst.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $recent as $r ): ?><tr><td><?php echo esc_html( date_i18n('d.m.Y', strtotime($r->reading_date)) ); ?></td><td><?php echo esc_html($r->name); ?></td><td><?php echo esc_html( $fmt($r->reading_value) . ' ' . $r->unit ); ?></td><td><?php echo $r->photo_id ? '<a target="_blank" href="' . esc_url( TB_Media::url($r->photo_id) ) . '">📷</a>' : '—'; ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>

<?php elseif ( $tab === 'backfill' ): ?>
    <?php $batch = array_filter( array_map( 'absint', explode( ',', (string) ( $_GET['batch'] ?? '' ) ) ) ); $pending = $batch ? TB_Meters::pending_media( $batch ) : []; $no_photo = ( $pending && $sel ) ? TB_Meters::readings_without_photo( $sel ) : []; ?>
    <?php if ( ! empty($_GET['done']) ): ?><div class="notice notice-success is-dismissible"><p><?php printf( esc_html__('%d Ablesung(en) gespeichert.','club-manager'), absint($_GET['done']) ); ?></p></div><?php endif; ?>
    <?php if ( ! $active_meters ): ?><p><?php _e('Es ist noch kein Zähler angelegt.','club-manager'); ?></p>
    <?php elseif ( ! $pending ): ?>
        <p class="description" style="max-width:760px"><?php _e('Für zurückliegende Ablesungen: Wähle den Zähler und ziehe die Fotos in das Feld (oder wähle sie aus). Die Fotos werden nacheinander hochgeladen, beliebig viele (empfohlen: bis etwa 60 pro Durchgang). Das Aufnahmedatum wird aus den Foto-Daten gelesen und im nächsten Schritt vorgeschlagen; den Zählerstand liest du vom Foto ab und trägst ihn ein.','club-manager'); ?></p>
        <?php $max_file = TB_Status::upload_limit(); ?>
        <form method="post" id="tb-bf-form" action="<?php echo admin_url('admin-post.php'); ?>" enctype="multipart/form-data" style="max-width:640px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:16px 20px">
            <?php wp_nonce_field('tb_meter_backfill_upload'); ?><input type="hidden" name="action" value="tb_meter_backfill_upload"><input type="hidden" name="lm" id="tb-bf-lm" value="">
            <p><label><strong><?php _e('Zähler','club-manager'); ?></strong><br><select name="meter_id" id="tb-bf-meter" required style="width:100%;padding:6px"><?php foreach ( $active_meters as $m ): ?><option value="<?php echo (int)$m->id; ?>" <?php selected($sel,(int)$m->id); ?>><?php echo esc_html($m->name); ?></option><?php endforeach; ?></select></label></p>
            <div id="tb-bf-drop" style="border:2px dashed #9aa5b1;border-radius:8px;padding:16px;text-align:center;background:#fff;margin:6px 0">
                <p style="margin:0 0 8px"><strong><?php _e('Fotos hierher ziehen','club-manager'); ?></strong> <?php _e('oder auswählen:','club-manager'); ?></p>
                <input type="file" name="photos[]" id="tb-bf-files" accept="image/*" multiple required>
            </div>
            <ul id="tb-bf-list" style="margin:8px 0;max-height:220px;overflow:auto;font-size:13px"></ul>
            <div id="tb-bf-progress" style="display:none;margin:8px 0"><div style="background:#e5e5e5;border-radius:4px;height:12px;overflow:hidden"><div id="tb-bf-bar" style="background:#2D6A3F;height:12px;width:0"></div></div><span id="tb-bf-text" class="description"></span></div>
            <p class="description"><?php printf( esc_html__('Einzelfoto höchstens %s MB (Servergrenze). Fotos, die per Messenger (z. B. WhatsApp) verschickt wurden, enthalten meist kein Aufnahmedatum – dort bitte das Datum selbst eintragen.','club-manager'), number_format_i18n( $max_file / 1048576, 0 ) ); ?></p>
            <button type="submit" id="tb-bf-go" class="button button-primary"><?php _e('Fotos hochladen und weiter','club-manager'); ?></button>
        </form>
        <script>
        (function () {
            const form = document.getElementById('tb-bf-form'), input = document.getElementById('tb-bf-files'), list = document.getElementById('tb-bf-list'),
                  drop = document.getElementById('tb-bf-drop'), go = document.getElementById('tb-bf-go'), MAX = <?php echo (int) $max_file; ?>, LIMIT = 60;
            let files = [];
            const mb = n => (n / 1048576).toFixed(1).replace('.', ',') + ' MB';
            function render() {
                list.innerHTML = '';
                files.forEach(function (f) {
                    const li = document.createElement('li');
                    li.textContent = f.name + ' (' + mb(f.size) + ')' + (f.size > MAX ? ' – <?php echo esc_js(__('zu groß, wird übersprungen','club-manager')); ?>' : '');
                    if (f.size > MAX) li.style.color = '#b32d2e';
                    f._li = li; list.appendChild(li);
                });
            }
            function take(fl) { files = Array.from(fl).filter(f => /^image\//.test(f.type) || /\.(jpe?g|png|webp|heic)$/i.test(f.name)).slice(0, LIMIT); render(); }
            input.addEventListener('change', () => take(input.files));
            ['dragover', 'dragenter'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.style.background = '#eef6ee'; }));
            ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.style.background = '#fff'; }));
            drop.addEventListener('drop', function (e) { take(e.dataTransfer.files); try { input.files = e.dataTransfer.files; } catch (x) {} });
            form.addEventListener('submit', async function (e) {
                if (!files.length) return;                       // ohne Auswahl normales Formular (Hinweis des Browsers)
                e.preventDefault();
                go.disabled = true; input.disabled = true;
                document.getElementById('tb-bf-progress').style.display = 'block';
                const meter = document.getElementById('tb-bf-meter').value, ids = [], errs = [];
                for (let i = 0; i < files.length; i++) {
                    const f = files[i];
                    document.getElementById('tb-bf-text').textContent = (i + 1) + ' / ' + files.length + ' – ' + f.name;
                    if (f.size > MAX) { errs.push(f.name + ': zu groß (' + mb(f.size) + ')'); f._li.textContent = '✖ ' + f.name; continue; }
                    const fd = new FormData();
                    fd.append('action', 'tb_meter_backfill_file'); fd.append('nonce', '<?php echo esc_js( wp_create_nonce('tb_meter_backfill_ajax') ); ?>');
                    fd.append('lm', f.lastModified || ''); fd.append('photo', f, f.name);
                    try {
                        const res = await (await fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
                        if (res.success) { ids.push(res.data.id); f._li.textContent = '✔ ' + f.name; f._li.style.color = '#1a7f37'; }
                        else { errs.push(f.name + ': ' + ((res.data && res.data.message) || 'Fehler')); f._li.textContent = '✖ ' + f.name + ' – ' + ((res.data && res.data.message) || ''); f._li.style.color = '#b32d2e'; }
                    } catch (x) { errs.push(f.name + ': Verbindungsfehler'); f._li.textContent = '✖ ' + f.name; f._li.style.color = '#b32d2e'; }
                    document.getElementById('tb-bf-bar').style.width = Math.round((i + 1) / files.length * 100) + '%';
                }
                if (!ids.length) { go.disabled = false; input.disabled = false; document.getElementById('tb-bf-text').textContent = '<?php echo esc_js(__('Es konnte kein Foto hochgeladen werden.','club-manager')); ?> ' + errs.join(' | '); return; }
                let url = <?php echo wp_json_encode( admin_url('admin.php?page=tennis-meters&tab=backfill') ); ?> + '&meter=' + meter + '&batch=' + ids.join(',');
                if (errs.length) url += '&error=' + encodeURIComponent('Nicht hochgeladen: ' + errs.join(' | '));
                window.location.href = url;
            });
        })();
        </script>
    <?php else: ?>
        <p class="description" style="max-width:820px"><?php _e('Bitte je Foto wählen: entweder eine neue Ablesung anlegen (Datum prüfen, Zählerstand eintragen) oder das Foto einer vorhandenen Ablesung ohne Foto zuordnen (dann ist kein Stand nötig). Fotos ohne Stand bleiben offen (werden nach einem Tag automatisch entfernt), mit „verwerfen“ löschst du ein Foto sofort. Die Werte werden nach Datum sortiert gespeichert und wie üblich auf Plausibilität geprüft.','club-manager'); ?></p>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('tb_meter_backfill_save'); ?><input type="hidden" name="action" value="tb_meter_backfill_save"><input type="hidden" name="meter_id" value="<?php echo (int) $sel; ?>">
            <?php if ( $ocr ): ?><p><button type="button" id="tb-bf-ocr" class="button">🔍 <?php _e('Stände von den Fotos lesen (KI)','club-manager'); ?></button> <span id="tb-bf-ocr-msg" class="description"></span><br><span class="description"><?php _e('Die Werte erscheinen als gelb markierter Vorschlag und werden nicht automatisch gespeichert – bitte jeden Wert mit dem Foto vergleichen. Zeilen mit Zuordnung zu einer vorhandenen Ablesung werden übersprungen.','club-manager'); ?></span></p><?php endif; ?>
            <table class="widefat striped" id="tb-bf-table" style="max-width:960px"><thead><tr><th><?php _e('Foto','club-manager'); ?></th><th><?php _e('Zuordnung','club-manager'); ?></th><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Zählerstand','club-manager'); ?></th><th><?php _e('Notiz','club-manager'); ?></th><th><?php _e('verwerfen','club-manager'); ?></th></tr></thead><tbody>
            <?php foreach ( $pending as $mid => $md ): [ $sd, $src ] = TB_Meters::suggested_date( $md );
                $pre = 0; if ( $sd ) { $same = array_values( array_filter( $no_photo, fn( $x ) => $x->reading_date === $sd ) ); if ( count( $same ) === 1 ) $pre = (int) $same[0]->id; } ?>
                <tr><td><a href="<?php echo esc_url( TB_Media::url($mid) ); ?>" target="_blank"><img src="<?php echo esc_url( TB_Media::url($mid) ); ?>" alt="" style="width:130px;height:auto;border-radius:4px;border:1px solid #ddd"></a></td>
                    <td style="min-width:190px"><select name="rows[<?php echo (int)$mid; ?>][attach]" style="max-width:230px">
                        <option value="0"><?php _e('➕ Neue Ablesung anlegen','club-manager'); ?></option>
                        <?php foreach ( $no_photo as $x ): ?><option value="<?php echo (int)$x->id; ?>" <?php selected($pre,(int)$x->id); ?>><?php echo esc_html( sprintf( __('📎 Zu vorhandener: %1$s · %2$s','club-manager'), date_i18n('d.m.Y', strtotime($x->reading_date)), TB_Meters::fmt($x->reading_value) ) ); ?></option><?php endforeach; ?>
                    </select><?php if ( $pre ): ?><br><span class="description"><?php _e('passende Ablesung ohne Foto gefunden','club-manager'); ?></span><?php endif; ?></td>
                    <td><input type="date" name="rows[<?php echo (int)$mid; ?>][date]" value="<?php echo esc_attr( $sd ?: current_time('Y-m-d') ); ?>" max="<?php echo esc_attr( current_time('Y-m-d') ); ?>" required><br>
                        <span class="description"><?php echo $src === 'exif' ? esc_html__('Aufnahmedatum laut Foto','club-manager') : ( $src === 'file' ? esc_html__('Dateidatum (unsicher)','club-manager') : esc_html__('unbekannt – bitte prüfen','club-manager') ); ?></span></td>
                    <td><input type="text" name="rows[<?php echo (int)$mid; ?>][value]" inputmode="decimal" autocomplete="off" style="width:130px;font-size:16px" placeholder="<?php echo $pre ? esc_attr__('nicht nötig','club-manager') : '12345,678'; ?>"></td>
                    <td><input type="text" name="rows[<?php echo (int)$mid; ?>][note]" maxlength="255" style="width:100%"></td>
                    <td><input type="checkbox" name="rows[<?php echo (int)$mid; ?>][discard]" value="1"></td></tr>
            <?php endforeach; ?></tbody></table>
            <p><button type="submit" class="button button-primary"><?php _e('Ablesungen speichern','club-manager'); ?></button></p>
        </form>
        <?php if ( $ocr ): ?>
        <script>
        (function () {
            const btn = document.getElementById('tb-bf-ocr'), msg = document.getElementById('tb-bf-ocr-msg');
            btn.addEventListener('click', async function () {
                const rows = Array.from(document.querySelectorAll('#tb-bf-table tbody tr')); btn.disabled = true; let n = 0;
                for (const tr of rows) {
                    const val = tr.querySelector('input[name$="[value]"]'), att = tr.querySelector('select'), dt = tr.querySelector('input[type=date]');
                    const id = (val.name.match(/rows\[(\d+)\]/) || [])[1];
                    if (!id || val.value.trim() !== '' || (att && att.value !== '0')) continue;
                    n++; msg.textContent = '<?php echo esc_js(__('Lese Foto','club-manager')); ?> ' + n + ' …';
                    const fd = new FormData(); fd.append('action', 'tb_meter_read_media'); fd.append('nonce', <?php echo wp_json_encode( $ocr_nonce ); ?>); fd.append('media_id', id); fd.append('meter_id', <?php echo (int) $sel; ?>); fd.append('date', dt ? dt.value : '');
                    let note = tr.querySelector('.tb-ocr-note');
                    if (!note) { note = document.createElement('div'); note.className = 'tb-ocr-note description'; val.parentNode.appendChild(note); }
                    try {
                        const res = await (await fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
                        if (!res.success) { note.style.color = '#b32d2e'; note.textContent = (res.data && res.data.message) || 'Fehler'; if (res.data && /Tageslimit|Limit|Schlüssel/.test(res.data.message || '')) break; continue; }
                        const d = res.data;
                        if (d.value_text) { val.value = d.value_text; val.style.background = '#fff8d6'; }
                        note.style.color = d.warning ? '#b45309' : '#1a7f37';
                        note.textContent = 'KI: ' + ({ high: 'sicher', medium: 'mittel', low: 'unsicher' }[d.confidence] || '') + (d.warning ? ' – ⚠ ' + d.warning : '');
                    } catch (x) { note.style.color = '#b32d2e'; note.textContent = 'Verbindungsfehler'; }
                }
                msg.textContent = n ? '<?php echo esc_js(__('Fertig – bitte alle Vorschläge prüfen.','club-manager')); ?>' : '<?php echo esc_js(__('Nichts zu lesen (alle Zeilen haben schon einen Stand oder eine Zuordnung).','club-manager')); ?>';
                btn.disabled = false;
            });
            document.querySelectorAll('#tb-bf-table input[name$="[value]"]').forEach(i => i.addEventListener('input', () => i.style.background = ''));
        })();
        </script>
        <?php endif; ?>
    <?php endif; ?>

<?php elseif ( $tab === 'history' ): ?>
    <form method="get" style="margin:14px 0"><input type="hidden" name="page" value="tennis-meters"><input type="hidden" name="tab" value="history">
        <select name="meter" onchange="this.form.submit()"><option value="0">— <?php _e('Zähler wählen','club-manager'); ?> —</option>
        <?php foreach ( $all_meters as $m ): ?><option value="<?php echo (int)$m->id; ?>" <?php selected($sel,(int)$m->id); ?>><?php echo esc_html($m->name . ( $m->is_active ? '' : ' (deaktiviert)' )); ?></option><?php endforeach; ?></select>
        <?php if ( $sel ): ?><a class="button" href="<?php echo esc_url( $nonce_url( 'tb_meter_csv', [ 'meter' => $sel ] ) ); ?>">⬇ CSV</a><?php endif; ?>
    </form>
    <?php if ( $sel && ( $meter = TB_Meters::get_meter($sel) ) ):
        $iv = []; foreach ( TB_Meters::intervals($sel) as $i ) $iv[ $i['reading_id'] ] = $i;
        $readings = TB_Meters::readings( $sel, 0, true );
        $media = TB_Media::get_many( array_column( $readings, 'photo_id' ) ); ?>
    <table class="widefat striped tb-responsive-table" style="max-width:980px">
        <thead><tr><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Stand','club-manager'); ?></th><th><?php _e('Art','club-manager'); ?></th><th><?php _e('Verbrauch seit vorher','club-manager'); ?></th><th><?php _e('Foto','club-manager'); ?></th><th><?php _e('Notiz','club-manager'); ?></th><?php if ( $is_admin ): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php if ( ! $readings ): ?><tr><td colspan="7"><?php _e('Noch keine Ablesungen.','club-manager'); ?></td></tr><?php endif; ?>
        <?php foreach ( $readings as $r ): $i = $iv[ $r->id ] ?? null; ?>
            <tr>
                <td><?php echo esc_html( date_i18n('d.m.Y', strtotime($r->reading_date)) ); ?></td>
                <td><strong><?php echo esc_html( $fmt($r->reading_value) . ' ' . $meter->unit ); ?></strong></td>
                <td><?php echo esc_html( TB_Meters::KINDS[$r->kind] ?? $r->kind ); ?><?php echo $r->source === 'api' ? ' <span title="' . esc_attr__('automatisch übermittelt','club-manager') . '">🤖</span>' : ''; ?></td>
                <td><?php
                    if ( $i && ! $i['skip'] ) {
                        echo esc_html( $fmt($i['consumption']) . ' ' . $meter->unit . ' / ' . $i['days'] . ' ' . __('Tage','club-manager') );
                        if ( $i['flag'] === 'high' ) echo ' <span style="color:#b45309" title="' . esc_attr__('deutlich höher als üblich','club-manager') . '">⚠ ' . esc_html__('auffällig hoch','club-manager') . '</span>';
                        if ( $i['flag'] === 'reverse' ) echo ' <span style="color:#2271b1" title="' . esc_attr__('Der Zähler ist zurückgelaufen, die Einspeisung war größer als der Bezug.','club-manager') . '">↺ ' . esc_html__('Rücklauf','club-manager') . '</span>';
                        if ( $i['flag'] === 'drop' ) echo ' <span style="color:#b32d2e">⚠ ' . esc_html__('Stand gefallen','club-manager') . '</span>';
                    } else {
                        echo '—';
                    }
                ?></td>
                <td><?php
                    if ( $r->photo_id ) {
                        echo '<a target="_blank" href="' . esc_url( TB_Media::url($r->photo_id) ) . '">📷 ' . esc_html__('ansehen','club-manager') . '</a>';
                        $md = $media[ (int) $r->photo_id ] ?? null;
                        if ( $md && $md->taken_at ) echo '<br><span class="description">' . esc_html( ( $md->taken_source === 'exif' ? __('aufgenommen ','club-manager') : __('Datei vom ','club-manager') ) . date_i18n( 'd.m.Y', strtotime($md->taken_at) ) ) . '</span>';
                        if ( $md && ( $days = TB_Meters::photo_mismatch_days( $r, $md ) ) ) echo '<br><span style="color:#b45309" title="' . esc_attr__('Das Aufnahmedatum des Fotos weicht deutlich vom Datum der Ablesung ab.','club-manager') . '">⚠ ' . esc_html( sprintf( __('Foto %d Tage abweichend','club-manager'), $days ) ) . '</span>';
                    } else { echo '—'; }
                ?>
                    <?php if ( ! $r->photo_id || $is_admin ): ?>
                    <details style="margin-top:4px"><summary style="cursor:pointer;font-size:12px"><?php echo $r->photo_id ? esc_html__('Foto ersetzen / entfernen','club-manager') : '📎 ' . esc_html__('Foto nachreichen','club-manager'); ?></summary>
                        <?php if ( true ): ?>
                        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" enctype="multipart/form-data" style="margin-top:4px"><?php wp_nonce_field('tb_meter_attach_photo'); ?><input type="hidden" name="action" value="tb_meter_attach_photo"><input type="hidden" name="id" value="<?php echo (int)$r->id; ?>">
                            <input type="file" name="photo" accept="image/*" required style="max-width:190px"> <button class="button button-small"><?php echo $r->photo_id ? esc_html__('Ersetzen','club-manager') : esc_html__('Hochladen','club-manager'); ?></button></form>
                        <?php endif; ?>
                        <?php if ( $r->photo_id && $is_admin ): ?>
                        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" onsubmit="return confirm('<?php echo esc_js(__('Foto dieser Ablesung löschen? Der Zählerstand bleibt erhalten.','club-manager')); ?>')" style="margin-top:4px"><?php wp_nonce_field('tb_meter_remove_photo'); ?><input type="hidden" name="action" value="tb_meter_remove_photo"><input type="hidden" name="id" value="<?php echo (int)$r->id; ?>"><button class="button button-small button-link-delete"><?php _e('Foto entfernen','club-manager'); ?></button></form>
                        <?php endif; ?>
                    </details>
                    <?php endif; ?></td>
                <td><?php echo esc_html($r->note); ?></td>
                <?php if ( $is_admin ): ?><td>
                    <details><summary style="cursor:pointer"><?php _e('Bearbeiten','club-manager'); ?></summary>
                        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:6px"><?php wp_nonce_field('tb_meter_update_reading'); ?><input type="hidden" name="action" value="tb_meter_update_reading"><input type="hidden" name="id" value="<?php echo (int)$r->id; ?>">
                            <input type="date" name="date" value="<?php echo esc_attr($r->reading_date); ?>" style="width:135px"> <input type="text" name="value" value="<?php echo esc_attr( $fmt($r->reading_value) ); ?>" style="width:110px"> <input type="text" name="note" value="<?php echo esc_attr($r->note); ?>" placeholder="<?php esc_attr_e('Notiz','club-manager'); ?>" style="width:130px"> <button class="button button-small"><?php _e('Speichern','club-manager'); ?></button></form>
                        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" onsubmit="return confirm('<?php echo esc_js(__('Ablesung samt Foto endgültig löschen?','club-manager')); ?>')" style="margin-top:4px"><?php wp_nonce_field('tb_meter_delete_reading'); ?><input type="hidden" name="action" value="tb_meter_delete_reading"><input type="hidden" name="id" value="<?php echo (int)$r->id; ?>"><button class="button button-small button-link-delete">🗑 <?php _e('Löschen','club-manager'); ?></button></form>
                    </details></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

<?php elseif ( $tab === 'report' ): ?>
    <?php $year = absint( $_GET['year'] ?? current_time('Y') ); $meter = $sel ? TB_Meters::get_meter($sel) : null; ?>
    <form method="get" style="margin:14px 0"><input type="hidden" name="page" value="tennis-meters"><input type="hidden" name="tab" value="report">
        <select name="meter" onchange="this.form.submit()"><option value="0">— <?php _e('Zähler wählen','club-manager'); ?> —</option>
        <?php foreach ( $all_meters as $m ): ?><option value="<?php echo (int)$m->id; ?>" <?php selected($sel,(int)$m->id); ?>><?php echo esc_html($m->name); ?></option><?php endforeach; ?></select>
        <select name="year" onchange="this.form.submit()"><?php for ( $y = (int) current_time('Y'); $y >= (int) current_time('Y') - 8; $y-- ): ?><option <?php selected($year,$y); ?>><?php echo $y; ?></option><?php endfor; ?></select>
    </form>
    <?php if ( $meter ):
        $cur = TB_Meters::monthly( $meter->id, $year ); $prev = TB_Meters::monthly( $meter->id, $year - 1 );
        $hi = max( 0, max( $cur ), max( $prev ) ); $lo = min( 0, min( $cur ), min( $prev ) ); $span = ( $hi - $lo ) > 0 ? $hi - $lo : 1;
        $top = 28; $plot = 162; $zero = $top + $plot * $hi / $span;   // y-Position der Nulllinie (unterhalb davon: negativer Verbrauch)
        $bar = function ( $v ) use ( $plot, $span, $zero ) { $h = $plot * abs( $v ) / $span; return [ $v >= 0 ? $zero - $h : $zero, $h ]; };
        $price = $meter->price_per_unit; $months = [ 'Jan','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez' ]; ?>
    <svg viewBox="0 0 660 <?php echo $lo < 0 ? 236 : 230; ?>" style="max-width:760px;width:100%;background:#fff;border:1px solid #ddd;border-radius:6px">
        <?php for ( $m = 1; $m <= 12; $m++ ): $x = 30 + ( $m - 1 ) * 51; [ $y1, $h1 ] = $bar( $prev[$m] ); [ $y2, $h2 ] = $bar( $cur[$m] ); ?>
            <rect x="<?php echo $x; ?>" y="<?php echo round( $y1, 2 ); ?>" width="20" height="<?php echo round( $h1, 2 ); ?>" fill="#c9c9c9"><title><?php echo esc_html( ( $year - 1 ) . ' ' . $months[$m-1] . ': ' . ( $fmt( round($prev[$m],2) ) ?: '0' ) ); ?></title></rect>
            <rect x="<?php echo $x + 22; ?>" y="<?php echo round( $y2, 2 ); ?>" width="20" height="<?php echo round( $h2, 2 ); ?>" fill="#b01c2e"><title><?php echo esc_html( $year . ' ' . $months[$m-1] . ': ' . ( $fmt( round($cur[$m],2) ) ?: '0' ) ); ?></title></rect>
            <text x="<?php echo $x + 21; ?>" y="208" font-size="11" text-anchor="middle" fill="#555"><?php echo $months[$m-1]; ?></text>
        <?php endfor; ?>
        <line x1="26" x2="642" y1="<?php echo round( $zero, 2 ); ?>" y2="<?php echo round( $zero, 2 ); ?>" stroke="#555" stroke-width="1"/>
        <?php if ( $lo < 0 ): ?><text x="640" y="<?php echo round( $zero - 4, 2 ); ?>" font-size="10" text-anchor="end" fill="#555">0</text><text x="640" y="228" font-size="10" text-anchor="end" fill="#2271b1"><?php _e('unter 0 = Rücklauf / Einspeisung','club-manager'); ?></text><?php endif; ?>
        <rect x="30" y="8" width="10" height="10" fill="#c9c9c9"/><text x="44" y="17" font-size="11"><?php echo $year - 1; ?></text><rect x="90" y="8" width="10" height="10" fill="#b01c2e"/><text x="104" y="17" font-size="11"><?php echo $year; ?></text>
    </svg>
    <table class="widefat striped" style="max-width:760px;margin-top:12px"><thead><tr><th><?php _e('Monat','club-manager'); ?></th><th><?php echo $year - 1; ?></th><th><?php echo $year; ?></th><th><?php _e('Differenz','club-manager'); ?></th><?php if ( $price ): ?><th><?php _e('Kosten','club-manager'); ?> <?php echo $year; ?></th><?php endif; ?></tr></thead><tbody>
        <?php for ( $m = 1; $m <= 12; $m++ ): ?><tr><td><?php echo $months[$m-1]; ?></td><td><?php echo esc_html( $fmt( round($prev[$m],2) ) ?: '0' ); ?></td><td><?php echo esc_html( $fmt( round($cur[$m],2) ) ?: '0' ); ?></td><td><?php echo esc_html( $fmt( round($cur[$m]-$prev[$m],2) ) ?: '0' ); ?></td><?php if ( $price ): ?><td><?php echo esc_html( number_format_i18n( $cur[$m] * (float) $price, 2 ) ); ?> €</td><?php endif; ?></tr><?php endfor; ?>
        <tr><th><?php _e('Summe','club-manager'); ?> (<?php echo esc_html($meter->unit); ?>)</th><th><?php echo esc_html( $fmt( round(array_sum($prev),2) ) ?: '0' ); ?></th><th><?php echo esc_html( $fmt( round(array_sum($cur),2) ) ?: '0' ); ?></th><th><?php echo esc_html( $fmt( round(array_sum($cur)-array_sum($prev),2) ) ?: '0' ); ?></th><?php if ( $price ): ?><th><?php echo esc_html( number_format_i18n( array_sum($cur) * (float) $price, 2 ) ); ?> €</th><?php endif; ?></tr>
    </tbody></table>
    <p class="description" style="max-width:760px"><?php _e('Der Verbrauch zwischen zwei Ablesungen wird gleichmäßig auf die Tage verteilt. Je häufiger abgelesen wird, desto genauer sind die Monatswerte.','club-manager'); ?></p>
    <?php endif; ?>

<?php elseif ( $tab === 'meters' && $is_admin ): ?>
    <?php $edit = absint($_GET['edit'] ?? 0) ? TB_Meters::get_meter( absint($_GET['edit']) ) : null; ?>
    <details style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:12px 18px;margin:14px 0" <?php echo ( $edit || ! $all_meters ) ? 'open' : ''; ?>>
        <summary style="cursor:pointer;font-weight:600"><?php echo $edit ? esc_html__('✏️ Zähler bearbeiten','club-manager') : esc_html__('➕ Zähler anlegen','club-manager'); ?></summary>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:10px"><?php wp_nonce_field('tb_meter_save'); ?><input type="hidden" name="action" value="tb_meter_save"><?php if ( $edit ): ?><input type="hidden" name="id" value="<?php echo (int)$edit->id; ?>"><?php endif; ?>
            <table class="form-table" style="max-width:720px">
                <tr><th><?php _e('Name','club-manager'); ?></th><td><input type="text" name="name" class="regular-text" required value="<?php echo esc_attr($edit->name ?? ''); ?>" placeholder="<?php esc_attr_e('z.B. Wasser Platzbewässerung','club-manager'); ?>"></td></tr>
                <tr><th><?php _e('Art','club-manager'); ?></th><td><select name="type" onchange="(function(s){const u={<?php echo implode( ',', array_map( fn($k,$v) => "'$k':'" . esc_js($v[1]) . "'", array_keys(TB_Meters::TYPES), TB_Meters::TYPES ) ); ?>};const f=document.getElementById('tb-m-unitfield'); if(!f.dataset.touched) f.value=u[s.value]||''; const b=document.getElementById('tb-m-back'); if(b&&!b.dataset.touched) b.checked=(s.value==='electricity');})(this)">
                    <?php foreach ( TB_Meters::TYPES as $k => $t ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $edit->type ?? 'water', $k ); ?>><?php echo esc_html($t[0]); ?></option><?php endforeach; ?></select>
                    &nbsp;<?php _e('Einheit','club-manager'); ?> <input type="text" name="unit" id="tb-m-unitfield" style="width:70px" value="<?php echo esc_attr($edit->unit ?? 'm³'); ?>" oninput="this.dataset.touched=1"></td></tr>
                <tr><th><?php _e('Standort','club-manager'); ?></th><td><input type="text" name="location" class="regular-text" value="<?php echo esc_attr($edit->location ?? ''); ?>" placeholder="<?php esc_attr_e('z.B. Technikraum Clubhaus','club-manager'); ?>"></td></tr>
                <tr><th><?php _e('Zählernummer','club-manager'); ?></th><td><input type="text" name="meter_number" value="<?php echo esc_attr($edit->meter_number ?? ''); ?>"></td></tr>
                <tr><th><?php _e('Preis je Einheit (€)','club-manager'); ?></th><td><input type="text" name="price_per_unit" inputmode="decimal" style="width:100px" value="<?php echo isset($edit->price_per_unit) && $edit->price_per_unit !== null ? esc_attr( number_format( (float)$edit->price_per_unit, 4, ',', '' ) ) : ''; ?>"> <span class="description"><?php _e('optional, für die Kostenanzeige in der Auswertung','club-manager'); ?></span></td></tr>
                <tr><th><?php _e('Foto','club-manager'); ?></th><td><label><input type="checkbox" name="photo_required" value="1" <?php checked( ! empty($edit->photo_required) ); ?>> <?php _e('Foto als Beleg ist Pflicht','club-manager'); ?></label><br>
                    <label><input type="checkbox" name="allow_backwards" id="tb-m-back" value="1" onchange="this.dataset.touched=1" <?php checked( $edit ? ! empty($edit->allow_backwards) : false ); ?>> <?php _e('Zähler kann rückwärts laufen','club-manager'); ?></label>
                    <br><span class="description"><?php _e('Zum Beispiel ein alter Stromzähler mit Drehscheibe, der bei Einspeisung der Solaranlage zurückläuft. Dann sind niedrigere Stände erlaubt und der Verbrauch darf negativ sein. Bei Stromzählern standardmäßig an, sonst aus.','club-manager'); ?></span><br>
                    <span style="display:inline-block;margin-top:8px"><?php _e('Stellen vor dem Komma','club-manager'); ?> <input type="number" name="digits_int" min="1" max="12" style="width:60px" value="<?php echo esc_attr( (string) ( $edit->digits_int ?? '' ) ); ?>"></span>
                    <label style="margin-left:10px"><input type="checkbox" name="ignore_decimals" value="1" <?php checked( ! empty( $edit->ignore_decimals ) ); ?>> <?php _e('Nachkommastellen ignorieren','club-manager'); ?></label>
                    <br><span class="description"><?php _e('Hilft der automatischen Auslesung: z. B. 6 Stellen vor dem Komma und eine rote Nachkommastelle, die nicht interessiert. Die KI liefert dann nur die ganze Zahl, und ein Wert mit falscher Stellenzahl wird als verdächtig markiert.','club-manager'); ?></span></td></tr>
                <tr><th><?php _e('Notiz','club-manager'); ?></th><td><textarea name="notes" rows="2" class="regular-text"><?php echo esc_textarea($edit->notes ?? ''); ?></textarea></td></tr>
                <?php if ( $edit ): ?><tr><th><?php _e('Status','club-manager'); ?></th><td><label><input type="checkbox" name="is_active" value="1" <?php checked( $edit->is_active ); ?>> <?php _e('aktiv (kann abgelesen werden)','club-manager'); ?></label></td></tr><?php endif; ?>
            </table>
            <?php submit_button( $edit ? __('Änderungen speichern','club-manager') : __('Zähler anlegen','club-manager') ); ?>
        </form>
        <?php if ( $edit ): $endpoint = rest_url( 'tennis-booking/v1/meters/' . (int) $edit->id . '/reading' ); ?>
        <h3><?php _e('Automatische Übermittlung (optional, z.B. Home Assistant / Shelly)','club-manager'); ?></h3>
        <?php if ( ! $edit->api_token ): ?>
            <p class="description"><?php _e('Aus. Wenn du die Schnittstelle aktivierst, kann ein Gerät den Stand dieses Zählers selbst senden (ein Eintrag pro Tag).','club-manager'); ?></p>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>"><?php wp_nonce_field('tb_meter_token'); ?><input type="hidden" name="action" value="tb_meter_token"><input type="hidden" name="id" value="<?php echo (int)$edit->id; ?>"><button name="mode" value="generate" class="button"><?php _e('Schnittstelle aktivieren','club-manager'); ?></button></form>
        <?php else: ?>
            <p><strong><?php _e('Adresse:','club-manager'); ?></strong> <code><?php echo esc_html($endpoint); ?></code><br><strong><?php _e('Token (geheim halten):','club-manager'); ?></strong> <code><?php echo esc_html($edit->api_token); ?></code></p>
            <pre style="background:#f1f1f1;padding:8px;max-width:720px;overflow:auto;font-size:12px"># Home Assistant (configuration.yaml)
rest_command:
  zaehlerstand_senden:
    url: "<?php echo esc_html($endpoint); ?>"
    method: POST
    headers:
      X-TB-Token: "<?php echo esc_html($edit->api_token); ?>"
    content_type: "application/x-www-form-urlencoded"
    payload: "value={{ value }}"

# Beispiel-Automation: täglich um 23:55 den Gesamtstand (kWh) senden
automation:
  - alias: "Zählerstand an Club Manager"
    trigger: [{ platform: time, at: "23:55:00" }]
    action:
      - service: rest_command.zaehlerstand_senden
        data:
          value: "{{ states('sensor.shelly_gesamtenergie_kwh') | float }}"</pre>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:flex;gap:8px"><?php wp_nonce_field('tb_meter_token'); ?><input type="hidden" name="action" value="tb_meter_token"><input type="hidden" name="id" value="<?php echo (int)$edit->id; ?>">
                <button name="mode" value="generate" class="button" onclick="return confirm('<?php echo esc_js(__('Neuen Token erzeugen? Der alte funktioniert dann nicht mehr.','club-manager')); ?>')"><?php _e('Neuen Token erzeugen','club-manager'); ?></button>
                <button name="mode" value="revoke" class="button button-link-delete"><?php _e('Schnittstelle abschalten','club-manager'); ?></button></form>
        <?php endif; endif; ?>
    </details>
    <table class="widefat striped tb-responsive-table" style="max-width:980px"><thead><tr><th><?php _e('Name','club-manager'); ?></th><th><?php _e('Art','club-manager'); ?></th><th><?php _e('Standort / Nr.','club-manager'); ?></th><th><?php _e('Letzter Stand','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th></th></tr></thead><tbody>
    <?php if ( ! $all_meters ): ?><tr><td colspan="6"><?php _e('Noch kein Zähler angelegt.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $all_meters as $m ): $l = TB_Meters::last_reading( $m->id ); ?>
        <tr><td><strong><?php echo esc_html($m->name); ?></strong><?php echo $m->api_token ? ' <span title="' . esc_attr__('Schnittstelle aktiv','club-manager') . '">🤖</span>' : ''; ?></td><td><?php echo esc_html( TB_Meters::TYPES[$m->type][0] ?? $m->type ); ?> (<?php echo esc_html($m->unit); ?>)</td>
            <td><?php echo esc_html( trim( $m->location . ' ' . ( $m->meter_number ? '· Nr. ' . $m->meter_number : '' ) ) ); ?></td>
            <td><?php echo $l ? esc_html( $fmt($l->reading_value) . ' ' . $m->unit . ' (' . date_i18n('d.m.Y', strtotime($l->reading_date)) . ')' ) : '—'; ?></td>
            <td><?php echo $m->is_active ? esc_html__('aktiv','club-manager') : '<em>' . esc_html__('deaktiviert','club-manager') . '</em>'; ?></td>
            <td><a class="button button-small" href="<?php echo esc_url( admin_url('admin.php?page=tennis-meters&tab=meters&edit=' . $m->id) ); ?>"><?php _e('Bearbeiten','club-manager'); ?></a>
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js(__('Zähler löschen? (nur möglich, wenn es keine Ablesungen gibt)','club-manager')); ?>')"><?php wp_nonce_field('tb_meter_delete'); ?><input type="hidden" name="action" value="tb_meter_delete"><input type="hidden" name="id" value="<?php echo (int)$m->id; ?>"><button class="button button-small button-link-delete">🗑</button></form></td></tr>
    <?php endforeach; ?></tbody></table>

<?php elseif ( $tab === 'settings' && $is_admin ): ?>
    <?php [ $pc, $pb ] = TB_Meters::photo_stats(); ?>
    <h2><?php _e('Foto-Download','club-manager'); ?></h2>
    <p class="description" style="max-width:760px"><?php printf( esc_html__('Gespeichert sind %1$d Fotos (%2$s MB). Der Download enthält alle Fotos im gewählten Zeitraum plus eine Liste der Ablesungen (CSV) – gedacht als Nachweis, wenn Zählerstände belegt werden müssen.','club-manager'), $pc, number_format_i18n( $pb / 1048576, 1 ) ); ?></p>
    <form method="get" action="<?php echo admin_url('admin-post.php'); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:12px 16px;max-width:760px">
        <input type="hidden" name="action" value="tb_meter_zip"><?php wp_nonce_field('tb_meter_zip', '_wpnonce'); ?>
        <label><?php _e('Zähler','club-manager'); ?><br><select name="meter"><option value="0"><?php _e('Alle Zähler','club-manager'); ?></option><?php foreach ( $all_meters as $m ): ?><option value="<?php echo (int)$m->id; ?>"><?php echo esc_html($m->name); ?></option><?php endforeach; ?></select></label>
        <label><?php _e('von','club-manager'); ?><br><input type="date" name="from" value="<?php echo esc_attr( date( 'Y-m-d', strtotime( '-3 years', strtotime( current_time('Y-m-d') ) ) ) ); ?>"></label>
        <label><?php _e('bis','club-manager'); ?><br><input type="date" name="to" value="<?php echo esc_attr( current_time('Y-m-d') ); ?>"></label>
        <button class="button button-primary">⬇ <?php _e('Fotos als ZIP herunterladen','club-manager'); ?></button>
    </form>
    <h2 style="margin-top:26px"><?php _e('Zählerstand automatisch vom Foto lesen (KI, optional)','club-manager'); ?></h2>
    <?php $ocr_prov = TB_Meter_Reader::provider(); ?>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:760px;background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px">
        <?php wp_nonce_field('tb_meter_save_ocr'); ?><input type="hidden" name="action" value="tb_meter_save_ocr">
        <p class="description"><?php _e('Standardmäßig AUS. Wenn eingeschaltet, kann beim Erfassen ein Foto ausgewertet werden: Der Zählerstand erscheint als Vorschlag, den du mit dem Foto vergleichst und bestätigst (nichts wird automatisch gespeichert). Dafür wird das Foto an den gewählten KI-Anbieter übertragen (Zählerfotos enthalten normalerweise keine Personendaten). Ein Tageslimit begrenzt die Nutzung.','club-manager'); ?></p>
        <p><label><input type="checkbox" name="ocr_enabled" value="1" <?php checked( TB_Meter_Reader::switched_on() ); ?>> <strong><?php _e('Automatische Auslesung einschalten','club-manager'); ?></strong></label></p>
        <p><strong><?php _e('Anbieter','club-manager'); ?></strong><br>
            <?php foreach ( TB_Meter_Reader::PROVIDERS as $k => $l ): ?>
            <label style="display:block;margin:3px 0"><input type="radio" name="ocr_provider" value="<?php echo esc_attr($k); ?>" <?php checked( $ocr_prov, $k ); ?>> <?php echo esc_html($l); ?><?php if ( TB_Meter_Reader::api_key( $k ) !== '' ): ?> <span style="color:#1a7f37">✓ <?php _e('Schlüssel gespeichert','club-manager'); ?></span><?php endif; ?></label>
            <?php endforeach; ?></p>

        <div class="tb-ocr-prov" data-prov="gemini" style="border-left:3px solid #4285f4;padding:2px 0 2px 12px;margin:10px 0">
            <p class="description"><?php _e('Kostenlos nutzbar: Schlüssel in Google AI Studio (aistudio.google.com) mit einem Google-Konto erstellen, ohne Zahlungsdaten. Im kostenlosen Tarif darf Google die übertragenen Fotos zur Verbesserung seiner Dienste verwenden, auch durch menschliche Prüfer – für Zählerfotos unkritisch, für Fotos mit Personen oder Namen ungeeignet. Google begrenzt die Anzahl der Anfragen pro Minute und Tag; für Vereinsmengen reicht das in aller Regel.','club-manager'); ?></p>
            <p><label><?php _e('Gemini-API-Schlüssel','club-manager'); ?><br><input type="password" name="ocr_gemini_key" class="regular-text" autocomplete="new-password" placeholder="<?php echo TB_Meter_Reader::gemini_key() !== '' ? esc_attr__('gespeichert – leer lassen, um ihn zu behalten','club-manager') : 'AIza…'; ?>"></label>
                <?php if ( TB_Meter_Reader::gemini_key() !== '' ): ?><label style="margin-left:12px"><input type="checkbox" name="ocr_gemini_key_remove" value="1"> <?php _e('Schlüssel entfernen','club-manager'); ?></label><?php endif; ?></p>
            <p><label><?php _e('Modell','club-manager'); ?> <select name="ocr_gemini_model"><?php $gsel = (string) TB_Database::get_setting( 'meters_ocr_gemini_model', TB_Meter_Reader::GEMINI_DEFAULT ); $gavail = TB_Meter_Reader::gemini_available(); ?>
                <optgroup label="<?php esc_attr_e('Vorschläge','club-manager'); ?>"><?php foreach ( TB_Meter_Reader::GEMINI_MODELS as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $gsel, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></optgroup>
                <?php if ( $gavail ): ?><optgroup label="<?php esc_attr_e('Für deinen Schlüssel verfügbar (laut Google)','club-manager'); ?>"><?php foreach ( $gavail as $k ): if ( isset( TB_Meter_Reader::GEMINI_MODELS[ $k ] ) ) continue; ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $gsel, $k ); ?>><?php echo esc_html($k); ?></option><?php endforeach; ?></optgroup><?php endif; ?></select></label>
                &nbsp; <label><?php _e('oder eigenes Modell','club-manager'); ?> <input type="text" name="ocr_gemini_custom" style="width:210px" placeholder="<?php esc_attr_e('z. B. gemini-3.5-flash','club-manager'); ?>" value="<?php echo esc_attr( TB_Meter_Reader::gemini_custom_model() ); ?>"></label><br>
                <span class="description"><?php _e('Google erneuert seine Modelle regelmäßig und gibt ältere für neue Schlüssel oft nicht mehr frei. Mit „Verfügbare Modelle abrufen“ (unter dem Formular) holst du die Liste direkt von Google; meldet ein Aufruf „nicht verfügbar“, wechselt das System selbst auf das beste verfügbare Flash-Modell. Ein eingetragenes eigenes Modell hat Vorrang vor der Auswahl.','club-manager'); ?></span></p>
        </div>

        <div class="tb-ocr-prov" data-prov="anthropic" style="border-left:3px solid #d97757;padding:2px 0 2px 12px;margin:10px 0">
            <p class="description"><?php _e('Kein Abo: Guthaben bei Anthropic (console.anthropic.com) aufladen und dort den Schlüssel erstellen. Pro Foto fällt ein Bruchteil eines Cents bis wenige Cent an, je nach Modell. Über die API übertragene Fotos verwendet Anthropic laut eigenen Bedingungen standardmäßig nicht zum Training.','club-manager'); ?></p>
            <p><label><?php _e('Claude-API-Schlüssel','club-manager'); ?><br><input type="password" name="ocr_key" class="regular-text" autocomplete="new-password" placeholder="<?php echo TB_Meter_Reader::anthropic_key() !== '' ? esc_attr__('gespeichert – leer lassen, um ihn zu behalten','club-manager') : 'sk-ant-…'; ?>"></label>
                <?php if ( TB_Meter_Reader::anthropic_key() !== '' ): ?><label style="margin-left:12px"><input type="checkbox" name="ocr_key_remove" value="1"> <?php _e('Schlüssel entfernen','club-manager'); ?></label><?php endif; ?></p>
            <p><label><?php _e('Modell','club-manager'); ?> <select name="ocr_model"><?php foreach ( TB_Meter_Reader::MODELS as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( TB_Meter_Reader::model(), $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label></p>
        </div>

        <div class="tb-ocr-prov" data-prov="openai" style="border-left:3px solid #2271b1;padding:2px 0 2px 12px;margin:10px 0">
            <p class="description"><?php _e('Für Vereine, die keine Daten an Cloud-Dienste senden wollen: ein eigener Server mit OpenAI-kompatibler Schnittstelle, z. B. Ollama (Adresse meist http://server:11434/v1) mit einem Modell mit Bilderkennung (z. B. qwen2.5vl oder minicpm-v). Die Auswertung läuft ohne Grafikkarte langsam (Minuten pro Beleg), nichts verlässt dabei den Verein. Der Server muss vom Webserver aus erreichbar sein. PDF-Dateien werden – falls Imagick vorhanden ist – seitenweise in Bilder umgewandelt.','club-manager'); ?></p>
            <p><label><?php _e('Adresse','club-manager'); ?> <input type="url" name="ocr_openai_url" class="regular-text" placeholder="http://192.168.1.50:11434/v1" value="<?php echo esc_attr( TB_Meter_Reader::openai_url() ); ?>"></label>
               &nbsp; <label><?php _e('Modell','club-manager'); ?> <input type="text" name="ocr_openai_model" style="width:200px" placeholder="qwen2.5vl:7b" value="<?php echo esc_attr( TB_Meter_Reader::openai_model() ); ?>"></label></p>
            <p><label><?php _e('Zugangsschlüssel (optional)','club-manager'); ?> <input type="password" name="ocr_openai_key" class="regular-text" autocomplete="new-password" placeholder="<?php echo TB_Meter_Reader::openai_key() !== '' ? esc_attr__('gespeichert – leer lassen, um ihn zu behalten','club-manager') : ''; ?>"></label>
                <?php if ( TB_Meter_Reader::openai_key() !== '' ): ?><label style="margin-left:12px"><input type="checkbox" name="ocr_openai_key_remove" value="1"> <?php _e('Schlüssel entfernen','club-manager'); ?></label><?php endif; ?></p>
        </div>

        <p><label><?php _e('Tageslimit','club-manager'); ?> <input type="number" name="ocr_limit" min="1" max="2000" style="width:80px" value="<?php echo TB_Meter_Reader::daily_limit(); ?>"> <?php _e('Fotos','club-manager'); ?></label>
            <span class="description"> (<?php printf( esc_html__('heute genutzt: %d','club-manager'), TB_Meter_Reader::used_today() ); ?>)</span></p>
        <?php submit_button( __('Speichern','club-manager'), 'primary', 'submit', false ); ?>
    </form>
    <script>
    (function () {
        const radios = document.querySelectorAll('input[name=ocr_provider]');
        const show = () => { const v = (document.querySelector('input[name=ocr_provider]:checked') || {}).value; document.querySelectorAll('.tb-ocr-prov').forEach(d => d.style.display = d.dataset.prov === v ? '' : 'none'); };
        radios.forEach(r => r.addEventListener('change', show)); show();
    })();
    </script>
    <?php if ( TB_Meter_Reader::gemini_key() !== '' ): ?><form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:6px;display:inline-block;margin-right:8px"><?php wp_nonce_field('tb_meter_gemini_models'); ?><input type="hidden" name="action" value="tb_meter_gemini_models"><button class="button">🔄 <?php _e('Verfügbare Gemini-Modelle abrufen','club-manager'); ?></button></form><?php endif; ?>
    <?php if ( TB_Meter_Reader::api_key() !== '' ): ?><form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:6px;display:inline-block"><?php wp_nonce_field('tb_meter_ocr_test'); ?><input type="hidden" name="action" value="tb_meter_ocr_test"><button class="button"><?php printf( esc_html__('Verbindung testen (%s)','club-manager'), esc_html( TB_Meter_Reader::provider_label() . ', ' . TB_Meter_Reader::current_model_label() ) ); ?></button> <span class="description"><?php _e('Getestet wird der gespeicherte Anbieter – nach einem Wechsel erst speichern.','club-manager'); ?></span></form><?php endif; ?>
    <?php if ( $lc = TB_Meter_Reader::last_call() ): ?>
    <details style="max-width:760px;margin-top:10px" <?php echo ! empty( $_GET['error'] ) ? 'open' : ''; ?>><summary style="cursor:pointer"><?php printf( esc_html__('Letzter Aufruf beim KI-Dienst: %1$s, %2$s','club-manager'), esc_html( TB_Meter_Reader::provider_label( $lc['provider'] ) ), esc_html( date_i18n( 'd.m.Y H:i:s', strtotime( $lc['time'] ) ) ) ); ?></summary>
        <table class="widefat striped" style="margin-top:6px"><thead><tr><th><?php _e('Modell','club-manager'); ?></th><th><?php _e('Antwort','club-manager'); ?></th><th><?php _e('Dauer','club-manager'); ?></th><th><?php _e('Meldung','club-manager'); ?></th></tr></thead><tbody>
        <?php foreach ( (array) $lc['attempts'] as $at ): $c = (int) $at['code']; ?>
            <tr><td><code><?php echo esc_html( $at['model'] ); ?></code></td>
                <td><?php echo $c === 0 ? '<span style="color:#b32d2e">' . esc_html__('nicht erreicht','club-manager') . '</span>' : '<span style="color:' . ( $c === 200 ? '#1a7f37' : '#b45309' ) . '">HTTP ' . $c . '</span>'; ?></td>
                <td><?php echo esc_html( number_format_i18n( $at['ms'] / 1000, 1 ) ); ?> s</td><td><?php echo esc_html( $at['msg'] ); ?></td></tr>
        <?php endforeach; ?></tbody></table>
        <p class="description"><?php _e('Steht hier ein HTTP-Code, hat der Server den Dienst erreicht – die Meldung stammt dann vom Anbieter selbst. „nicht erreicht“ heißt, die Verbindung vom Server aus ist gescheitert.','club-manager'); ?></p>
    </details>
    <?php endif; ?>
    <h2 style="margin-top:26px"><?php _e('Automatik','club-manager'); ?></h2>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:760px;background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px">
        <?php wp_nonce_field('tb_meter_save_settings'); ?><input type="hidden" name="action" value="tb_meter_save_settings">
        <p><label><strong><?php _e('Fotogröße beim Speichern','club-manager'); ?></strong><br>
            <select name="photo_size"><?php foreach ( TB_Media::LEVELS as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( TB_Media::level(), $k ); ?>><?php echo esc_html( $l[2] ); ?></option><?php endforeach; ?></select></label><br>
            <span class="description"><?php _e('Neue Fotos werden beim Hochladen auf diese Größe verkleinert. „Sparsam“ spart meist mehr als die Hälfte des Platzes, die Ziffern bleiben gut lesbar – auch für die automatische Auslesung. Vorhandene Fotos bleiben unverändert, bis du sie unten verkleinerst.','club-manager'); ?></span></p>
        <p><label><input type="checkbox" name="purge_enabled" value="1" <?php checked( TB_Meters::purge_enabled() ); ?>> <strong><?php _e('Alte Fotos automatisch löschen','club-manager'); ?></strong></label><br>
            <span style="margin-left:22px"><?php _e('Fotos älter als','club-manager'); ?> <input type="number" name="purge_years" min="1" max="20" style="width:60px" value="<?php echo TB_Meters::purge_years(); ?>"> <?php _e('Jahre werden täglich gelöscht. Die Zählerstände selbst bleiben erhalten. Standard: ausgeschaltet.','club-manager'); ?></span></p>
        <p><label><input type="checkbox" name="reminder_enabled" value="1" <?php checked( TB_Meters::reminder_enabled() ); ?>> <strong><?php _e('Monatliche Erinnerung zum Ablesen per E-Mail','club-manager'); ?></strong></label><br>
            <span style="margin-left:22px"><?php _e('am','club-manager'); ?> <input type="number" name="reminder_day" min="1" max="28" style="width:60px" value="<?php echo TB_Meters::reminder_day(); ?>">. <?php _e('Tag des Monats an:','club-manager'); ?> <input type="text" name="reminder_emails" class="regular-text" value="<?php echo esc_attr( TB_Database::get_setting('meters_reminder_emails','') ); ?>" placeholder="platzwart@verein.de"> <span class="description"><?php _e('(Standard: ausgeschaltet)','club-manager'); ?></span></span></p>
        <?php submit_button( __('Speichern','club-manager') ); ?>
    </form>
    <?php if ( TB_Media::level() !== 'standard' && $pc ): ?>
    <h2 style="margin-top:26px"><?php _e('Vorhandene Fotos verkleinern','club-manager'); ?></h2>
    <div style="max-width:760px;background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px">
        <p class="description"><?php printf( esc_html__('Rechnet die bereits gespeicherten %1$d Fotos auf die Stufe „%2$s“ herunter. Das ist nicht rückgängig zu machen – wer die Originale behalten will, lädt vorher den Foto-Download (ZIP) herunter. Das Aufnahmedatum bleibt in der Fotodatei selbst erhalten (EXIF, wichtig als Nachweis z. B. für den Netzbetreiber), ebenso Dateidatum und Zuordnung. Ein Foto wird nur ersetzt, wenn es dadurch wirklich kleiner wird. Fotos, die mit einer früheren Version verkleinert wurden und dabei ihr Aufnahmedatum verloren haben, bekommen es bei diesem Durchlauf zurück.','club-manager'), $pc, esc_html( TB_Media::LEVELS[ TB_Media::level() ][2] ) ); ?></p>
        <p><button type="button" class="button" id="tb-shrink-go">🗜 <?php _e('Vorhandene Fotos jetzt verkleinern','club-manager'); ?></button> <span id="tb-shrink-msg"></span></p>
    </div>
    <script>
    (function () {
        const btn = document.getElementById('tb-shrink-go'), msg = document.getElementById('tb-shrink-msg');
        btn.addEventListener('click', async function () {
            if (!confirm(<?php echo wp_json_encode( __('Vorhandene Fotos jetzt verkleinern? Das lässt sich nicht rückgängig machen.','club-manager') ); ?>)) return;
            btn.disabled = true; let repaired = 0, changed = 0, saved = 0, done = 0;
            try {
                while (true) {
                    const fd = new FormData(); fd.append('action', 'tb_meter_shrink_photos'); fd.append('nonce', <?php echo wp_json_encode( wp_create_nonce( 'tb_meter_shrink' ) ); ?>);
                    const res = await (await fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })).json();
                    if (!res.success) { msg.style.color = '#b32d2e'; msg.textContent = (res.data && res.data.message) || 'Fehler'; break; }
                    const d = res.data; changed += d.changed; repaired += (d.repaired || 0); saved += d.saved_bytes; done += d.processed;
                    msg.style.color = '#555'; msg.textContent = done + ' <?php echo esc_js( __('geprüft','club-manager') ); ?>, ' + d.remaining + ' <?php echo esc_js( __('übrig','club-manager') ); ?> …';
                    if (!d.remaining || !d.processed) { msg.style.color = '#1a7f37'; msg.textContent = '✓ ' + changed + ' <?php echo esc_js( __('Fotos verkleinert, gespart:','club-manager') ); ?> ' + (saved / 1048576).toLocaleString('de-DE', { maximumFractionDigits: 1 }) + ' MB' + (repaired ? ', ' + repaired + ' <?php echo esc_js( __('Fotos mit wiederhergestelltem Aufnahmedatum','club-manager') ); ?>' : ''); break; }
                }
            } catch (x) { msg.style.color = '#b32d2e'; msg.textContent = <?php echo wp_json_encode( __('Verbindungsfehler – einfach noch einmal klicken, es geht an der Stelle weiter.','club-manager') ); ?>; }
            btn.disabled = false;
        });
    })();
    </script>
    <?php endif; ?>
<?php endif; ?>
</div>
