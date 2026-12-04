<?php
require_once __DIR__ . '/includes/site.php';

$services = all_services(true);
$hours = hours_all();
$clinic = setting('clinic_name', 'عيادة سمايل كير');
$phone = setting('phone', '0100 000 0000');
$address = setting('address', '١٢ شارع ٩، المعادي، القاهرة');
$email = setting('email', 'info@smilecare.clinic');
$currency = setting('currency', 'ج.م');

/* اختيار الخدمة واليوم */
$serviceId = isset($_GET['service']) ? (int) $_GET['service'] : (int) ($services[0]['id'] ?? 0);
$date = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date']) ? $_GET['date'] : next_open_date();
$slots = slots_for($date, $serviceId);
$currentService = get_service($serviceId);

$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);

$todayIdx = (int) date('w');
site_header();
?>

<?php if ($flashError): ?>
  <div class="container" style="padding-top:1.2rem;">
    <div class="alert alert-err show"><?= e($flashError) ?></div>
  </div>
<?php endif; ?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="eyebrow"><span class="dot"></span> حجز أونلاين متاح ٢٤ ساعة</span>
      <h1>ابتسامتك تبدأ بـ<em>موعد واحد صح</em></h1>
      <p class="hero-lead">
        عيادة <?= e($clinic) ?> لطب وتجميل الأسنان. اختار الخدمة والوقت اللي يناسبك،
        واكتب اسمك ورقمك، وإحنا نأكدلك الموعد ونستقبلك في الميعاد بالظبط.
      </p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="#booking">احجز موعدك الآن</a>
        <a class="btn btn-ghost" href="#services">شوف الخدمات</a>
      </div>
      <div class="hero-facts">
        <div class="fact"><strong>١٢٠+</strong><span>مريض اتطمن عندنا</span></div>
        <div class="fact"><strong>٤.٩</strong><span>تقييم المرضى</span></div>
        <div class="fact"><strong>١٠+</strong><span>سنين خبرة</span></div>
      </div>
    </div>
    <div class="hero-art">
      <div class="art-card">
        <div class="art-scene">
          <svg viewBox="0 0 200 200" fill="none" aria-hidden="true">
            <circle cx="100" cy="100" r="86" fill="#ffffff" opacity=".55"/>
            <circle cx="100" cy="100" r="66" fill="#ffffff" opacity=".7"/>
            <path d="M100 48c-13 0-19 7-29 7S68 48 68 69c0 17 8 26 10 43 2 17 4 30 10 30s7-17 12-17 6 17 12 17 8-13 10-30c2-17 10-26 10-43 0-21-8-14-18-14s-16-7-14-7z" fill="#0e7c78"/>
            <path d="M84 78c4-6 10-9 16-9" stroke="#9fded8" stroke-width="4" stroke-linecap="round"/>
            <circle cx="146" cy="60" r="7" fill="#f0a83c" opacity=".85"/>
            <circle cx="56" cy="132" r="5" fill="#9fded8"/>
          </svg>
          <div class="float-card fc-1">
            <span class="ico">✓</span>
            <span>تأكيد فوري<small>بعد الحجز مباشرة</small></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="services">
  <div class="container">
    <div class="section-head">
      <span class="kicker">خدماتنا</span>
      <h2>كل اللي أسنانك محتاجاه في مكان واحد</h2>
      <p>من الفحص الدوري للتركيبات والزراعة، بخطة علاج واضحة وسعر معروف قبل ما تبدأ.</p>
    </div>
    <div class="services-grid">
      <?php foreach ($services as $i => $srv): ?>
        <article class="service-card">
          <div class="service-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 3c-2.2 0-3.2 1-4.8 1S4 3 4 6.6c0 3 1.4 4.5 1.7 7.4.3 3 .7 5.5 1.8 5.5s1.2-3.2 1.8-3.2 1 3.2 2 3.2 1.4-2.5 1.7-5.5c.3-2.9 1.7-4.4 1.7-7.4C15.6 3 14 3 12 3z"/>
            </svg>
          </div>
          <h3><?= e($srv['name']) ?></h3>
          <p><?= e($srv['description']) ?></p>
          <div class="service-meta">
            <span class="price"><?= money($srv['price']) ?> <small><?= e($currency) ?></small></span>
            <span class="duration"><?= ar_digits($srv['duration']) ?> دقيقة</span>
          </div>
          <a class="btn btn-ghost btn-sm" style="margin-top:.9rem;" href="index.php?service=<?= (int) $srv['id'] ?>#booking">احجز الخدمة دي</a>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section alt" id="about">
  <div class="container about-grid">
    <div class="doctor-card">
      <div class="doctor-photo">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round">
          <circle cx="12" cy="8" r="4"/>
          <path d="M4.5 20c1.3-3.4 4.2-5 7.5-5s6.2 1.6 7.5 5"/>
        </svg>
      </div>
      <h3><?= e(setting('doctor_name', 'د. أحمد سامي')) ?></h3>
      <p class="doctor-role"><?= e(setting('doctor_title', 'أخصائي طب وتجميل الأسنان')) ?></p>
      <div class="doctor-tags">
        <span class="tag">علاج جذور</span>
        <span class="tag">تجميل أسنان</span>
        <span class="tag">زراعة</span>
        <span class="tag">تقويم</span>
      </div>
    </div>
    <div>
      <span class="kicker" style="color:var(--teal);font-weight:800;font-size:.85rem;">عن العيادة</span>
      <h2>راحة المريض أولوية، والنتيجة بتبان</h2>
      <p>
        في <?= e($clinic) ?> بنشتغل على إن المريض يفهم حالته ويعرف خطته وسعرها قبل ما يبدأ.
        كل الأدوات معقمة، وكل جلسة بتبدأ بشرح واضح للي هيحصل.
      </p>
      <ul class="feature-list">
        <li><span class="check">✓</span> تعقيم كامل للأدوات قبل كل مريض، وبأدوات تستخدم مرة واحدة.</li>
        <li><span class="check">✓</span> خطة علاج مكتوبة وسعر معروف قبل بداية أي جلسة.</li>
        <li><span class="check">✓</span> حجز أونلاين بدون انتظار على التليفون، وتأكيد على الواتساب.</li>
        <li><span class="check">✓</span> متابعة بعد الجلسة وتعليمات واضحة للعناية.</li>
      </ul>
    </div>
  </div>
</section>

<section class="section" id="hours">
  <div class="container">
    <div class="section-head">
      <span class="kicker">مواعيد العمل</span>
      <h2>بنستقبلك طول الأسبوع</h2>
      <p>اختار اليوم اللي يناسبك، والحجز الأونلاين بيقفل تلقائيًا المواعيد المحجوزة.</p>
    </div>
    <div class="hours-wrap">
      <table class="hours-table">
        <thead><tr><th>اليوم</th><th>من</th><th>إلى</th></tr></thead>
        <tbody>
        <?php for ($d = 0; $d < 7; $d++): ?>
          <tr<?= $d === $todayIdx ? ' class="today"' : '' ?>>
            <td><?= e(day_name($d)) ?><?= $d === $todayIdx ? ' (النهاردة)' : '' ?></td>
            <?php if (!empty($hours[$d]) && (int) $hours[$d]['is_open']): ?>
              <td><?= fmt_time($hours[$d]['open_time']) ?></td>
              <td><?= fmt_time($hours[$d]['close_time']) ?></td>
            <?php else: ?>
              <td class="closed" colspan="2">مغلق</td>
            <?php endif; ?>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table>
      <div class="note-card">
        <h3>قبل ما تيجي</h3>
        <ul>
          <li>احجز أونلاين أو كلمنا على <a href="tel:<?= e(str_replace(' ', '', $phone)) ?>" style="color:var(--teal-dark);font-weight:700;"><?= e($phone) ?></a>.</li>
          <li>وصل قبل الموعد بـ ١٠ دقايق، ومعاك أي أشعة أو تحاليل قديمة.</li>
          <li>لو محتاج تلغي أو تأجل، بلغنا قبل الموعد بـ ٢٤ ساعة على الأقل.</li>
          <li>الحالات الطارئة بنستقبلها في نفس اليوم حسب توفر الطبيب.</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="section booking" id="booking">
  <div class="container">
    <div class="booking-shell">
      <aside class="booking-aside">
        <h2>احجز في أقل من دقيقة</h2>
        <p>مش محتاج حساب ولا تسجيل. اسمك ورقمك وكفاية.</p>
        <ol class="booking-steps">
          <li><span class="num">١</span><span>اختار الخدمة اللي محتاجها.</span></li>
          <li><span class="num">٢</span><span>اختار اليوم والوقت المتاح.</span></li>
          <li><span class="num">٣</span><span>اكتب اسمك ورقم تليفونك.</span></li>
          <li><span class="num">٤</span><span>استلم كود الحجز والتأكيد.</span></li>
        </ol>
        <div class="aside-foot">
          محتاج مساعدة؟ كلمنا على<br>
          <a href="tel:<?= e(str_replace(' ', '', $phone)) ?>"><?= e($phone) ?></a>
        </div>
      </aside>

      <div class="booking-body">
        <form method="get" action="index.php" id="pickerForm">
          <div class="form-row">
            <div class="field">
              <label for="service">الخدمة</label>
              <select class="select" id="service" name="service" onchange="document.getElementById('pickerForm').submit()">
                <?php foreach ($services as $srv): ?>
                  <option value="<?= (int) $srv['id'] ?>"<?= (int) $srv['id'] === $serviceId ? ' selected' : '' ?>>
                    <?= e($srv['name']) ?> — <?= ar_digits($srv['duration']) ?> دقيقة
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="date">اليوم</label>
              <input class="input" type="date" id="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" onchange="document.getElementById('pickerForm').submit()">
            </div>
          </div>
        </form>

        <form method="post" action="book.php" id="bookForm">
          <?= csrf_field() ?>
          <input type="hidden" name="service_id" value="<?= (int) $serviceId ?>">
          <input type="hidden" name="date" value="<?= e($date) ?>">

          <div class="field">
            <label>الوقت المتاح <span class="hint"><?= $slots ? '(' . ar_digits(count($slots)) . ' موعد)' : '' ?></span></label>
            <?php if ($slots): ?>
              <div class="slots">
                <?php foreach ($slots as $i => $t): ?>
                  <label class="slot" style="cursor:pointer;">
                    <input type="radio" name="time" value="<?= e($t) ?>" <?= $i === 0 ? 'checked' : '' ?> style="position:absolute;opacity:0;">
                    <?= fmt_time($t) ?>
                  </label>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="slots-empty">مفيش مواعيد متاحة في اليوم ده. جرّب يوم تاني.</div>
            <?php endif; ?>
          </div>

          <div class="form-row">
            <div class="field">
              <label for="name">الاسم بالكامل</label>
              <input class="input" type="text" id="name" name="name" placeholder="مثال: أحمد محمد علي" required>
            </div>
            <div class="field">
              <label for="phone">رقم الموبايل</label>
              <input class="input" type="tel" id="phone" name="phone" placeholder="01xxxxxxxxx" inputmode="tel" required>
            </div>
          </div>

          <div class="field">
            <label for="notes">ملاحظات <span class="hint">(اختياري)</span></label>
            <textarea class="textarea" id="notes" name="notes" placeholder="لو فيه وجع أو حساسية أو أي حاجة تحب الدكتور يعرفها"></textarea>
          </div>

          <div class="form-foot">
            <button class="btn btn-primary" type="submit" <?= $slots ? '' : 'disabled' ?>>تأكيد الحجز</button>
            <p class="form-note">بالضغط على تأكيد الحجز أنت موافق على إني أتواصل معاك على الرقم ده لتأكيد الموعد.</p>
          </div>
        </form>
      </div>
    </div>

    <div class="lookup">
      <div class="lookup-head">
        <h3>عندك موعد وعايز تتأكد منه؟</h3>
        <span class="hint" style="color:var(--muted);font-size:.82rem;">اكتب رقمك اللي حجزت بيه</span>
      </div>
      <form class="lookup-form" method="get" action="index.php">
        <input class="input" type="tel" name="lookup" placeholder="01xxxxxxxxx" value="<?= e($_GET['lookup'] ?? '') ?>" inputmode="tel">
        <button class="btn btn-primary btn-sm" type="submit">اعرض مواعيدي</button>
      </form>
      <?php
      if (!empty($_GET['lookup'])) {
          $lookupPhone = normalize_phone($_GET['lookup']);
          if (!phone_valid($lookupPhone)) {
              echo '<div class="lookup-results"><div class="lookup-item">اكتب رقم موبايل صحيح.</div></div>';
          } else {
              $rows = appointments_query(['a.phone = ?'], [$lookupPhone], 'a.appt_date DESC, a.appt_time DESC', 50);
              echo '<div class="lookup-results">';
              if (!$rows) {
                  echo '<div class="lookup-item">مفيش مواعيد محجوزة بالرقم ده.</div>';
              }
              foreach ($rows as $a) {
                  echo '<div class="lookup-item"><div><strong>' . e($a['service_name'] ?: 'موعد') . '</strong>'
                      . '<div class="meta">' . e(fmt_date($a['appt_date'])) . ' — ' . fmt_time($a['appt_time'])
                      . ' · كود ' . e($a['code']) . '</div></div>'
                      . '<span class="badge ' . e($a['status']) . '">' . e(status_label($a['status'])) . '</span></div>';
              }
              echo '</div>';
          }
      }
      ?>
    </div>
  </div>
</section>

<section class="section alt" id="contact">
  <div class="container">
    <div class="section-head">
      <span class="kicker">تواصل معنا</span>
      <h2>إحنا قريبين منك</h2>
    </div>
    <div class="contact-grid">
      <div class="contact-card">
        <div class="ico"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg></div>
        <h3>العنوان</h3>
        <p><?= e($address) ?></p>
      </div>
      <div class="contact-card">
        <div class="ico"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.5h3l1.5 4-2 1.5a11 11 0 0 0 5 5l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7 2 2 0 0 1 6.5 3.5z"/></svg></div>
        <h3>التليفون</h3>
        <p><a href="tel:<?= e(str_replace(' ', '', $phone)) ?>"><?= e($phone) ?></a></p>
      </div>
      <div class="contact-card">
        <div class="ico"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M4 7l8 6 8-6"/></svg></div>
        <h3>الإيميل</h3>
        <p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
      </div>
      <div class="contact-card">
        <div class="ico"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></div>
        <h3>مواعيد العمل</h3>
        <p>
          <?php
          $h = $hours[$todayIdx] ?? null;
          echo ($h && (int) $h['is_open'])
              ? 'النهاردة من ' . fmt_time($h['open_time']) . ' لـ ' . fmt_time($h['close_time'])
              : 'النهاردة مغلق';
          ?>
        </p>
      </div>
    </div>
  </div>
</section>

<?php site_footer(); ?>
