/* ============ SmileCare — لوحة تحكم العيادة ============ */
(function () {
  'use strict';

  var DB = window.ClinicDB;
  var SESSION_KEY = 'smilecare_admin_session';
  var state = {
    view: 'dashboard',
    range: 'today',
    status: '',
    search: '',
    regMonth: '',
    regService: '',
    regAttend: ''
  };

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function num(n) {
    var map = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    return String(n).replace(/\d/g, function (d) { return map[+d]; });
  }

  var toastTimer;
  function toast(msg) {
    var el = $('#toast');
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove('show'); }, 2600);
  }

  /* ---------- auth ---------- */
  function isLogged() {
    try { return sessionStorage.getItem(SESSION_KEY) === '1'; } catch (e) { return false; }
  }
  function login(e) {
    e.preventDefault();
    var user = $('#loginUser').value.trim();
    var pass = $('#loginPass').value;
    var s = DB.settings();
    if (user === s.adminUser && pass === s.adminPass) {
      try { sessionStorage.setItem(SESSION_KEY, '1'); } catch (err) {}
      showApp();
    } else {
      var box = $('#loginError');
      box.textContent = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
      box.classList.add('show');
    }
  }
  function logout() {
    try { sessionStorage.removeItem(SESSION_KEY); } catch (e) {}
    $('#app').classList.remove('show');
    $('#loginScreen').style.display = '';
    $('#loginPass').value = '';
    $('#loginError').classList.remove('show');
  }
  function showApp() {
    $('#loginScreen').style.display = 'none';
    $('#app').classList.add('show');
    renderAll();
  }

  /* ---------- navigation ---------- */
  var TITLES = {
    dashboard: 'لوحة التحكم',
    appointments: 'المواعيد',
    register: 'سجل الكشف',
    services: 'الخدمات والأسعار',
    hours: 'ساعات العمل',
    settings: 'إعدادات العيادة'
  };
  function go(view) {
    state.view = view;
    $$('#sideNav button').forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-view') === view);
    });
    $$('.view').forEach(function (v) {
      v.classList.toggle('show', v.id === 'view-' + view);
    });
    $('#viewTitle').textContent = TITLES[view] || '';
    renderAll();
  }

  /* ---------- shared bits ---------- */
  function statusBadge(status) {
    var st = DB.STATUS[status] || DB.STATUS.pending;
    return '<span class="badge ' + st.cls + '">' + esc(st.label) + '</span>';
  }
  function serviceName(id) {
    var s = DB.serviceById(id);
    return s ? s.name : 'خدمة محذوفة';
  }
  function emptyBox(text) {
    return '<div class="empty"><span class="big">🗓</span>' + esc(text) + '</div>';
  }

  /* ---------- واتساب ---------- */
  function waNumber(phone) {
    var d = String(phone || '').replace(/\D/g, '');
    if (!d) return '';
    if (d.indexOf('00') === 0) d = d.slice(2);
    if (d.charAt(0) === '0') d = '20' + d.slice(1);
    return d;
  }

  function waLink(a) {
    var n = waNumber(a.phone);
    if (!n) return '';
    var s = DB.settings();
    var msg = 'مرحباً ' + a.name + '،\n' +
      'موعدك في ' + s.clinicName + ' يوم ' + DB.fmtDate(a.date) + ' الساعة ' + DB.fmtTime(a.time) + '.\n' +
      'كود الحجز: ' + a.code + '\n' +
      'لو محتاج تغيّر الموعد أو تأكده، ابعتلنا هنا.';
    return 'https://wa.me/' + n + '?text=' + encodeURIComponent(msg);
  }

  function waButton(a) {
    var href = waLink(a);
    if (!href) return '';
    return '<a class="icon-btn wa" href="' + href + '" target="_blank" rel="noopener">واتساب</a>';
  }

  /* ---------- dashboard ---------- */
  function renderDashboard() {
    var s = DB.stats();
    var settings = DB.settings();
    $('#statsBox').innerHTML = '' +
      '<div class="stat-card accent">' +
        '<div class="label">مواعيد النهاردة</div>' +
        '<div class="value">' + num(s.todayCount) + ' <small>موعد</small></div>' +
      '</div>' +
      '<div class="stat-card">' +
        '<div class="label">محتاجة تأكيد</div>' +
        '<div class="value">' + num(s.pendingCount) + ' <small>حجز</small></div>' +
      '</div>' +
      '<div class="stat-card">' +
        '<div class="label">مواعيد جاية</div>' +
        '<div class="value">' + num(s.upcomingCount) + ' <small>موعد</small></div>' +
      '</div>' +
      '<div class="stat-card">' +
        '<div class="label">إجمالي المرضى</div>' +
        '<div class="value">' + num(s.patients) + ' <small>مريض</small></div>' +
      '</div>';

    var todayList = s.today.slice().sort(function (a, b) { return DB.timeToMin(a.time) - DB.timeToMin(b.time); });
    $('#todayList').innerHTML = todayList.length
      ? '<div class="table-wrap"><table class="data"><thead><tr><th>الوقت</th><th>المريض</th><th>الخدمة</th><th>الحالة</th><th></th></tr></thead><tbody>' +
        todayList.map(function (a) {
          return '<tr>' +
            '<td class="nowrap"><strong>' + esc(DB.fmtTime(a.time)) + '</strong></td>' +
            '<td><div class="cell-name">' + esc(a.name) + '</div><div class="cell-sub" dir="ltr">' + esc(a.phone) + '</div></td>' +
            '<td>' + esc(serviceName(a.serviceId)) + '</td>' +
            '<td>' + statusBadge(a.status) + '</td>' +
            '<td><div class="actions">' +
              (a.status === 'pending' ? '<button class="icon-btn" data-act="confirm" data-id="' + esc(a.id) + '">تأكيد</button>' : '') +
              (a.status !== 'done' && a.status !== 'cancelled' ? '<button class="icon-btn" data-act="done" data-id="' + esc(a.id) + '">تم</button>' : '') +
            '</div></td>' +
          '</tr>';
        }).join('') + '</tbody></table></div>'
      : emptyBox('مفيش مواعيد النهاردة');

    var week = DB.weekSeries();
    var max = Math.max.apply(null, week.map(function (d) { return d.count; }).concat([1]));
    var todayISO = DB.todayISO();
    $('#weekChart').innerHTML = week.map(function (d) {
      var h = Math.round((d.count / max) * 100);
      return '<div class="bar-wrap">' +
        '<span class="bar-val">' + num(d.count) + '</span>' +
        '<div class="bar' + (d.date === todayISO ? ' hi' : '') + '" style="height:' + Math.max(4, h) + '%"></div>' +
        '<span class="bar-label">' + esc(DB.DAY_NAMES[DB.dayIndex(d.date)].slice(0, 6)) + '</span>' +
        '</div>';
    }).join('');

    $('#pendingCount').textContent = s.pendingCount ? num(s.pendingCount) + ' حجز محتاج تأكيد' : 'كله متأكد';
    $('#pendingList').innerHTML = s.pending.length
      ? '<div class="table-wrap"><table class="data"><thead><tr><th>الكود</th><th>المريض</th><th>الخدمة</th><th>الموعد</th><th></th></tr></thead><tbody>' +
        s.pending.slice(0, 8).map(function (a) {
          return '<tr>' +
            '<td dir="ltr">' + esc(a.code) + '</td>' +
            '<td><div class="cell-name">' + esc(a.name) + '</div><div class="cell-sub" dir="ltr">' + esc(a.phone) + '</div></td>' +
            '<td>' + esc(serviceName(a.serviceId)) + '</td>' +
            '<td class="nowrap">' + esc(DB.fmtDateShort(a.date)) + ' — ' + esc(DB.fmtTime(a.time)) + '</td>' +
            '<td><div class="actions"><button class="icon-btn" data-act="confirm" data-id="' + esc(a.id) + '">تأكيد</button>' +
            '<button class="icon-btn del" data-act="cancel" data-id="' + esc(a.id) + '">إلغاء</button></div></td>' +
          '</tr>';
        }).join('') + '</tbody></table></div>'
      : emptyBox('مفيش حجوزات محتاجة تأكيد');

    $('#todayLabel').textContent = DB.fmtDate(todayISO) + ' — أهلاً ' + settings.doctorName;
  }

  /* ---------- appointments ---------- */
  function rangeDates() {
    var today = DB.todayISO();
    if (state.range === 'today') return [today, today];
    if (state.range === 'tomorrow') { var t = DB.addDays(today, 1); return [t, t]; }
    if (state.range === 'week') return [today, DB.addDays(today, 7)];
    return [null, null];
  }

  function filteredAppointments() {
    var r = rangeDates();
    var q = state.search.trim().toLowerCase();
    return DB.appointments().filter(function (a) {
      if (r[0] && (a.date < r[0] || a.date > r[1])) return false;
      if (state.status && a.status !== state.status) return false;
      if (q) {
        var hay = (a.name + ' ' + a.phone + ' ' + a.code + ' ' + serviceName(a.serviceId)).toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });
  }

  function renderAppointments() {
    var list = filteredAppointments();
    if (!list.length) {
      $('#appointmentsTable').innerHTML = emptyBox('مفيش مواعيد مطابقة للفلتر ده');
      return;
    }
    $('#appointmentsTable').innerHTML =
      '<table class="data"><thead><tr>' +
        '<th>الكود</th><th>المريض</th><th>الخدمة</th><th>اليوم</th><th>الوقت</th><th>الحالة</th><th>إجراءات</th>' +
      '</tr></thead><tbody>' +
      list.map(function (a) {
        return '<tr>' +
          '<td dir="ltr"><strong>' + esc(a.code) + '</strong></td>' +
          '<td><div class="cell-name">' + esc(a.name) + '</div><div class="cell-sub" dir="ltr">' + esc(a.phone) + '</div></td>' +
          '<td>' + esc(serviceName(a.serviceId)) + '</td>' +
          '<td>' + esc(DB.fmtDateShort(a.date)) + '</td>' +
          '<td class="nowrap">' + esc(DB.fmtTime(a.time)) + '</td>' +
          '<td>' + statusBadge(a.status) + '</td>' +
          '<td><div class="actions">' +
            (a.status === 'pending' ? '<button class="icon-btn" data-act="confirm" data-id="' + esc(a.id) + '">تأكيد</button>' : '') +
            (a.status !== 'done' && a.status !== 'cancelled' ? '<button class="icon-btn" data-act="done" data-id="' + esc(a.id) + '">تم</button>' : '') +
            (a.status !== 'cancelled' ? '<button class="icon-btn" data-act="cancel" data-id="' + esc(a.id) + '">إلغاء</button>' : '') +
            '<button class="icon-btn" data-act="edit" data-id="' + esc(a.id) + '">تعديل</button>' +
            waButton(a) +
            '<button class="icon-btn del" data-act="delete" data-id="' + esc(a.id) + '">حذف</button>' +
          '</div></td>' +
        '</tr>';
      }).join('') + '</tbody></table>';
  }

  function appointmentAction(act, id) {
    var a = DB.appointments().filter(function (x) { return x.id === id; })[0];
    if (!a) return;
    if (act === 'confirm') { DB.updateAppointment(id, { status: 'confirmed' }); toast('تم تأكيد الحجز ' + a.code); }
    else if (act === 'done') { DB.updateAppointment(id, { status: 'done' }); toast('تم تسجيل الحضور ' + a.code); }
    else if (act === 'cancel') { DB.updateAppointment(id, { status: 'cancelled' }); toast('تم إلغاء الحجز ' + a.code); }
    else if (act === 'noshow') { DB.updateAppointment(id, { status: 'noshow' }); toast('تم تسجيل إن المريض مجاش ' + a.code); }
    else if (act === 'delete') {
      confirmModal('حذف الموعد', 'هتحذف موعد ' + a.name + ' نهائيًا من السجل. مش هينفع ترجعه.', function () {
        DB.deleteAppointment(id);
        toast('تم حذف الموعد');
      });
      return;
    } else if (act === 'edit') { appointmentModal(a); return; }
    renderAll();
  }

  /* ---------- appointment modal ---------- */
  function appointmentModal(appt) {
    var isEdit = !!appt;
    var services = DB.services(true);
    var today = DB.todayISO();
    var data = appt ? DB.clone(appt) : {
      name: '', phone: '', serviceId: services.length ? services[0].id : '',
      date: today, time: '', notes: '', status: 'confirmed'
    };

    var wa = isEdit ? waLink(data) : '';
    var body = '' +
      (wa ? '<div style="margin-bottom:.8rem"><a class="btn btn-ghost btn-sm" href="' + wa + '" target="_blank" rel="noopener">إرسال الموعد على واتساب</a></div>' : '') +
      '<div class="form-grid">' +
        '<div class="field"><label>اسم المريض</label><input class="input" id="mName" value="' + esc(data.name) + '" placeholder="الاسم بالكامل"></div>' +
        '<div class="field"><label>رقم الموبايل</label><input class="input" id="mPhone" value="' + esc(data.phone) + '" inputmode="tel" placeholder="01xxxxxxxxx"></div>' +
        '<div class="field"><label>الخدمة</label><select class="select" id="mService">' +
          services.map(function (s) {
            return '<option value="' + esc(s.id) + '"' + (s.id === data.serviceId ? ' selected' : '') + '>' + esc(s.name) + ' — ' + num(s.duration) + ' د</option>';
          }).join('') +
        '</select></div>' +
        '<div class="field"><label>الحالة</label><select class="select" id="mStatus">' +
          Object.keys(DB.STATUS).map(function (k) {
            return '<option value="' + k + '"' + (k === data.status ? ' selected' : '') + '>' + esc(DB.STATUS[k].label) + '</option>';
          }).join('') +
        '</select></div>' +
        '<div class="field"><label>اليوم</label><input class="input" type="date" id="mDate" value="' + esc(data.date) + '" min="' + today + '"></div>' +
        '<div class="field"><label>الوقت</label><select class="select" id="mTime"></select></div>' +
        '<div class="field full"><label>ملاحظات</label><textarea class="textarea" id="mNotes">' + esc(data.notes || '') + '</textarea></div>' +
      '</div>' +
      '<div class="hint" id="mHint" style="margin-top:.6rem;"></div>';

    openModal(isEdit ? 'تعديل الموعد ' + data.code : 'حجز موعد يدوي', body, [
      { label: isEdit ? 'حفظ التعديلات' : 'حجز الموعد', cls: 'btn-primary', id: 'mSave' },
      { label: 'إلغاء', cls: 'btn-ghost', id: 'mCancel' }
    ]);

    function refreshTimes() {
      var date = $('#mDate').value;
      var sid = $('#mService').value;
      var ignore = isEdit ? data.id : null;
      var slots = DB.slotsFor(date, sid, ignore);
      var sel = $('#mTime');
      var current = sel.value || data.time;
      sel.innerHTML = slots.length
        ? slots.map(function (s) { return '<option value="' + esc(s.time) + '"' + (s.time === current ? ' selected' : '') + '>' + esc(s.label) + '</option>'; }).join('')
        : '<option value="">مفيش أوقات متاحة</option>';
      $('#mHint').textContent = slots.length ? '' : 'اليوم ده مقفول أو كله محجوز. جرّب يوم تاني أو غيّر الخدمة.';
    }

    $('#mDate').addEventListener('change', refreshTimes);
    $('#mService').addEventListener('change', refreshTimes);
    refreshTimes();

    $('#mCancel').addEventListener('click', closeModal);
    $('#mSave').addEventListener('click', function () {
      var name = $('#mName').value.trim();
      var phone = $('#mPhone').value.trim();
      var date = $('#mDate').value;
      var time = $('#mTime').value;
      var sid = $('#mService').value;
      var notes = $('#mNotes').value.trim();
      var status = $('#mStatus').value;

      if (name.length < 3) { toast('اكتب اسم المريض'); return; }
      if (!DB.isValidPhone(phone)) { toast('رقم الموبايل مش صحيح'); return; }
      if (!date || !time) { toast('اختار اليوم والوقت'); return; }
      var srv = DB.serviceById(sid);
      if (!srv) { toast('اختار الخدمة'); return; }

      if (isEdit) {
        var start = DB.timeToMin(time);
        var busy = DB.load().appointments.filter(function (x) {
          return x.date === date && x.id !== data.id && x.status !== 'cancelled';
        }).map(function (x) {
          var st = DB.timeToMin(x.time);
          return [st, st + (x.duration || 30)];
        });
        var conflict = busy.some(function (b) { return start < b[1] && b[0] < start + srv.duration; });
        if (conflict) { toast('الوقت ده محجوز لمريض تاني'); return; }
        DB.updateAppointment(data.id, {
          name: name, phone: DB.normalizePhone(phone), serviceId: sid, date: date, time: time,
          duration: srv.duration, notes: notes, status: status
        });
        toast('تم حفظ التعديلات');
      } else {
        var res = DB.addAppointment({ name: name, phone: phone, serviceId: sid, date: date, time: time, notes: notes });
        if (!res.ok) { toast(res.error); return; }
        if (status !== 'pending') DB.updateAppointment(res.appointment.id, { status: status });
        toast('تم حجز الموعد ' + res.appointment.code);
      }
      closeModal();
      renderAll();
    });
  }

  /* ---------- سجل الكشف ---------- */
  function attendanceOf(a) {
    if (a.status === 'done') return { key: 'came', label: 'حضر', cls: 'done' };
    if (a.status === 'noshow') return { key: 'missed', label: 'لم يحضر', cls: 'noshow' };
    if (a.status === 'cancelled') return { key: 'cancelled', label: 'ملغي', cls: 'cancelled' };
    if (a.date < DB.todayISO()) return { key: 'waiting', label: 'لسه مجاش', cls: 'pending' };
    return { key: 'waiting', label: 'قادم', cls: 'confirmed' };
  }

  function currentMonth() {
    return state.regMonth || DB.todayISO().slice(0, 7);
  }

  function registerRows() {
    var month = currentMonth();
    return DB.appointments().filter(function (a) {
      if (a.date.slice(0, 7) !== month) return false;
      if (state.regService && a.serviceId !== state.regService) return false;
      if (state.regAttend && attendanceOf(a).key !== state.regAttend) return false;
      return true;
    });
  }

  function renderRegister() {
    var month = currentMonth();
    var monthInput = $('#regMonth');
    if (monthInput && monthInput.value !== month) monthInput.value = month;

    var monthAll = DB.appointments().filter(function (a) { return a.date.slice(0, 7) === month; });
    var serviceFilter = $('#regService');
    if (serviceFilter) {
      var used = {};
      monthAll.forEach(function (a) { used[a.serviceId] = true; });
      serviceFilter.innerHTML = '<option value="">كل الخدمات</option>' + Object.keys(used).map(function (sid) {
        return '<option value="' + esc(sid) + '"' + (state.regService === sid ? ' selected' : '') + '>' + esc(serviceName(sid)) + '</option>';
      }).join('');
    }

    var rows = registerRows();
    var came = rows.filter(function (a) { return attendanceOf(a).key === 'came'; }).length;
    var missed = rows.filter(function (a) { return attendanceOf(a).key === 'missed'; }).length;
    var checks = rows.filter(function (a) { return serviceName(a.serviceId) === 'كشف'; }).length;
    var follows = rows.filter(function (a) { return serviceName(a.serviceId) === 'متابعة'; }).length;
    var patients = {};
    rows.forEach(function (a) { patients[a.phone] = true; });

    $('#regStats').innerHTML = '' +
      '<div class="stat-card accent"><div class="label">إجمالي الزيارات</div><div class="value">' + num(rows.length) + ' <small>زيارة</small></div></div>' +
      '<div class="stat-card"><div class="label">كشف</div><div class="value">' + num(checks) + ' <small>زيارة</small></div></div>' +
      '<div class="stat-card"><div class="label">متابعة</div><div class="value">' + num(follows) + ' <small>زيارة</small></div></div>' +
      '<div class="stat-card"><div class="label">حضر / لم يحضر</div><div class="value">' + num(came) + ' <small>منهم ' + num(missed) + ' لم يحضر</small></div></div>' +
      '<div class="stat-card"><div class="label">عدد المرضى</div><div class="value">' + num(Object.keys(patients).length) + ' <small>مريض</small></div></div>';

    if (!rows.length) {
      $('#regTable').innerHTML = emptyBox('مفيش زيارات في الشهر ده');
      return;
    }
    $('#regTable').innerHTML =
      '<table class="data"><thead><tr>' +
        '<th>المريض</th><th>النوع</th><th>التاريخ</th><th>الوقت</th><th>الحضور</th><th>إجراءات</th>' +
      '</tr></thead><tbody>' +
      rows.map(function (a) {
        var att = attendanceOf(a);
        return '<tr>' +
          '<td><div class="cell-name">' + esc(a.name) + '</div><div class="cell-sub" dir="ltr">' + esc(a.phone) + '</div></td>' +
          '<td>' + esc(serviceName(a.serviceId)) + '</td>' +
          '<td class="nowrap">' + esc(DB.fmtDateShort(a.date)) + '</td>' +
          '<td class="nowrap">' + esc(DB.fmtTime(a.time)) + '</td>' +
          '<td><span class="badge ' + att.cls + '">' + esc(att.label) + '</span></td>' +
          '<td><div class="actions">' +
            (a.status !== 'done' ? '<button class="icon-btn" data-act="done" data-id="' + esc(a.id) + '">حضر</button>' : '') +
            (a.status !== 'noshow' ? '<button class="icon-btn" data-act="noshow" data-id="' + esc(a.id) + '">لم يحضر</button>' : '') +
            '<button class="icon-btn" data-act="edit" data-id="' + esc(a.id) + '">تفاصيل</button>' +
            waButton(a) +
          '</div></td>' +
        '</tr>';
      }).join('') + '</tbody></table>';
  }

  function csvCell(v) {
    var s = String(v == null ? '' : v);
    if (/[",\n\r]/.test(s)) s = '"' + s.replace(/"/g, '""') + '"';
    return s;
  }

  function downloadRegister() {
    var rows = registerRows();
    var head = ['الاسم', 'الموبايل', 'النوع', 'التاريخ', 'الوقت', 'الحضور', 'حالة الموعد', 'كود الحجز'];
    var lines = [head.join(',')];
    rows.forEach(function (a) {
      var att = attendanceOf(a);
      var st = DB.STATUS[a.status] || { label: '' };
      lines.push([a.name, a.phone, serviceName(a.serviceId), a.date, a.time, att.label, st.label, a.code].map(csvCell).join(','));
    });
    var blob = new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var link = document.createElement('a');
    link.href = url;
    link.download = 'سجل-الكشف-' + currentMonth() + '.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
  }

  /* ---------- services ---------- */
  function renderServices() {
    var list = DB.services();
    var s = DB.settings();
    if (!list.length) {
      $('#servicesTable').innerHTML = emptyBox('مفيش خدمات مضافة');
      return;
    }
    $('#servicesTable').innerHTML =
      '<table class="data"><thead><tr><th>الخدمة</th><th>السعر</th><th>المدة</th><th>الحالة</th><th>إجراءات</th></tr></thead><tbody>' +
      list.map(function (srv) {
        return '<tr>' +
          '<td><div class="cell-name">' + esc(srv.name) + '</div><div class="cell-sub">' + esc(srv.desc || '') + '</div></td>' +
          '<td>' + num(srv.price) + ' ' + esc(s.currency) + '</td>' +
          '<td>' + num(srv.duration) + ' دقيقة</td>' +
          '<td>' + (srv.active === false ? '<span class="badge cancelled">مخفية</span>' : '<span class="badge confirmed">ظاهرة</span>') + '</td>' +
          '<td><div class="actions">' +
            '<button class="icon-btn" data-srv="edit" data-id="' + esc(srv.id) + '">تعديل</button>' +
            '<button class="icon-btn del" data-srv="delete" data-id="' + esc(srv.id) + '">حذف</button>' +
          '</div></td>' +
        '</tr>';
      }).join('') + '</tbody></table>';
  }

  function serviceModal(srv) {
    var isEdit = !!srv;
    var data = srv || { name: '', price: '', duration: 30, desc: '', active: true };
    var body = '' +
      '<div class="form-grid">' +
        '<div class="field full"><label>اسم الخدمة</label><input class="input" id="sName" value="' + esc(data.name) + '"></div>' +
        '<div class="field"><label>السعر</label><input class="input" id="sPrice" type="number" min="0" value="' + esc(data.price) + '"></div>' +
        '<div class="field"><label>المدة بالدقايق</label><input class="input" id="sDuration" type="number" min="15" step="15" value="' + esc(data.duration) + '"></div>' +
        '<div class="field full"><label>وصف مختصر</label><textarea class="textarea" id="sDesc">' + esc(data.desc || '') + '</textarea></div>' +
        '<div class="field full"><label style="display:flex;align-items:center;gap:.6rem;font-weight:700;">' +
          '<input type="checkbox" id="sActive"' + (data.active === false ? '' : ' checked') + '> ظاهرة للمرضى في الموقع' +
        '</label></div>' +
      '</div>';
    openModal(isEdit ? 'تعديل الخدمة' : 'خدمة جديدة', body, [
      { label: 'حفظ', cls: 'btn-primary', id: 'sSave' },
      { label: 'إلغاء', cls: 'btn-ghost', id: 'sCancel' }
    ]);
    $('#sCancel').addEventListener('click', closeModal);
    $('#sSave').addEventListener('click', function () {
      var name = $('#sName').value.trim();
      if (!name) { toast('اكتب اسم الخدمة'); return; }
      var payload = {
        name: name,
        price: Number($('#sPrice').value) || 0,
        duration: Number($('#sDuration').value) || 30,
        desc: $('#sDesc').value.trim(),
        active: $('#sActive').checked
      };
      if (isEdit) payload.id = data.id;
      DB.saveService(payload);
      closeModal();
      toast(isEdit ? 'تم تعديل الخدمة' : 'تمت إضافة الخدمة');
      renderAll();
    });
  }

  /* ---------- hours ---------- */
  function renderHours() {
    var db = DB.load();
    $('#slotMinutes').value = String(db.slotMinutes || 30);
    $('#hoursBox').innerHTML = DB.DAY_NAMES.map(function (name, idx) {
      var h = db.hours[String(idx)] || { open: false, from: '10:00', to: '18:00' };
      return '<div class="row-line">' +
        '<span class="day-name">' + esc(name) + '</span>' +
        '<div class="day-controls">' +
          '<label class="switch"><input type="checkbox" data-day="' + idx + '"' + (h.open ? ' checked' : '') + '><span class="track"></span></label>' +
          '<input class="time-input" type="time" data-from="' + idx + '" value="' + esc(h.from) + '"' + (h.open ? '' : ' disabled') + '>' +
          '<span class="hint">إلى</span>' +
          '<input class="time-input" type="time" data-to="' + idx + '" value="' + esc(h.to) + '"' + (h.open ? '' : ' disabled') + '>' +
        '</div>' +
      '</div>';
    }).join('');

    var closed = DB.load().closedDates.slice().sort();
    $('#closedChips').innerHTML = closed.length
      ? closed.map(function (d) {
          return '<span class="chip">' + esc(DB.fmtDate(d)) + '<button data-closed="' + esc(d) + '" aria-label="حذف">✕</button></span>';
        }).join('')
      : '<span class="hint">مفيش أيام إغلاق مضافة.</span>';
  }

  function saveHoursFromUI() {
    var db = DB.load();
    var hours = {};
    DB.DAY_NAMES.forEach(function (name, idx) {
      var chk = $('[data-day="' + idx + '"]');
      hours[String(idx)] = {
        open: !!(chk && chk.checked),
        from: ($('[data-from="' + idx + '"]') || {}).value || '10:00',
        to: ($('[data-to="' + idx + '"]') || {}).value || '18:00'
      };
    });
    DB.updateHours(hours, Number($('#slotMinutes').value) || 30);
    toast('تم حفظ ساعات العمل');
    renderHours();
    renderAll();
  }

  /* ---------- settings ---------- */
  function renderSettings() {
    var s = DB.settings();
    $('#setClinicName').value = s.clinicName || '';
    $('#setTagline').value = s.tagline || '';
    $('#setDoctorName').value = s.doctorName || '';
    $('#setDoctorTitle').value = s.doctorTitle || '';
    $('#setPhone').value = s.phone || '';
    $('#setWhatsapp').value = s.whatsapp || '';
    $('#setEmail').value = s.email || '';
    $('#setAddress').value = s.address || '';
    $('#setAdminUser').value = s.adminUser || '';
    $('#setAdminPass').value = '';
  }

  /* ---------- modal helpers ---------- */
  function openModal(title, bodyHtml, buttons) {
    $('#modalTitle').textContent = title;
    $('#modalBody').innerHTML = bodyHtml;
    var foot = $('#modalFoot');
    foot.innerHTML = '';
    (buttons || []).forEach(function (b) {
      var btn = document.createElement('button');
      btn.className = 'btn ' + (b.cls || 'btn-ghost');
      btn.id = b.id;
      btn.textContent = b.label;
      foot.appendChild(btn);
    });
    $('#modalBack').classList.add('show');
  }
  function closeModal() { $('#modalBack').classList.remove('show'); }

  function confirmModal(title, text, onYes) {
    openModal(title, '<p>' + esc(text) + '</p>', [
      { label: 'تأكيد', cls: 'btn-danger', id: 'cYes' },
      { label: 'رجوع', cls: 'btn-ghost', id: 'cNo' }
    ]);
    $('#cNo').addEventListener('click', closeModal);
    $('#cYes').addEventListener('click', function () { closeModal(); onYes(); renderAll(); });
  }

  /* ---------- render all ---------- */
  function renderAll() {
    if (!isLogged()) return;
    if (state.view === 'dashboard') renderDashboard();
    if (state.view === 'appointments') renderAppointments();
    if (state.view === 'register') renderRegister();
    if (state.view === 'services') renderServices();
    if (state.view === 'hours') renderHours();
    if (state.view === 'settings') renderSettings();
    var s = DB.settings();
    $$('[data-clinic]').forEach(function (el) {
      var k = el.getAttribute('data-clinic');
      if (s[k]) el.textContent = s[k];
    });
  }

  /* ---------- events ---------- */
  function bind() {
    $('#loginForm').addEventListener('submit', login);
    $('#logoutBtn').addEventListener('click', logout);
    $('#modalClose').addEventListener('click', closeModal);
    $('#modalBack').addEventListener('click', function (e) { if (e.target === this) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

    $$('#sideNav button').forEach(function (b) {
      b.addEventListener('click', function () { go(b.getAttribute('data-view')); });
    });
    $$('[data-goto]').forEach(function (b) {
      b.addEventListener('click', function () { go(b.getAttribute('data-goto')); });
    });

    $('#quickAddBtn').addEventListener('click', function () { appointmentModal(null); });
    $('#regMonth').addEventListener('change', function () { state.regMonth = this.value; renderRegister(); });
    $('#regService').addEventListener('change', function () { state.regService = this.value; renderRegister(); });
    $('#regAttend').addEventListener('change', function () { state.regAttend = this.value; renderRegister(); });
    $('#regPrintBtn').addEventListener('click', function () { window.print(); });
    $('#regExportBtn').addEventListener('click', downloadRegister);
    $('#regTable').addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]');
      if (!b) return;
      appointmentAction(b.getAttribute('data-act'), b.getAttribute('data-id'));
    });
    $('#addServiceBtn').addEventListener('click', function () { serviceModal(null); });

    $('#dateSeg').addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) return;
      state.range = b.getAttribute('data-range');
      $$('#dateSeg button').forEach(function (x) { x.classList.toggle('active', x === b); });
      renderAppointments();
    });
    $('#statusFilter').addEventListener('change', function () { state.status = this.value; renderAppointments(); });
    $('#searchInput').addEventListener('input', function () { state.search = this.value; renderAppointments(); });

    $('#appointmentsTable').addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]');
      if (!b) return;
      appointmentAction(b.getAttribute('data-act'), b.getAttribute('data-id'));
    });
    $('#todayList').addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]');
      if (!b) return;
      appointmentAction(b.getAttribute('data-act'), b.getAttribute('data-id'));
    });
    $('#pendingList').addEventListener('click', function (e) {
      var b = e.target.closest('[data-act]');
      if (!b) return;
      appointmentAction(b.getAttribute('data-act'), b.getAttribute('data-id'));
    });

    $('#servicesTable').addEventListener('click', function (e) {
      var b = e.target.closest('[data-srv]');
      if (!b) return;
      var id = b.getAttribute('data-id');
      var act = b.getAttribute('data-srv');
      var srv = DB.serviceById(id);
      if (!srv) return;
      if (act === 'edit') serviceModal(srv);
      else {
        confirmModal('حذف الخدمة', 'هتحذف "' + srv.name + '" من قائمة الخدمات. المواعيد القديمة هتفضل موجودة.', function () {
          DB.deleteService(id);
          toast('تم حذف الخدمة');
        });
      }
    });

    $('#hoursBox').addEventListener('change', function (e) {
      if (e.target.matches('[data-day]')) {
        var idx = e.target.getAttribute('data-day');
        var from = $('[data-from="' + idx + '"]'), to = $('[data-to="' + idx + '"]');
        if (from) from.disabled = !e.target.checked;
        if (to) to.disabled = !e.target.checked;
      }
      saveHoursFromUI();
    });
    $('#slotMinutes').addEventListener('change', saveHoursFromUI);
    $('#addClosedBtn').addEventListener('click', function () {
      var d = $('#closedDateInput').value;
      if (!d) { toast('اختار التاريخ'); return; }
      var db = DB.load();
      if (db.closedDates.indexOf(d) !== -1) { toast('اليوم مضاف بالفعل'); return; }
      db.closedDates.push(d);
      DB.setClosedDates(db.closedDates);
      $('#closedDateInput').value = '';
      toast('تم إضافة يوم الإغلاق');
      renderHours();
    });
    $('#closedChips').addEventListener('click', function (e) {
      var b = e.target.closest('[data-closed]');
      if (!b) return;
      var d = b.getAttribute('data-closed');
      var db = DB.load();
      DB.setClosedDates(db.closedDates.filter(function (x) { return x !== d; }));
      toast('تم حذف يوم الإغلاق');
      renderHours();
    });

    $('#settingsForm').addEventListener('submit', function (e) {
      e.preventDefault();
      DB.updateSettings({
        clinicName: $('#setClinicName').value.trim(),
        tagline: $('#setTagline').value.trim(),
        doctorName: $('#setDoctorName').value.trim(),
        doctorTitle: $('#setDoctorTitle').value.trim(),
        phone: $('#setPhone').value.trim(),
        whatsapp: $('#setWhatsapp').value.trim(),
        email: $('#setEmail').value.trim(),
        address: $('#setAddress').value.trim()
      });
      toast('تم حفظ بيانات العيادة');
      renderAll();
    });

    $('#credsForm').addEventListener('submit', function (e) {
      e.preventDefault();
      var user = $('#setAdminUser').value.trim();
      var pass = $('#setAdminPass').value;
      if (user.length < 3) { toast('اسم المستخدم قصير'); return; }
      if (pass && pass.length < 6) { toast('كلمة المرور لازم ٦ حروف على الأقل'); return; }
      var patch = { adminUser: user };
      if (pass) patch.adminPass = pass;
      DB.updateSettings(patch);
      $('#setAdminPass').value = '';
      toast('تم حفظ بيانات الدخول');
    });

    $('#resetBtn').addEventListener('click', function () {
      confirmModal('إرجاع البيانات التجريبية', 'هيتم مسح كل المواعيد والخدمات والإعدادات اللي عدلتها، وترجع البيانات الأصلية. متأكد؟', function () {
        DB.reset();
        toast('تم إرجاع البيانات التجريبية');
      });
    });

    window.addEventListener('clinic:change', function () { renderAll(); });
    window.addEventListener('storage', function (e) {
      if (e.key === DB.KEY) { location.reload(); }
    });
  }

  function init() {
    bind();
    if (isLogged()) showApp();
    else {
      $('#loginScreen').style.display = '';
      $('#app').classList.remove('show');
      var s = DB.settings();
      $$('[data-clinic]').forEach(function (el) {
        var k = el.getAttribute('data-clinic');
        if (s[k]) el.textContent = s[k];
      });
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
