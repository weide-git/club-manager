/**
 * Öffentlicher Veranstaltungskalender ([tennis_kalender]).
 * Als echte, registrierte Datei statt Inline-Skript, damit Minify-/Combine-
 * Plugins (z.B. WP-Optimize) sie korrekt verarbeiten – rohe Inline-Skripte
 * im Shortcode-Output werden von solchen Plugins teils naiv mit anderen
 * Skripten zusammengeklebt, was bei moderner JS-Syntax (Template-Strings,
 * const/let) zu Syntaxfehlern in der kombinierten Datei führen kann.
 */
(function () {
    if (typeof TB_CAL === 'undefined') return;

    document.querySelectorAll('.tb-cal-wrap').forEach(function (wrapEl) {
        const calId   = wrapEl.id.replace(/-wrap$/, '');
        const calEl   = document.getElementById(calId);
        const tooltip = document.getElementById(calId + '-tooltip');
        if (!calEl) return;

        const cfg = TB_CAL.instances[calId];
        if (!cfg) return;

        let activeCourt = cfg.court || '';
        let calendar;
        let tooltipSticky = false;

        function showTooltip(e, content, sticky) {
            tooltip.innerHTML = content;
            tooltip.style.display = 'block';
            tooltipSticky = !!sticky;
            tooltip.style.pointerEvents = tooltipSticky ? 'auto' : 'none';
            moveTooltip(e);
        }
        function moveTooltip(e) {
            if (tooltipSticky) return; // an der Klickposition fixiert, damit der Link erreichbar bleibt
            const x = e.clientX + 12;
            const y = e.clientY - 10;
            tooltip.style.left = Math.min(x, window.innerWidth - 270) + 'px';
            tooltip.style.top  = Math.max(y, 10) + 'px';
        }
        function hideTooltip() {
            tooltip.style.display = 'none';
            tooltipSticky = false;
            tooltip.style.pointerEvents = 'none';
        }
        document.addEventListener('mousemove', moveTooltip);
        document.addEventListener('click', function (e) {
            if (tooltipSticky && !tooltip.contains(e.target)) hideTooltip();
        });

        function fetchEvents(fetchInfo, successCallback, failureCallback) {
            // Nur das reine Datum (YYYY-MM-DD) übertragen, nicht den vollen
            // ISO8601-String mit Uhrzeit/Zeitzone (z.B. "2026-06-29T00:00:00+02:00")
            // – die Backend-Logik nutzt ohnehin nur das Datum, und die
            // Doppelpunkte/Pluszeichen im vollen Format können von manchen
            // serverseitigen Sicherheitsregeln (mod_security/WAF) fälschlich
            // als verdächtig eingestuft werden (403 Forbidden, bevor die
            // Anfrage WordPress überhaupt erreicht).
            const params = new URLSearchParams({
                action:   'tb_get_calendar_events',
                nonce:    TB_CAL.nonce,
                start:    fetchInfo.startStr.slice(0, 10),
                end:      fetchInfo.endStr.slice(0, 10),
                court_id: activeCourt || '',
            });
            fetch(TB_CAL.ajax_url + '?' + params.toString())
                .then(function (r) { return r.json(); })
                .then(function (data) { successCallback(Array.isArray(data) ? data : []); })
                .catch(function () { failureCallback(new Error(TB_CAL.i18n.load_error)); });
        }

        calendar = new FullCalendar.Calendar(calEl, {
            locale:        TB_CAL.fc_locale || 'de',
            initialView:   cfg.view,
            height:        cfg.height,
            firstDay:      1,
            nowIndicator:  true,
            weekNumbers:   true,
            businessHours: {
                daysOfWeek: [1, 2, 3, 4, 5, 6, 7],
                startTime:  cfg.open_time,
                endTime:    cfg.close_time,
            },
            headerToolbar: {
                left:   'prev,next today',
                center: 'title',
                right:  'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
            },
            displayEventTime: false,
            eventDisplay: 'block',
            buttonText: {
                today: TB_CAL.i18n.today,
                month: TB_CAL.i18n.month,
                week:  TB_CAL.i18n.week,
                day:   TB_CAL.i18n.day,
                list:  TB_CAL.i18n.list,
            },
            events: fetchEvents,

            eventClick: function (info) {
                info.jsEvent.preventDefault();
                info.jsEvent.stopPropagation();
                const ev    = info.event;
                const start = ev.start ? ev.start.toLocaleString(TB_CAL.locale, { weekday: 'short', day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '';
                const end   = ev.end ? ev.end.toLocaleTimeString(TB_CAL.locale, { hour: '2-digit', minute: '2-digit' }) : '';
                let html = '<strong>' + ev.title + '</strong><br>📅 ' + TB_CAL.i18n.time_range.replace('%1$s', start).replace('%2$s', end);
                if (ev.extendedProps.description) {
                    html += '<br><small>' + ev.extendedProps.description + '</small>';
                }
                if (ev.extendedProps.link) {
                    html += '<br><a href="' + ev.extendedProps.link + '" target="_blank" rel="noopener noreferrer" style="color:#93c5fd">🔗 ' + TB_CAL.i18n.more_info + '</a>';
                }
                showTooltip(info.jsEvent, html, !!ev.extendedProps.link);
                setTimeout(hideTooltip, ev.extendedProps.link ? 8000 : 4000);
            },

            eventMouseEnter: function (info) {
                const ev    = info.event;
                const start = ev.start ? ev.start.toLocaleTimeString(TB_CAL.locale, { hour: '2-digit', minute: '2-digit' }) : '';
                const end   = ev.end ? ev.end.toLocaleTimeString(TB_CAL.locale, { hour: '2-digit', minute: '2-digit' }) : '';
                showTooltip(info.jsEvent, '<strong>' + ev.title + '</strong><br>🕐 ' + TB_CAL.i18n.time_range.replace('%1$s', start).replace('%2$s', end));
            },
            eventMouseLeave: function () {
                if (!tooltipSticky) hideTooltip();
            },

            loading: function (isLoading) {
                calEl.style.opacity = isLoading ? '0.6' : '1';
            },
        });

        calendar.render();

        wrapEl.querySelectorAll('.tb-cal-filter-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                wrapEl.querySelectorAll('.tb-cal-filter-btn').forEach(function (b) { b.classList.remove('active'); });
                this.classList.add('active');
                activeCourt = this.dataset.court;
                calendar.refetchEvents();
            });
        });
    });
})();
