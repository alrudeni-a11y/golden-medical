(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const ico = (n, sz = 18) => `<svg width="${sz}" height="${sz}"><use href="#i-${n}"/></svg>`;
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ===== Nav ===== */
  const nav = $('#nav');
  if (nav) addEventListener('scroll', () => nav.classList.toggle('scrolled', scrollY > 10), { passive: true });
  $('#burger')?.addEventListener('click', function () { const o = $('#menu').classList.toggle('open'); this.setAttribute('aria-expanded', o); });

  /* ===== Open status (Oman time) ===== */
  const H = window.GMC_HOURS;
  if (H && $('#openStatus')) {
    const d = new Date(), n = new Date(d.getTime() + d.getTimezoneOffset() * 60000 + 4 * 3600000);
    const toM = s => { const [h, m] = s.split(':').map(Number); return h * 60 + m; };
    const [o, c] = n.getDay() === 5 ? H.fri : H.week, now = n.getHours() * 60 + n.getMinutes();
    const open = now >= toM(o) && now < toM(c);
    $('#openStatus').textContent = open ? 'مفتوح الآن – نستقبلكم' : 'مغلق الآن – احجز لموعد لاحق';
    if (!open) $('.dot-live').style.background = '#f59e0b';
  }

  /* ===== Reveal + meters ===== */
  const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .12 });
  $$('.reveal').forEach(el => io.observe(el));
  const meters = $('#meters');
  if (meters) {
    const mo = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { $$('.bar i', meters).forEach(b => b.style.width = b.dataset.w + '%'); mo.disconnect(); } }), { threshold: .3 });
    mo.observe(meters);
  }

  /* ===== Tabs ===== */
  const tb = $('#tabBody');
  if (tb) {
    const texts = JSON.parse(tb.dataset.tabs || '[]');
    $$('.tab').forEach(t => t.addEventListener('click', () => { $$('.tab').forEach(x => x.classList.toggle('on', x === t)); tb.textContent = texts[+t.dataset.tab] || ''; }));
  }

  /* ===== Doctor filters ===== */
  $$('.filters[data-filter]').forEach(f => f.addEventListener('click', e => {
    const c = e.target.closest('.chip'); if (!c) return;
    $$('.chip', f).forEach(x => x.classList.toggle('on', x === c));
    $$('#' + f.dataset.filter + ' .doc').forEach(d => d.classList.toggle('hide', c.dataset.f !== 'all' && d.dataset.s !== c.dataset.f));
  }));

  /* ===== Digits only for phone inputs ===== */
  $$('input[type=tel]').forEach(i => i.addEventListener('input', () => {
    i.value = i.value.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/\D/g, '');
  }));

  /* ===== Booking wizard ===== */
  const form = $('#bookForm'), B = window.GMC_BOOK;
  if (!form || !B) return;
  let step = 1;
  const nameOf = (arr, id) => (arr.find(x => x.id === +id) || {}).name || '';
  const val = n => (form.querySelector(`[name="${n}"]:checked`) || form.elements[n] || {}).value || '';
  const err = (k, m) => { const el = $('#e-' + k); if (el) el.textContent = m || ''; const f = form.elements[k]; if (f && f.classList) f.classList.toggle('err', !!m); };
  const stepOf = { specialty: 1, branch: 1, doctor: 2, date: 2, time: 2, name: 3, phone: 3, age: 3, agree: 3 };

  function fillDoctors(keep) {
    const s = +val('specialty_id'), b = +val('branch_id'), sel = $('#doctor'), cur = keep ?? sel.value;
    const list = B.doctors.filter(d => d.s === s && (d.b === null || d.b === b));
    sel.innerHTML = `<option value="">${list.length ? 'أي طبيب متاح (أقرب موعد)' : 'سيحدده القسم المختص'}</option>` +
      list.map(d => `<option value="${d.id}">${esc(d.name)} – ${esc(d.title)}</option>`).join('');
    sel.disabled = !list.length;
    if (list.some(d => d.id === +cur)) sel.value = cur;
    $('#s2sub').textContent = `${nameOf(B.specs, s)} · ${nameOf(B.branches, b)}`;
    syncDays();
  }

  function syncDays() {
    const d = B.doctors.find(x => x.id === +$('#doctor').value);
    $$('#days input').forEach(i => {
      const off = d && !d.days.includes(i.dataset.dow);
      i.disabled = off;
      if (off && i.checked) { i.checked = false; $('#slots').innerHTML = '<div class="empty">اختر اليوم أولاً لعرض الأوقات المتاحة</div>'; }
    });
  }

  let slotReq = 0;
  async function loadSlots() {
    const date = val('date'); if (!date) return;
    const box = $('#slots'), id = ++slotReq;
    box.classList.add('loading');
    try {
      const q = new URLSearchParams({ branch: val('branch_id'), specialty: val('specialty_id'), doctor: $('#doctor').value, date });
      const r = await fetch('/api/slots?' + q, { headers: { Accept: 'application/json' } }).then(r => r.json());
      if (id !== slotReq) return;
      const groups = { am: 'الفترة الصباحية', noon: 'فترة الظهيرة', pm: 'الفترة المسائية' };
      const avail = r.slots.filter(s => s.available).length;
      if (!avail) { box.innerHTML = '<div class="empty">لا توجد أوقات متاحة في هذا اليوم، يرجى اختيار يوم آخر.</div>'; return; }
      box.innerHTML = Object.entries(groups).map(([k, label]) => {
        const arr = r.slots.filter(s => s.period === k); if (!arr.length) return '';
        return `<div class="slot-group"><h5>${label}</h5><div class="slots">` + arr.map(s =>
          `<div class="opt slot"><input type="radio" name="time" id="t${s.time.replace(':', '')}" value="${s.time}" data-label="${s.label}" ${s.available ? '' : 'disabled'}><label for="t${s.time.replace(':', '')}">${s.label}</label></div>`).join('') + '</div></div>';
      }).join('');
    } catch (e) {
      box.innerHTML = '<div class="empty">تعذّر تحميل الأوقات. تحقّق من الاتصال وحاول مجدداً.</div>';
    } finally { box.classList.remove('loading'); }
  }

  function validate(s) {
    let ok = true;
    const req = (k, cond, m) => { if (!cond) { err(k, m); ok = false; } else err(k, ''); };
    if (s === 1) { req('specialty', val('specialty_id'), 'يرجى اختيار التخصص'); req('branch', val('branch_id'), 'يرجى اختيار الفرع'); }
    if (s === 2) { req('date', val('date'), 'يرجى اختيار اليوم'); req('time', val('time'), 'يرجى اختيار الوقت'); }
    if (s === 3) {
      req('name', form.elements.name.value.trim().split(/\s+/).length >= 2, 'يرجى إدخال الاسم الثنائي على الأقل');
      req('phone', /^[279]\d{7}$/.test(form.elements.phone.value.trim()), 'رقم عُماني من 8 أرقام يبدأ بـ 9 أو 7 أو 2');
      const a = form.elements.age.value; req('age', a === '' || (+a >= 0 && +a <= 120), 'العمر غير صحيح');
      req('agree', form.elements.agree.checked, 'يرجى الموافقة على التواصل لتأكيد الموعد');
    }
    if (!ok) form.querySelector('.step.on .err-msg:not(:empty)')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return ok;
  }

  function summary() {
    const doc = $('#doctor'), t = form.querySelector('[name=time]:checked'), d = form.querySelector('[name=date]:checked');
    const dLabel = d ? d.nextElementSibling.innerText.replace(/\s+/g, ' ') : '';
    const rows = [['التخصص', nameOf(B.specs, val('specialty_id'))], ['الفرع', nameOf(B.branches, val('branch_id'))],
      ['الطبيب', doc.value ? doc.options[doc.selectedIndex].text.split(' – ')[0] : 'أي طبيب متاح'], ['اليوم', dLabel], ['الوقت', t ? t.dataset.label : ''],
      ['نوع الزيارة', val('visit_type') === 'followup' ? 'متابعة' : 'زيارة جديدة'], ['الاسم', form.elements.name.value.trim()],
      ['الهاتف', '<span dir="ltr">+968 ' + esc(form.elements.phone.value.trim()) + '</span>'], ['العمر / الجنس', (form.elements.age.value ? esc(form.elements.age.value) + ' سنة · ' : '') + (val('gender') === 'F' ? 'أنثى' : 'ذكر')]];
    if (form.elements.notes.value.trim()) rows.push(['سبب الزيارة', form.elements.notes.value.trim()]);
    $('#summary').innerHTML = rows.map(([k, v]) => `<div><span>${k}</span><b>${k === 'الهاتف' || k === 'العمر / الجنس' ? v : esc(v)}</b></div>`).join('');
  }

  function show(s) {
    step = s;
    $$('.step', form).forEach(x => x.classList.toggle('on', +x.dataset.step === s));
    $('#prog').style.width = s * 25 + '%';
    $$('#stepsList li').forEach((li, i) => { li.classList.toggle('on', i + 1 === s); li.classList.toggle('done', i + 1 < s); });
    $('#prevBtn').style.visibility = s > 1 ? 'visible' : 'hidden';
    const nb = $('#nextBtn');
    nb.innerHTML = s === 4 ? `${ico('check')} تأكيد الحجز` : `التالي ${ico('arrow')}`;
    nb.classList.toggle('btn-gold', s === 4); nb.classList.toggle('btn-dark', s !== 4);
    if (s === 4) summary();
  }

  async function submit() {
    const nb = $('#nextBtn'); nb.disabled = true; nb.classList.add('loading');
    $('#formErr').hidden = true;
    try {
      const res = await fetch('/book', { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
      const r = await res.json();
      if (r.ok) { location.href = r.redirect; return; }
      const errs = r.errors || {};
      Object.entries(errs).forEach(([k, m]) => err(k, m));
      const first = Object.keys(errs).map(k => stepOf[k]).filter(Boolean).sort()[0];
      if (errs.time) loadSlots();
      if (first) show(first);
      if (errs.form || !first) { $('#formErr').textContent = errs.form || 'تعذّر إرسال الطلب، حاول مجدداً.'; $('#formErr').hidden = false; }
    } catch (e) {
      $('#formErr').textContent = 'تعذّر الاتصال. تحقّق من الإنترنت وحاول مجدداً، أو اتصل بنا.'; $('#formErr').hidden = false;
    } finally { nb.disabled = false; nb.classList.remove('loading'); }
  }

  $('#nextBtn').addEventListener('click', () => {
    if (!validate(step)) return;
    if (step === 1) fillDoctors();
    if (step === 4) return submit();
    show(step + 1);
    $('#booking').scrollIntoView({ behavior: 'smooth' });
  });
  $('#prevBtn').addEventListener('click', () => show(step - 1));
  form.addEventListener('change', e => {
    const n = e.target.name;
    if (n === 'specialty_id' || n === 'branch_id') { err('specialty', ''); fillDoctors(); }
    if (n === 'doctor_id') { syncDays(); loadSlots(); }
    if (n === 'date') { err('date', ''); loadSlots(); }
    if (n === 'time') err('time', '');
  });
  form.addEventListener('submit', e => e.preventDefault());

  /* Preselection from ?s= / ?b= / ?d= */
  const p = B.pre;
  if (p.b && form.querySelector(`#br${p.b}`)) form.querySelector(`#br${p.b}`).checked = true;
  if (p.s && form.querySelector(`#sp${p.s}`)) {
    form.querySelector(`#sp${p.s}`).checked = true;
    fillDoctors(p.d ? String(p.d) : undefined);
    show(2);
  } else fillDoctors();
})();
