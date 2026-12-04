/* ============ SmileCare — الموقع العام ============ */
(function () {
  'use strict';

  var DB = window.ClinicDB;
  var state = { serviceId: null, date: null, time: null };

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  /* ---------- بيانات العيادة ---------- */
  function applyClinic() {
    var s = DB.settings();
    $$('[data-clinic]').forEach(function (el) {
      var key = el.getAttribute('data-clinic');
      if (!s[key]) return;
      el.textContent = s[key];
      var kind = el.getAttribute('data-href');
      if (kind === 'tel') el.setAttribute('href', 'tel:' + String(s.phone).replace(/\s/g, ''));
      if (kind === 'mailto') el.setAttribute('href', 'mailto:' + s.email);
    });
    var st = DB.stats();
    var statEl = $('[data-stat="patients"]');
    if (statEl) statEl.textContent = toArabicDigits(String(Math.max(120, st.patients + 118)));
    document.title = s.clinicName + ' | حجز موعد أونلاين';
  }

  function toArabicDigits(str) {
    var map = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    return String(str).replace(/\d/g, function (d) { return map[+d]; });
  }

  /* ---------- الخدمات ---------- */
  var SVG_OPEN = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
  var SVG_CLOSE = '</svg>';
  var ICONS = [
    '<path d="M12 3c-2.2 0-3.2 1-4.8 1S4 3 4 6.6c0 3 1.4 4.5 1.7 7.4.3 3 .7 5.5 1.8 5.5s1.2-3.2 1.8-3.2 1 3.2 2 3.2 1.4-2.5 1.7-5.5c.3-2.9 1.7-4.4 1.7-7.4C15.6 3 14 3 12 3z"/>',
    '<path d="M12 4l1.7 4.3L18 10l-4.3 1.7L12 16l-1.7-4.3L6 10l4.3-1.7z"/><path d="M18 15.5l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7z"/>',
    '<path d="M12 3l7 3v5.2c0 4.3-2.9 7.8-7 9.8-4.1-2-7-5.5-7-9.8V6z"/><path d="M9.2 12l2 2 3.6-3.8"/>',
    '<circle cx="12" cy="12" r="8.5"/><path d="M12 8v8M8 12h8"/>',
    '<path d="M4 17l2-9 3 4 3-6 3 6 3-4 2 9z"/><path d="M4 19h16"/>',
    '<circle cx="12" cy="12" r="8.5"/><path d="M8.5 14.2c1 1.3 2.2 1.9 3.5 1.9s2.5-.6 3.5-1.9"/><path d="M9 9.5h.01M15 9.5h.01"/>',
    '<path d="M4 20l5-1 9.5-9.5a2.1 2.1 0 0 0-3-3L6 16z"/><path d="M14 6.5l3.5 3.5"/>',
    '<rect x="4" y="5" width="16" height="15" rx="3"/><path d="M8 3v4M16 3v4M4 10h16"/><path d="M9.5 15l1.8 1.8L15 13"/>'
  ];
  function renderServices() {
    var box = $('#servicesGrid');
    var s = DB.settings();
    var list = DB.services(true);
    box.innerHTML = list.map(function (srv, i) {
      return '' +
        '<article class="service-card">' +
          '<div class="service-ico" aria-hidden="true">' + SVG_OPEN + ICONS[i % ICONS.length] + SVG_CLOSE + '</div>' +
          '<h3>' + esc(srv.name) + '</h3>' +
          '<p>' + esc(srv.desc || '') + '</p>' +
          '<div class="service-meta">' +
            '<span class="price">' + toArabicDigits(srv.price) + ' <small>' + esc(s.currency) + '</small></span>' +
            '<span class="duration">' + toArabicDigits(srv.duration) + ' دقيقة</span>' +
          '</div>' +
          '<button class="btn btn-ghost btn-sm" style="margin-top:.9rem;" data-book="' + esc(srv.id) + '">احجز الخدمة دي</button>' +
        '</article>';
    }).join('');

    $$('[data-book]', box).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-book');
        $('#serviceSelect').value = id;
        state.serviceId = id;
        renderSlots();
        $('#booking').scrollIntoView({ behavior: 'smooth', block: 'start' });
        setTimeout(function () { $('#dateInput').focus(); }, 500);
      });
    });
  }

  /* ---------- ساعات العمل ---------- */
  function renderHours() {
    var today = DB.dayIndex(DB.todayISO());
    $('#hoursBody').innerHTML = DB.DAY_NAMES.map(function (name, idx) {
      var h = DB.load().hours[String(idx)] || { open: false };
      var cls = idx === today ? ' class="today"' : '';
      return '<tr' + cls + '><td>' + esc(name) + (idx === today ? ' (النهاردة)' : '') + '</td>' +
        (h.open
          ? '<td>' + DB.fmtTime(h.from) + '</td><td>' + DB.fmtTime(h.to) + '</td>'
          : '<td class="closed" colspan="2">مغلق</td>') +
        '</tr>';
    }).join('');

    var h = DB.hoursFor(DB.todayISO());
    $('#todayHours').textContent = h.open
      ? 'النهاردة من ' + DB.fmtTime(h.from) + ' لـ ' + DB.fmtTime(h.to)
      : 'النهاردة مغلق';
  }

  /* ---------- أقرب موعد ---------- */
  function renderNextSlot() {
    var el = $('#nextSlotText');
    var next = DB.nextAvailable(21);
    if (!next) { el.textContent = 'مفيش مواعيد فاضية قريبًا'; return; }
    el.textContent = DB.fmtDateShort(next.date) + ' — ' + DB.fmtTime(next.time);
  }

  /* ---------- الحجز ---------- */
  function fillServices() {
    var sel = $('#serviceSelect');
    var list = DB.services(true);
    sel.innerHTML = list.map(function (s) {
      return '<option value="' + esc(s.id) + '">' + esc(s.name) + ' — ' + toArabicDigits(s.duration) + ' دقيقة</option>';
    }).join('');
    state.serviceId = list.length ? list[0].id : null;
  }

  function renderSlots() {
    var box = $('#slotsBox');
    var hint = $('#slotHint');
    if (!state.serviceId) { box.innerHTML = '<div class="slots-empty">اختر خدمة الأول</div>'; return; }
    if (!state.date) { box.innerHTML = '<div class="slots-empty">اختار اليوم</div>'; hint.textContent = ''; return; }

    var slots = DB.slotsFor(state.date, state.serviceId);
    var service = DB.serviceById(state.serviceId);
    if (!slots.length) {
      box.innerHTML = '<div class="slots-empty">مفيش مواعيد متاحة في اليوم ده. جرّب يوم تاني.</div>';
      hint.textContent = '';
      state.time = null;
      return;
    }
    hint.textContent = '(' + toArabicDigits(slots.length) + ' موعد)';
    box.innerHTML = slots.map(function (s) {
      return '<button type="button" class="slot' + (state.time === s.time ? ' sel' : '') + '" data-time="' + esc(s.time) + '">' + esc(s.label) + '</button>';
    }).join('');
    $$('.slot', box).forEach(function (b) {
      b.addEventListener('click', function () {
        state.time = b.getAttribute('data-time');
        $$('.slot', box).forEach(function (x) { x.classList.remove('sel'); });
        b.classList.add('sel');
      });
    });
    if (state.time && !slots.some(function (s) { return s.time === state.time; })) state.time = null;
    if (!service) return;
  }

  function showAlert(msg) {
    var el = $('#bookAlert');
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(showAlert.t);
    showAlert.t = setTimeout(function () { el.classList.remove('show'); }, 5000);
  }

  function bookingSubmit(e) {
    e.preventDefault();
    var name = $('#nameInput').value.trim();
    var phone = $('#phoneInput').value.trim();
    var notes = $('#notesInput').value.trim();
    var err = null;

    $('#nameInput').classList.remove('err');
    $('#phoneInput').classList.remove('err');
    $('#serviceSelect').classList.remove('err');

    if (!state.serviceId) err = 'اختار الخدمة الأول.';
    else if (!state.date) err = 'اختار اليوم اللي يناسبك.';
    else if (!state.time) err = 'اختار ميعاد من الأوقات المتاحة.';
    else if (name.length < 3) { err = 'اكتب اسمك بالكامل.'; $('#nameInput').classList.add('err'); }
    else if (!DB.isValidPhone(phone)) { err = 'رقم الموبايل مش صحيح. اكتبه كده: 01xxxxxxxxx'; $('#phoneInput').classList.add('err'); }

    if (err) { showAlert(err); return; }

    var btn = $('#bookBtn');
    btn.disabled = true;
    var res = DB.addAppointment({
      serviceId: state.serviceId,
      date: state.date,
      time: state.time,
      name: name,
      phone: phone,
      notes: notes
    });
    btn.disabled = false;

    if (!res.ok) {
      showAlert(res.error);
      renderSlots();
      return;
    }

    var a = res.appointment;
    var srv = DB.serviceById(a.serviceId);
    var s = DB.settings();
    $('#successCode').textContent = a.code;
    $('#successSummary').innerHTML = '' +
      '<div><span>الاسم</span><span>' + esc(a.name) + '</span></div>' +
      '<div><span>الخدمة</span><span>' + esc(srv ? srv.name : '') + '</span></div>' +
      '<div><span>اليوم</span><span>' + esc(DB.fmtDate(a.date)) + '</span></div>' +
      '<div><span>الوقت</span><span>' + esc(DB.fmtTime(a.time)) + '</span></div>' +
      '<div><span>السعر التقديري</span><span>' + toArabicDigits(srv ? srv.price : 0) + ' ' + esc(s.currency) + '</span></div>';

    $('#bookingForm').style.display = 'none';
    $('#successPanel').classList.add('show');
    renderNextSlot();
  }

  function resetBooking() {
    $('#bookingForm').reset();
    $('#successPanel').classList.remove('show');
    $('#bookingForm').style.display = '';
    state.time = null;
    fillServices();
    $('#dateInput').value = DB.todayISO();
    state.date = DB.todayISO();
    renderSlots();
  }

  /* ---------- استعلام ---------- */
  function lookup(e) {
    e.preventDefault();
    var phone = $('#lookupPhone').value.trim();
    var box = $('#lookupResults');
    if (!DB.isValidPhone(phone)) {
      box.innerHTML = '<div class="lookup-item">اكتب رقم موبايل صحيح.</div>';
      return;
    }
    var list = DB.appointmentsByPhone(phone);
    if (!list.length) {
      box.innerHTML = '<div class="lookup-item">مفيش مواعيد محجوزة بالرقم ده.</div>';
      return;
    }
    box.innerHTML = list.map(function (a) {
      var srv = DB.serviceById(a.serviceId);
      var st = DB.STATUS[a.status] || DB.STATUS.pending;
      return '<div class="lookup-item">' +
        '<div><strong>' + esc(srv ? srv.name : 'موعد') + '</strong>' +
        '<div class="meta">' + esc(DB.fmtDate(a.date)) + ' — ' + esc(DB.fmtTime(a.time)) + ' · كود ' + esc(a.code) + '</div></div>' +
        '<span class="badge ' + st.cls + '">' + esc(st.label) + '</span>' +
        '</div>';
    }).join('');
  }

  /* ---------- تشغيل ---------- */
  function init() {
    applyClinic();
    renderServices();
    renderHours();
    renderNextSlot();

    var today = DB.todayISO();
    var dateInput = $('#dateInput');
    dateInput.min = today;
    dateInput.value = today;
    state.date = today;

    fillServices();
    renderSlots();

    $('#serviceSelect').addEventListener('change', function () {
      state.serviceId = this.value;
      state.time = null;
      renderSlots();
    });
    dateInput.addEventListener('change', function () {
      state.date = this.value;
      state.time = null;
      renderSlots();
    });
    $('#bookingForm').addEventListener('submit', bookingSubmit);
    $('#newBookingBtn').addEventListener('click', resetBooking);
    $('#lookupForm').addEventListener('submit', lookup);

    $('#menuToggle').addEventListener('click', function () {
      $('#siteHeader').classList.toggle('open');
    });
    $$('#mainNav a').forEach(function (a) {
      a.addEventListener('click', function () { $('#siteHeader').classList.remove('open'); });
    });

    $('#year').textContent = new Date().getFullYear();

    window.addEventListener('clinic:change', function () {
      applyClinic();
      renderServices();
      renderHours();
      renderNextSlot();
      renderSlots();
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
