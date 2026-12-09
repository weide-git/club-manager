/* Club Manager – Frontend JS  v1.2 */
(function ($) {
    'use strict';

    const L = (k, a, b, c) => {
        let t = (window.TB && TB.i18n && TB.i18n[k]) || k;
        [a, b, c].forEach((v, i) => { if (v !== undefined) t = t.replace('%' + (i + 1) + '$s', v).replace('%d', v); });
        return t;
    };
    const LOC = (window.TB && TB.locale) || LOC;

    const App = {

        // ── State ─────────────────────────────────────────────
        view:         'day',          // week | day | mobile
        activeDate:   null,
        activeCourt:  null,
        courts:       [],
        slot:         null,           // currently selected slot for booking
        isLoading:    false,

        // ── Boot ──────────────────────────────────────────────
        init() {
            const $wrap = $('#tb-calendar-wrap');
            if (!$wrap.length) return;

            this.courts       = window.TB_COURTS       || [];
            this.activeDate   = window.TB_INITIAL_DATE || window.TB_TODAY || '';
            this.activeCourt  = this.courts[0]?.id || null;

            // Determine starting view
            const saved = this.storageGet('tb_view');
            const def   = $wrap.data('default-view') || 'day';
            this.view   = (saved && $wrap.data('allow-switch')) ? saved : def;

            this.setView(this.view, false);
            this.bindWaitlist();
            this.bindDayTabs();
            this.bindCourtTabs();
            this.bindViewSwitcher();
            this.bindModal();
            this.bindSubmit();
            this.load();
        },

        // ── View switching ────────────────────────────────────
        setView(view, save = true) {
            this.view = view;
            if (save && $('#tb-calendar-wrap').data('allow-switch')) {
                this.storageSet('tb_view', view);
            }

            const $wrap = $('#tb-calendar-wrap');
            $wrap.attr('data-view', view);

            // Active button
            $('.tb-view-btn').removeClass('tb-view-btn--active');
            $(`.tb-view-btn[data-view="${view}"]`).addClass('tb-view-btn--active');

            // Show/hide UI elements
            const isWeek   = view === 'week';
            const isDay    = view === 'day';
            const isMobile = view === 'mobile';

            $('#tb-day-tabs').toggle(isWeek || isDay);
            $('#tb-court-tabs').toggle(isMobile);
            $('#tb-grid-header').toggle(isWeek || isDay);

            // Week title visibility
            $('.tb-week-title').toggle(isWeek);
            $('#tb-day-title').toggle(isDay || isMobile);

            // Court count CSS var for grid
            const courtCount = this.courts.length;
            if (isWeek || isDay) {
                const cols = isWeek ? courtCount : courtCount;
                $('#tb-grid').css('--tb-court-count', cols);
                $('#tb-grid-header, .tb-slots-row').css(
                    'grid-template-columns',
                    `64px repeat(${cols}, 1fr)`
                );
            }

            if (save) this.load();
        },

        bindViewSwitcher() {
            $(document).on('click', '.tb-view-btn', (e) => {
                const v = $(e.currentTarget).data('view');
                if (v !== this.view) this.setView(v);
            });
        },

        // ── Day Tabs ──────────────────────────────────────────
        bindDayTabs() {
            $(document).on('click', '.tb-day-tab:not([disabled])', (e) => {
                const $btn = $(e.currentTarget);
                $('.tb-day-tab').removeClass('tb-day-tab--active');
                $btn.addClass('tb-day-tab--active');
                this.activeDate = $btn.data('date');
                this.updateDayTitle(this.activeDate);
                this.load();
            });
            this.updateDayTitle(this.activeDate);
        },

        updateDayTitle(date) {
            if (!date) return;
            const d = new Date(date + 'T00:00:00');
            const label = d.toLocaleDateString(LOC, { weekday: 'long', day: 'numeric', month: 'long' });
            $('#tb-day-title').text(label);
        },

        // ── Court Tabs (Mobile) ───────────────────────────────
        bindCourtTabs() {
            $(document).on('click', '.tb-court-tab', (e) => {
                const $btn = $(e.currentTarget);
                $('.tb-court-tab').removeClass('tb-court-tab--active');
                $btn.addClass('tb-court-tab--active');
                this.activeCourt = $btn.data('court');
                this.load();
            });
        },

        // ── Load + Render dispatcher ──────────────────────────
        load() {
            if (this.view === 'week') {
                this.loadWeek();
            } else if (this.view === 'day') {
                this.loadDay(this.activeDate);
            } else {
                this.loadMobile(this.activeDate, this.activeCourt);
            }
        },

        // ── WEEK VIEW ─────────────────────────────────────────
        loadWeek() {
            this.showSpinner();
            const weekStart = window.TB_WEEK_START;
            const weekEnd   = window.TB_WEEK_END;

            // Collect 7 days × N courts
            const dates = [];
            for (let d = 0; d < 7; d++) {
                const dt = new Date(weekStart + 'T00:00:00');
                dt.setDate(dt.getDate() + d);
                dates.push(dt.toISOString().slice(0, 10));
            }

            const promises = [];
            dates.forEach(date => {
                this.courts.forEach(c => {
                    promises.push(this.fetchSlots(c.id, date).then(slots => ({ date, courtId: c.id, slots })));
                });
            });

            Promise.all(promises).then(results => {
                // Organise: date → courtId → slots
                const map = {};
                results.forEach(({ date, courtId, slots }) => {
                    if (!map[date]) map[date] = {};
                    map[date][courtId] = slots;
                });
                this.renderWeek(dates, map);
            });
        },

        renderWeek(dates, map) {
            const today    = window.TB_TODAY;
            const courtCount = this.courts.length;
            const colDef   = `64px repeat(${courtCount}, 1fr)`;

            // Rebuild header with date columns
            let headerHtml = '<div class="tb-grid__time-col"></div>';
            this.courts.forEach(c => {
                headerHtml += `<div class="tb-grid__court-col"><strong>${this.esc(c.name)}</strong><span class="tb-court-price">${this.fmtPrice(c.price)} €/h</span></div>`;
            });
            $('#tb-grid-header').html(headerHtml).css('grid-template-columns', colDef).show();

            // For each time slot (from first non-past day), build rows across 7 days
            // We render one row per time-slot, one column per court×day — too wide.
            // Instead: render separate sub-tables per day with a date header between them
            let html = '';
            const dayNames = ['So','Mo','Di','Mi','Do','Fr','Sa'];

            dates.forEach(date => {
                const isPast = date < today;
                const dt     = new Date(date + 'T00:00:00');
                const label  = dt.toLocaleDateString(LOC, { weekday: 'short' }) + ' ' + dt.toLocaleDateString(LOC, { day: '2-digit', month: '2-digit' });

                html += `<div class="tb-week-day-header${isPast ? ' tb-week-day-past' : ''}">${label}</div>`;

                const firstCourt = this.courts[0];
                const slots = map[date]?.[firstCourt?.id] || [];

                if (!slots.length) {
                    html += `<div class="tb-slots-row" style="grid-template-columns:${colDef}"><div class="tb-time-label"></div>${this.courts.map(() => '<div class="tb-slot" style="color:var(--tb-gray);font-size:11px">Keine Slots</div>').join('')}</div>`;
                    return;
                }

                slots.forEach((slot, idx) => {
                    html += `<div class="tb-slots-row" style="grid-template-columns:${colDef}">`;
                    html += `<div class="tb-time-label">${slot.start}</div>`;
                    this.courts.forEach(c => {
                        const s = map[date]?.[c.id]?.[idx];
                        if (!s) { html += '<div class="tb-slot tb-slot--booked">—</div>'; return; }
                        if (isPast) {
                            html += '<div class="tb-slot tb-slot--booked" style="opacity:.4">—</div>';
                        } else if (s.available) {
                            html += this.slotHtml(c, date, s.start, s.end);
                        } else {
                            html += this.bookedHtml(c, date, s);
                        }
                    });
                    html += '</div>';
                });
            });

            $('#tb-slots-container').html(html);
            this.bindSlotClicks();
        },

        // ── DAY VIEW ──────────────────────────────────────────
        loadDay(date) {
            this.showSpinner();
            const courtCount = this.courts.length;
            const colDef = `64px repeat(${courtCount}, 1fr)`;

            let headerHtml = '<div class="tb-grid__time-col"></div>';
            this.courts.forEach(c => {
                headerHtml += `<div class="tb-grid__court-col"><strong>${this.esc(c.name)}</strong><span class="tb-court-price">${this.fmtPrice(c.price)} €/h</span></div>`;
            });
            $('#tb-grid-header').html(headerHtml).css('grid-template-columns', colDef).show();

            const promises = this.courts.map(c => this.fetchSlots(c.id, date).then(slots => ({ courtId: c.id, slots })));
            Promise.all(promises).then(results => {
                const map = {};
                results.forEach(({ courtId, slots }) => { map[courtId] = slots; });

                const baseSlots = map[this.courts[0]?.id] || [];
                if (!baseSlots.length) {
                    $('#tb-slots-container').html('<p style="padding:20px;color:var(--tb-gray)">' + L('no_slots') + '</p>');
                    return;
                }

                let html = '';
                baseSlots.forEach((slot, idx) => {
                    html += `<div class="tb-slots-row" style="grid-template-columns:${colDef}">`;
                    html += `<div class="tb-time-label">${slot.start}</div>`;
                    this.courts.forEach(c => {
                        const s = map[c.id]?.[idx];
                        if (!s) { html += '<div class="tb-slot tb-slot--booked">—</div>'; return; }
                        html += s.available ? this.slotHtml(c, date, s.start, s.end) : this.bookedHtml(c, date, s);
                    });
                    html += '</div>';
                });
                $('#tb-slots-container').html(html);
                this.bindSlotClicks();
            });
        },

        // ── MOBILE VIEW ───────────────────────────────────────
        loadMobile(date, courtId) {
            this.showSpinner();
            $('#tb-grid-header').hide();

            this.fetchSlots(courtId, date).then(slots => {
                const court = this.courts.find(c => c.id == courtId);
                if (!slots.length) {
                    $('#tb-slots-container').html('<p style="padding:20px;color:var(--tb-gray)">' + L('no_slots') + '</p>');
                    return;
                }

                let html = '<div class="tb-mobile-list">';
                slots.forEach(s => {
                    if (s.available) {
                        html += `<div class="tb-mobile-slot tb-mobile-slot--free"
                            data-court="${courtId}"
                            data-date="${date}"
                            data-start="${s.start}"
                            data-end="${s.end}"
                            data-price="${court?.price || 0}"
                            data-court-name="${this.esc(court?.name || '')}"
                            role="button" tabindex="0">
                            <div>
                                <div class="tb-mobile-slot__time">${s.start} – ${s.end}</div>
                                <div class="tb-mobile-slot__price">${this.fmtPrice(court?.price || 0)} €</div>
                            </div>
                            <button class="tb-mobile-book-btn" tabindex="-1">Buchen</button>
                        </div>`;
                    } else {
                        const wl = TB.waitlist && date >= (window.TB_TODAY || '');
                        html += `<div class="tb-mobile-slot tb-mobile-slot--booked${wl ? ' tb-mobile-slot--wait' : ''}"
                            ${wl ? `data-court="${courtId}" data-date="${date}" data-start="${s.start}" data-end="${s.end}" data-court-name="${this.esc(court?.name || '')}" role="button" tabindex="0"` : ''}>
                            <div class="tb-mobile-slot__time">${s.start} – ${s.end}</div>
                            <span class="tb-mobile-slot__label" style="color:var(--tb-booked-text)">${wl ? L('booked_wl') : L('booked')}</span>
                        </div>`;
                    }
                });
                html += '</div>';
                $('#tb-slots-container').html(html);
                this.bindMobileSlotClicks();
            });
        },

        // ── AJAX ──────────────────────────────────────────────
        fetchSlots(courtId, date) {
            return new Promise(resolve => {
                $.ajax({
                    url: TB.ajax_url, method: 'POST',
                    data: { action: 'tb_get_slots', nonce: TB.nonce, court_id: courtId, date },
                    success: r => resolve(r.success ? r.data : []),
                    error:   () => resolve([]),
                });
            });
        },

        // ── Slot HTML ─────────────────────────────────────────
        slotHtml(court, date, start, end) {
            return `<div class="tb-slot tb-slot--free"
                role="button" tabindex="0"
                data-court="${court.id}"
                data-date="${date}"
                data-start="${start}"
                data-end="${end}"
                data-price="${court.price}"
                data-court-name="${this.esc(court.name)}"
                aria-label="${this.esc(L('book_aria', court.name, start, end))}">${this.esc(L('available'))}</div>`;
        },

        // Belegter Slot: bei eingeschalteter Warteliste (und nicht in der Vergangenheit) anklickbar
        bookedHtml(court, date, s) {
            if (!TB.waitlist || date < (window.TB_TODAY || '')) return '<div class="tb-slot tb-slot--booked">' + L('booked') + '</div>';
            return `<div class="tb-slot tb-slot--booked tb-slot--wait" role="button" tabindex="0"
                data-court="${court.id}" data-date="${date}" data-start="${s.start}" data-end="${s.end}"
                data-court-name="${this.esc(court.name)}" title="${this.esc(L('wl_hint'))}">${this.esc(L('booked_wl'))}</div>`;
        },

        // ── Warteliste ────────────────────────────────────────
        bindWaitlist() {
            if (!TB.waitlist) return;
            $(document).off('click.tbwl keydown.tbwl')
                .on('click.tbwl', '.tb-slot--wait, .tb-mobile-slot--wait', e => this.openWaitlist($(e.currentTarget)))
                .on('keydown.tbwl', '.tb-slot--wait, .tb-mobile-slot--wait', e => { if (e.key === 'Enter' || e.key === ' ') this.openWaitlist($(e.currentTarget)); });
        },
        openWaitlist($el) {
            const d = $el.data();
            const u = TB.waitlist_user || {};
            $('#tb-wl-modal').remove();
            const box = `<div id="tb-wl-modal" style="position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100000;display:flex;align-items:center;justify-content:center">
                <div style="background:#fff;border-radius:10px;padding:22px;max-width:380px;width:92%;font-size:14px">
                    <h3 style="margin:0 0 6px">${this.esc(L('wl_title'))}</h3>
                    <p style="margin:0 0 4px"><strong>${this.esc(d.courtName || L('court'))}</strong> · ${this.esc(d.date)} · ${this.esc(L('time_range_short', d.start, d.end))}</p>
                    <p style="margin:0 0 10px;color:#555">Wir benachrichtigen dich per E-Mail, sobald der Termin frei wird. Gebucht wird nichts automatisch.</p>
                    <input id="tb-wl-name" type="text" placeholder="${this.esc(L('wl_name'))}" value="${this.esc(u.name || '')}" style="width:100%;margin-bottom:6px;padding:8px;box-sizing:border-box">
                    <input id="tb-wl-email" type="email" placeholder="E-Mail" value="${this.esc(u.email || '')}" style="width:100%;margin-bottom:6px;padding:8px;box-sizing:border-box">
                    <input id="tb-wl-phone" type="text" placeholder="Telefon (optional)" style="width:100%;margin-bottom:6px;padding:8px;box-sizing:border-box">
                    <input id="tb-wl-website" type="text" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
                    <div id="tb-wl-msg" style="min-height:18px;margin:4px 0;color:#b32d2e"></div>
                    <div style="display:flex;gap:8px;justify-content:flex-end">
                        <button type="button" id="tb-wl-close" style="padding:8px 14px">${this.esc(L('wl_close'))}</button>
                        <button type="button" id="tb-wl-send" style="padding:8px 14px;background:#2D6A3F;color:#fff;border:0;border-radius:6px">Eintragen</button>
                    </div></div></div>`;
            $('body').append(box);
            $('#tb-wl-close').on('click', () => $('#tb-wl-modal').remove());
            $('#tb-wl-send').on('click', () => {
                const name = $.trim($('#tb-wl-name').val()), email = $.trim($('#tb-wl-email').val());
                if (!name) return $('#tb-wl-msg').text(L('wl_need_name'));
                if (!this.isEmail(email)) return $('#tb-wl-msg').text(L('wl_need_email'));
                $('#tb-wl-send').prop('disabled', true);
                $.ajax({ url: TB.ajax_url, method: 'POST', data: {
                    action: 'tb_waitlist_join', nonce: TB.nonce, court_id: d.court, booking_date: d.date, start_time: d.start, end_time: d.end,
                    name, email, phone: $.trim($('#tb-wl-phone').val()), website: $('#tb-wl-website').val(),
                }}).done(res => {
                    if (res.success) { $('#tb-wl-msg').css('color', '#1a7f37').text(res.data.message); $('#tb-wl-send').remove(); }
                    else { $('#tb-wl-msg').css('color', '#b32d2e').text(res.data?.message || L('error')); $('#tb-wl-send').prop('disabled', false); }
                }).fail(() => { $('#tb-wl-msg').text(L('conn_error')); $('#tb-wl-send').prop('disabled', false); });
            });
        },

        // ── Click binding ─────────────────────────────────────
        bindSlotClicks() {
            $(document).off('click.tbslot keydown.tbslot')
                .on('click.tbslot', '.tb-slot--free', e => this.openModal($(e.currentTarget)))
                .on('keydown.tbslot', '.tb-slot--free', e => { if (e.key==='Enter'||e.key===' ') this.openModal($(e.currentTarget)); });
        },
        bindMobileSlotClicks() {
            $(document).off('click.tbslot keydown.tbslot')
                .on('click.tbslot', '.tb-mobile-slot--free', e => this.openModal($(e.currentTarget)))
                .on('keydown.tbslot', '.tb-mobile-slot--free', e => { if (e.key==='Enter'||e.key===' ') this.openModal($(e.currentTarget)); });
        },

        // ── Modal ─────────────────────────────────────────────
        openModal($el) {
            const detailsLogin = $('#tb-calendar-wrap').data('details-login');
            const isLoggedIn   = $('#tb-calendar-wrap').data('is-logged-in');

            this.slot = {
                court_id:     $el.data('court'),
                court_name:   $el.data('court-name'),
                booking_date: $el.data('date'),
                start_time:   $el.data('start'),
                end_time:     $el.data('end'),
                price:        parseFloat($el.data('price')) || 0,
            };

            const s = this.slot;
            const dateStr = new Date(s.booking_date + 'T00:00:00')
                .toLocaleDateString(LOC, { weekday:'long', day:'numeric', month:'long', year:'numeric' });
            const summary = `<strong>${s.court_name}</strong><br>${dateStr}<br>${L('time_range', s.start_time, s.end_time)}`;

            // If details require login and user is not logged in: show login hint only
            if (detailsLogin && !isLoggedIn) {
                $('#tb-modal-summary-login').html(summary);
                $('#tb-login-hint').show();
                $('#tb-booking-form').hide();
            } else {
                $('#tb-modal-summary').html(summary);
                const requirePayment = $('#tb-calendar-wrap').data('require-payment');
                const priceHtml = requirePayment
                    ? `Preis: <strong>${this.fmtPrice(s.price)} €</strong>`
                    : (s.price > 0 ? `Preis: <strong>${this.fmtPrice(s.price)} €</strong>` : 'Kostenfrei');
                $('#tb-price-display').html(priceHtml);
                $('#tb-error').prop('hidden', true);
                $('#tb-form-wrap').show();
                $('#tb-success-wrap').prop('hidden', true);
                $('#tb-login-hint').hide();
                $('#tb-booking-form').show();
            }

            $('#tb-modal').attr('aria-hidden', 'false');
            setTimeout(() => { ($('#tb-name').is(':visible') ? $('#tb-name') : $('.tb-modal__close')).first().focus(); }, 50);
        },

        bindModal() {
            $(document).on('click', '.tb-modal__close, #tb-btn-cancel', () => this.closeModal());
            $(document).on('click', '.tb-modal__backdrop', () => this.closeModal());
            $(document).on('keydown', e => { if (e.key === 'Escape') this.closeModal(); });
        },

        closeModal() {
            $('#tb-modal').attr('aria-hidden', 'true');
            this.slot = null;
        },

        // ── Submit ────────────────────────────────────────────
        bindSubmit() {
            $(document).on('click', '#tb-btn-confirm', () => this.submitBooking());
        },

        submitBooking() {
            const s = this.slot;
            if (!s) return;

            const name  = $.trim($('#tb-name').val());
            const email = $.trim($('#tb-email').val());
            const phone = $.trim($('#tb-phone').val());
            const notes = $.trim($('#tb-notes').val());
            const isPrivateEvent = $('#tb-private-event').is(':checked') ? 1 : 0;

            if (!name)  return this.showError(L('wl_need_name'));
            if (!email || !this.isEmail(email)) return this.showError(L('wl_need_email'));

            const $btn = $('#tb-btn-confirm');
            $btn.prop('disabled', true).text(L('please_wait'));
            $('#tb-error').prop('hidden', true);

            const captchaData = {};
            const cField  = TB.captcha_field  || 'g-recaptcha-response';
            const cGlobal = TB.captcha_global || 'grecaptcha';
            if (window[cGlobal] && typeof window[cGlobal].getResponse === 'function') {
                try { captchaData[cField] = window[cGlobal].getResponse(); } catch(e) { captchaData[cField] = ''; }
            } else {
                captchaData[cField] = '';
            }

            $.ajax({
                url: TB.ajax_url, method: 'POST',
                data: Object.assign({
                    action: 'tb_create_booking', nonce: TB.nonce,
                    court_id: s.court_id, booking_date: s.booking_date,
                    start_time: s.start_time, end_time: s.end_time,
                    guest_name: name, guest_email: email, guest_phone: phone, notes,
                    is_private_event: isPrivateEvent,
                    return_url: window.location.href.split('#')[0],   // dorthin kehrt der Kunde nach der Zahlung zurück
                }, captchaData),
                success: res => {
                    if (res.success) {
                        if (res.data.status === 'payment' && res.data.checkout_url) {
                            window.location.href = res.data.checkout_url;
                        } else if (res.data.status === 'payment_choice') {
                            this.showPaymentChoice(res.data);
                        } else {
                            this.showSuccess(res.data.message || L('booking_confirmed'));
                            this.load();
                        }
                    } else {
                        this.showError(res.data?.message || L('error'));
                        const requirePayment = $('#tb-calendar-wrap').data('require-payment');
                        $btn.prop('disabled', false).text(requirePayment ? L('pay_now') : L('book_now'));
                    }
                },
                error: () => {
                    this.showError(L('conn_error2'));
                    $btn.prop('disabled', false).text(L('retry'));
                },
            });
        },

        // Mehrere Zahlarten eingerichtet: Kunde wählt (die Buchung ist solange vorgemerkt)
        showPaymentChoice(d) {
            const self = this;
            $('#tb-form-wrap').hide();
            $('#tb-pay-choice').remove();
            const btns = (d.methods || []).map(m => `<button type="button" class="tb-pay-btn" data-provider="${self.esc(m.id)}"><span class="tb-pay-ico">${self.esc(m.icon)}</span> ${self.esc(m.label)}</button>`).join('');
            const $box = $(`<div id="tb-pay-choice" class="tb-pay-choice">
                <h3 class="tb-pay-title">${this.esc(L('pay_how'))}</h3>
                <p class="tb-pay-sum">Betrag: <strong>${self.esc(d.price)} €</strong></p>
                <div class="tb-pay-btns">${btns}</div>
                <p class="tb-pay-err" role="alert" hidden></p>
                <p class="tb-pay-hint">${this.esc(L('held_for_you', parseInt(d.minutes, 10) || 30))}</p>
                <button type="button" class="tb-pay-cancel">Abbrechen</button></div>`);
            $('#tb-form-wrap').after($box);
            const post = extra => $.ajax({ url: TB.ajax_url, method: 'POST', data: Object.assign({ action: 'tb_start_payment', nonce: TB.nonce, booking_id: d.booking_id, token: d.token }, extra) });
            $box.on('click', '.tb-pay-btn', function () {
                $box.find('button').prop('disabled', true); $box.find('.tb-pay-err').prop('hidden', true);
                post({ provider: $(this).data('provider') })
                    .done(res => {
                        if (res.success && res.data.checkout_url) { window.location.href = res.data.checkout_url; return; }
                        $box.find('.tb-pay-err').prop('hidden', false).text(res.data?.message || L('pay_failed'));
                        $box.find('.tb-pay-btn,.tb-pay-cancel').prop('disabled', false);
                    })
                    .fail(() => { $box.find('.tb-pay-err').prop('hidden', false).text(L('conn_error2')); $box.find('button').prop('disabled', false); });
            });
            $box.on('click', '.tb-pay-cancel', function () {
                $box.find('button').prop('disabled', true);
                post({ cancel: 1 }).always(() => {
                    $box.remove(); $('#tb-form-wrap').show();
                    $('#tb-btn-confirm').prop('disabled', false).text($('#tb-calendar-wrap').data('require-payment') ? L('pay_now') : L('book_now'));
                    self.load();
                });
            });
        },

        showError(msg)   { $('#tb-error').prop('hidden', false).text(msg); },
        showSuccess(msg) {
            $('#tb-form-wrap').hide();
            $('#tb-success-wrap').prop('hidden', false);
            $('#tb-success-msg').text(msg);
        },
        showSpinner()    { $('#tb-slots-container').html('<div class="tb-slots-loading"><div class="tb-spinner"></div></div>'); },

        // ── Helpers ───────────────────────────────────────────
        isEmail(v)   { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); },
        esc(s)       { return $('<div>').text(String(s)).html(); },
        fmtPrice(p)  { return parseFloat(p).toFixed(2).replace('.', ','); },
        storageGet(k)   { try { return localStorage.getItem(k); } catch(e) { return null; } },
        storageSet(k,v) { try { localStorage.setItem(k, v); } catch(e) {} },
    };

    // ── Extra CSS for week-view day headers ───────────────────
    $('<style>')
        .text(`
            .tb-pay-choice{padding:18px 6px;text-align:center}
            .tb-pay-title{margin:0 0 6px;font-size:1.15em}.tb-pay-sum{margin:0 0 14px}
            .tb-pay-btns{display:flex;flex-direction:column;gap:10px;margin:0 0 12px}
            .tb-pay-btn{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:14px;border:2px solid #2D6A3F;border-radius:10px;background:#fff;color:#1d2327;font-size:1.05em;font-weight:600;cursor:pointer}
            .tb-pay-btn:hover:not(:disabled){background:#2D6A3F;color:#fff}.tb-pay-btn:disabled{opacity:.55;cursor:wait}.tb-pay-ico{font-size:1.3em}
            .tb-pay-err{color:#b32d2e;font-weight:600;margin:0 0 10px}.tb-pay-hint{color:#646970;font-size:.9em;margin:0 0 8px}
            .tb-pay-cancel{background:none;border:0;color:#2271b1;text-decoration:underline;cursor:pointer;font-size:.95em}
            .tb-week-day-header {
                grid-column: 1 / -1;
                background: var(--tb-green);
                color: #fff;
                font-weight: 700;
                font-size: 12px;
                padding: 6px 12px;
                letter-spacing: .04em;
                text-transform: uppercase;
            }
            .tb-week-day-past { background: var(--tb-gray) !important; }
        `)
        .appendTo('head');

    $(document).ready(() => App.init());

})(jQuery);
