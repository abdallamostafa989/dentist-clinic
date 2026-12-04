/* ============================================================
   SmileCare — طبقة البيانات المشتركة بين موقع المرضى ولوحة الإدارة
   النسخة التجريبية تحفظ البيانات في متصفح الجهاز نفسه (localStorage).
   ============================================================ */
(function (global) {
  'use strict';

  var KEY = 'smilecare_db_v1';
  var DAY_NAMES = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
  var MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

  var STATUS = {
    pending:   { label: 'قيد التأكيد', cls: 'pending' },
    confirmed: { label: 'مؤكد',       cls: 'confirmed' },
    done:      { label: 'تم',         cls: 'done' },
    cancelled: { label: 'ملغي',       cls: 'cancelled' },
    noshow:    { label: 'لم يحضر',    cls: 'noshow' }
  };

  function pad(n) { return n < 10 ? '0' + n : '' + n; }
  function ar(v) {
    var map = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    return String(v).replace(/\d/g, function (d) { return map[+d]; });
  }
  function toISO(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function parseISO(iso) {
    var p = String(iso).split('-').map(Number);
    return new Date(p[0], p[1] - 1, p[2]);
  }
  function todayISO() { return toISO(new Date()); }
  function addDays(iso, n) {
    var d = parseISO(iso);
    d.setDate(d.getDate() + n);
    return toISO(d);
  }
  function dayIndex(iso) { return parseISO(iso).getDay(); }
  function fmtDate(iso) {
    var d = parseISO(iso);
    return DAY_NAMES[d.getDay()] + ' ' + ar(d.getDate()) + ' ' + MONTHS[d.getMonth()] + ' ' + ar(d.getFullYear());
  }
  function fmtDateShort(iso) {
    var d = parseISO(iso);
    return ar(d.getDate()) + ' ' + MONTHS[d.getMonth()];
  }
  function timeToMin(t) {
    var p = String(t).split(':').map(Number);
    return p[0] * 60 + (p[1] || 0);
  }
  function minToTime(m) { return pad(Math.floor(m / 60)) + ':' + pad(m % 60); }
  function fmtTime(t) {
    var m = timeToMin(t), h = Math.floor(m / 60), mm = m % 60;
    var suffix = h < 12 ? 'ص' : 'م';
    var hh = h % 12; if (hh === 0) hh = 12;
    return ar(hh) + ':' + ar(pad(mm)) + ' ' + suffix;
  }
  function uid(prefix) {
    return (prefix || 'id') + '_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6);
  }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }

  function seed() {
    var today = todayISO();
    return {
      version: 1,
      settings: {
        clinicName: 'عيادة سمايل كير',
        doctorName: 'د. أحمد سامي',
        doctorTitle: 'أخصائي طب وتجميل الأسنان',
        tagline: 'أسنان صحية وابتسامة تفرق',
        phone: '0100 000 0000',
        whatsapp: '201000000000',
        address: '١٢ شارع ٩، المعادي، القاهرة',
        email: 'info@smilecare.clinic',
        currency: 'ج.م',
        adminUser: 'admin',
        adminPass: 'admin123'
      },
      slotMinutes: 30,
      hours: {
        '0': { open: true,  from: '10:00', to: '18:00' },
        '1': { open: true,  from: '10:00', to: '18:00' },
        '2': { open: true,  from: '10:00', to: '18:00' },
        '3': { open: true,  from: '10:00', to: '18:00' },
        '4': { open: true,  from: '10:00', to: '18:00' },
        '5': { open: false, from: '12:00', to: '20:00' },
        '6': { open: true,  from: '12:00', to: '20:00' }
      },
      closedDates: [],
      services: [
        { id: 'srv_check',    name: 'فحص وتشخيص',        price: 150,  duration: 30, desc: 'فحص شامل للفم والأسنان مع خطة علاج واضحة.' },
        { id: 'srv_clean',    name: 'تنظيف وتلميع',      price: 600,  duration: 45, desc: 'إزالة الجير والتصبغات وتلميع الأسنان.' },
        { id: 'srv_filling',  name: 'حشو تجميلي',        price: 800,  duration: 45, desc: 'حشو بلون الأسنان لعلاج التسوس في جلسة واحدة.' },
        { id: 'srv_root',     name: 'علاج عصب',          price: 2500, duration: 60, desc: 'علاج جذور الأسنان بدقة وبدون ألم.' },
        { id: 'srv_extract',  name: 'خلع أسنان',         price: 700,  duration: 30, desc: 'خلع بسيط أو جراحي مع تعليمات ما بعد الجلسة.' },
        { id: 'srv_whiten',   name: 'تبييض أسنان',       price: 3000, duration: 60, desc: 'تبييض احترافي في العيادة بجلسة واحدة.' },
        { id: 'srv_crown',    name: 'تركيبات وتيجان',    price: 3500, duration: 60, desc: 'تركيبات ثابتة بقياسات دقيقة ومظهر طبيعي.' },
        { id: 'srv_implant',  name: 'استشارة زراعة',     price: 400,  duration: 30, desc: 'تقييم الحالة وخطة زراعة مناسبة.' }
      ],
      appointments: [
        { id: uid('ap'), code: 'SC-1042', name: 'محمود عبد الرحمن', phone: '01012345678', serviceId: 'srv_clean',   date: today,        time: '11:00', duration: 45, notes: '', status: 'confirmed', createdAt: new Date().toISOString() },
        { id: uid('ap'), code: 'SC-1043', name: 'سارة إبراهيم',      phone: '01123456789', serviceId: 'srv_check',   date: today,        time: '12:30', duration: 30, notes: 'حساسية في الضرس الشمال', status: 'pending', createdAt: new Date().toISOString() },
        { id: uid('ap'), code: 'SC-1044', name: 'كريم مصطفى',        phone: '01234567891', serviceId: 'srv_root',    date: addDays(today, 1), time: '10:30', duration: 60, notes: '', status: 'confirmed', createdAt: new Date().toISOString() },
        { id: uid('ap'), code: 'SC-1045', name: 'نور الهدى حسن',     phone: '01555667788', serviceId: 'srv_whiten',  date: addDays(today, 1), time: '14:00', duration: 60, notes: '', status: 'pending', createdAt: new Date().toISOString() },
        { id: uid('ap'), code: 'SC-1046', name: 'أحمد فتحي',         phone: '01098765432', serviceId: 'srv_filling', date: addDays(today, 2), time: '16:00', duration: 45, notes: '', status: 'confirmed', createdAt: new Date().toISOString() }
      ]
    };
  }

  var cache = null;

  function load() {
    if (cache) return cache;
    var raw = null;
    try { raw = global.localStorage.getItem(KEY); } catch (e) { raw = null; }
    if (!raw) {
      cache = seed();
      persist(cache);
      return cache;
    }
    try {
      var db = JSON.parse(raw);
      if (!db || !db.settings) throw new Error('bad data');
      db.services = db.services || [];
      db.appointments = db.appointments || [];
      db.closedDates = db.closedDates || [];
      cache = db;
      return cache;
    } catch (e) {
      cache = seed();
      persist(cache);
      return cache;
    }
  }

  function persist(db) {
    try { global.localStorage.setItem(KEY, JSON.stringify(db)); } catch (e) {}
  }

  function save(db) {
    cache = db;
    persist(db);
    global.dispatchEvent(new CustomEvent('clinic:change', { detail: db }));
  }

  function reset() {
    cache = seed();
    persist(cache);
    global.dispatchEvent(new CustomEvent('clinic:change', { detail: cache }));
    return cache;
  }

  function settings() { return load().settings; }
  function services(activeOnly) {
    var list = load().services.slice();
    if (activeOnly) list = list.filter(function (s) { return s.active !== false; });
    return list;
  }
  function serviceById(id) {
    var list = load().services;
    for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i];
    return null;
  }
  function appointments() {
    return load().appointments.slice().sort(function (a, b) {
      if (a.date !== b.date) return a.date < b.date ? -1 : 1;
      return timeToMin(a.time) - timeToMin(b.time);
    });
  }
  function appointmentByCode(code) {
    var list = load().appointments;
    code = String(code || '').trim().toUpperCase();
    for (var i = 0; i < list.length; i++) if (String(list[i].code).toUpperCase() === code) return list[i];
    return null;
  }
  function appointmentsByPhone(phone) {
    var p = normalizePhone(phone);
    return appointments().filter(function (a) { return a.phone === p; });
  }
  function normalizePhone(phone) {
    var p = String(phone || '').replace(/[^\d+]/g, '');
    p = p.replace(/^\+?20/, '0');
    return p;
  }
  function isValidPhone(phone) {
    return /^01[0125]\d{8}$/.test(normalizePhone(phone));
  }

  function isClosedDate(iso) {
    return load().closedDates.indexOf(iso) !== -1;
  }

  function hoursFor(iso) {
    var h = load().hours[String(dayIndex(iso))];
    return h || { open: false, from: '10:00', to: '18:00' };
  }

  function occupiedSlots(dateISO, ignoreId) {
    var list = load().appointments;
    var out = [];
    for (var i = 0; i < list.length; i++) {
      var a = list[i];
      if (a.date !== dateISO) continue;
      if (a.id === ignoreId) continue;
      if (a.status === 'cancelled') continue;
      var start = timeToMin(a.time);
      out.push([start, start + (a.duration || 30)]);
    }
    return out;
  }

  function overlaps(startMin, endMin, busy) {
    for (var i = 0; i < busy.length; i++) {
      if (startMin < busy[i][1] && busy[i][0] < endMin) return true;
    }
    return false;
  }

  function slotsFor(dateISO, serviceId, ignoreId) {
    var db = load();
    var hours = hoursFor(dateISO);
    if (!hours.open || isClosedDate(dateISO)) return [];
    var service = serviceById(serviceId);
    var duration = service ? service.duration : db.slotMinutes;
    var step = db.slotMinutes || 30;
    var openMin = timeToMin(hours.from), closeMin = timeToMin(hours.to);
    var busy = occupiedSlots(dateISO, ignoreId);
    var now = new Date();
    var isToday = dateISO === toISO(now);
    var nowMin = now.getHours() * 60 + now.getMinutes();
    var out = [];
    for (var t = openMin; t + duration <= closeMin; t += step) {
      if (isToday && t <= nowMin + 15) continue;
      if (overlaps(t, t + duration, busy)) continue;
      out.push({ time: minToTime(t), label: fmtTime(minToTime(t)) });
    }
    return out;
  }

  function nextAvailable(daysAhead) {
    var today = todayISO();
    var servicesList = services(true);
    var probe = servicesList.length ? servicesList[0].id : null;
    for (var i = 0; i < (daysAhead || 14); i++) {
      var iso = addDays(today, i);
      var slots = slotsFor(iso, probe);
      if (slots.length) return { date: iso, time: slots[0].time };
    }
    return null;
  }

  function nextCode() {
    var list = load().appointments;
    var max = 1040;
    for (var i = 0; i < list.length; i++) {
      var m = /(\d+)/.exec(list[i].code || '');
      if (m) max = Math.max(max, parseInt(m[1], 10));
    }
    return 'SC-' + (max + 1);
  }

  function addAppointment(data) {
    var db = load();
    var service = serviceById(data.serviceId);
    if (!service) return { ok: false, error: 'الخدمة غير متاحة' };
    if (!data.date || !data.time) return { ok: false, error: 'اختر التاريخ والوقت' };
    if (isClosedDate(data.date)) return { ok: false, error: 'العيادة مغلقة في هذا اليوم' };
    var hours = hoursFor(data.date);
    if (!hours.open) return { ok: false, error: 'العيادة مغلقة في هذا اليوم' };
    var start = timeToMin(data.time);
    if (start < timeToMin(hours.from) || start + service.duration > timeToMin(hours.to)) {
      return { ok: false, error: 'هذا الوقت خارج ساعات العمل' };
    }
    if (overlaps(start, start + service.duration, occupiedSlots(data.date))) {
      return { ok: false, error: 'هذا الموعد محجوز بالفعل، اختر وقتًا آخر' };
    }
    var appt = {
      id: uid('ap'),
      code: nextCode(),
      name: String(data.name || '').trim(),
      phone: normalizePhone(data.phone),
      serviceId: service.id,
      date: data.date,
      time: data.time,
      duration: service.duration,
      notes: String(data.notes || '').trim(),
      status: 'pending',
      createdAt: new Date().toISOString()
    };
    db.appointments.push(appt);
    save(db);
    return { ok: true, appointment: appt };
  }

  function updateAppointment(id, patch) {
    var db = load();
    for (var i = 0; i < db.appointments.length; i++) {
      if (db.appointments[i].id === id) {
        for (var k in patch) if (Object.prototype.hasOwnProperty.call(patch, k)) db.appointments[i][k] = patch[k];
        save(db);
        return db.appointments[i];
      }
    }
    return null;
  }

  function deleteAppointment(id) {
    var db = load();
    db.appointments = db.appointments.filter(function (a) { return a.id !== id; });
    save(db);
  }

  function stats() {
    var list = appointments();
    var today = todayISO();
    var t = list.filter(function (a) { return a.date === today && a.status !== 'cancelled'; });
    var pending = list.filter(function (a) { return a.status === 'pending' && a.date >= today; });
    var upcoming = list.filter(function (a) { return a.date > today && a.status !== 'cancelled'; });
    var phones = {};
    list.forEach(function (a) { phones[a.phone] = true; });
    var done = list.filter(function (a) { return a.status === 'done'; });
    return {
      todayCount: t.length,
      today: t,
      pendingCount: pending.length,
      pending: pending,
      upcomingCount: upcoming.length,
      patients: Object.keys(phones).length,
      doneCount: done.length,
      total: list.length
    };
  }

  function weekSeries() {
    var out = [];
    var list = appointments();
    for (var i = 6; i >= 0; i--) {
      var iso = addDays(todayISO(), -i);
      var count = list.filter(function (a) { return a.date === iso && a.status !== 'cancelled'; }).length;
      out.push({ date: iso, count: count });
    }
    return out;
  }

  function saveService(data) {
    var db = load();
    if (data.id) {
      for (var i = 0; i < db.services.length; i++) {
        if (db.services[i].id === data.id) {
          db.services[i].name = data.name;
          db.services[i].price = Number(data.price) || 0;
          db.services[i].duration = Number(data.duration) || 30;
          db.services[i].desc = data.desc || '';
          db.services[i].active = data.active !== false;
          save(db);
          return db.services[i];
        }
      }
    }
    var srv = {
      id: uid('srv'),
      name: data.name,
      price: Number(data.price) || 0,
      duration: Number(data.duration) || 30,
      desc: data.desc || '',
      active: data.active !== false
    };
    db.services.push(srv);
    save(db);
    return srv;
  }

  function deleteService(id) {
    var db = load();
    db.services = db.services.filter(function (s) { return s.id !== id; });
    save(db);
  }

  function updateSettings(patch) {
    var db = load();
    for (var k in patch) if (Object.prototype.hasOwnProperty.call(patch, k)) db.settings[k] = patch[k];
    save(db);
    return db.settings;
  }

  function updateHours(hours, slotMinutes) {
    var db = load();
    db.hours = hours;
    if (slotMinutes) db.slotMinutes = slotMinutes;
    save(db);
  }

  function setClosedDates(list) {
    var db = load();
    db.closedDates = list;
    save(db);
  }

  global.ClinicDB = {
    KEY: KEY,
    STATUS: STATUS,
    DAY_NAMES: DAY_NAMES,
    load: load,
    save: save,
    reset: reset,
    settings: settings,
    services: services,
    serviceById: serviceById,
    appointments: appointments,
    appointmentByCode: appointmentByCode,
    appointmentsByPhone: appointmentsByPhone,
    addAppointment: addAppointment,
    updateAppointment: updateAppointment,
    deleteAppointment: deleteAppointment,
    saveService: saveService,
    deleteService: deleteService,
    updateSettings: updateSettings,
    updateHours: updateHours,
    setClosedDates: setClosedDates,
    slotsFor: slotsFor,
    nextAvailable: nextAvailable,
    hoursFor: hoursFor,
    isClosedDate: isClosedDate,
    stats: stats,
    weekSeries: weekSeries,
    normalizePhone: normalizePhone,
    isValidPhone: isValidPhone,
    todayISO: todayISO,
    addDays: addDays,
    fmtDate: fmtDate,
    fmtDateShort: fmtDateShort,
    fmtTime: fmtTime,
    timeToMin: timeToMin,
    minToTime: minToTime,
    dayIndex: dayIndex,
    uid: uid,
    clone: clone,
    ar: ar
  };
})(window);
