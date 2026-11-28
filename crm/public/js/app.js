// Small helpers only. No tracking, no outside requests.
document.addEventListener('click', function (e) {
  var side = document.querySelector('.sidebar');
  if (e.target.closest('[data-menu]')) { side && side.classList.toggle('open'); return; }
  if (side && side.classList.contains('open') && !e.target.closest('.sidebar')) side.classList.remove('open');
  var c = e.target.closest('[data-confirm]');
  if (c && !window.confirm(c.getAttribute('data-confirm'))) e.preventDefault();
});
document.addEventListener('keydown', function (e) {
  var side = document.querySelector('.sidebar');
  if (e.key === 'Escape' && side) side.classList.remove('open');
});
document.addEventListener('change', function (e) {
  if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
});
// Quote lines: picking a product fills its rate and GST (only if those boxes are empty).
document.addEventListener('change', function (e) {
  var s = e.target;
  if (!s.matches('select[data-line]')) return;
  var o = s.options[s.selectedIndex], i = s.getAttribute('data-line');
  var r = document.getElementById('r' + i), g = document.getElementById('g' + i), q = document.getElementById('q' + i);
  if (o && o.dataset.rate && r && !r.value) r.value = o.dataset.rate;
  if (o && o.dataset.gst && g && !g.value) g.value = o.dataset.gst;
  if (q && !q.value) q.focus();
});
// Light / dark button: switch to the opposite of what is on screen now (even when following the device).
document.addEventListener('submit', function (e) {
  var f = e.target.closest('form[data-theme-toggle]');
  if (!f) return;
  var set = document.documentElement.getAttribute('data-theme');
  var dark = set ? set === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
  f.querySelector('input[name="theme"]').value = dark ? 'light' : 'dark';
});
// Copy buttons (links and ready messages)
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]');
  if (!b) return;
  var text = b.getAttribute('data-copy'), done = function () { var t = b.textContent; b.textContent = '✓'; setTimeout(function () { b.textContent = t; }, 1200); };
  if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done); return; }
  var ta = document.createElement('textarea'); ta.value = text; ta.setAttribute('readonly', ''); ta.className = 'sr'; document.body.appendChild(ta); ta.select();
  try { document.execCommand('copy'); done(); } catch (x) {} document.body.removeChild(ta);
});
// Forms marked data-geo send where the phone is (only if the person allows it; otherwise they go without).
document.addEventListener('submit', function (e) {
  var f = e.target.closest('form[data-geo]');
  if (!f || f.dataset.geoDone || !navigator.geolocation || !window.isSecureContext) return;
  e.preventDefault();
  var btn = f.querySelector('button'), go = function () { f.dataset.geoDone = '1'; f.submit(); };
  if (btn) btn.disabled = true;
  navigator.geolocation.getCurrentPosition(function (p) {
    var set = function (n, v) { var i = f.querySelector('input[name="' + n + '"]'); if (i) i.value = v; };
    set('lat', p.coords.latitude.toFixed(7)); set('lng', p.coords.longitude.toFixed(7)); set('accuracy', Math.round(p.coords.accuracy));
    go();
  }, go, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
});
// Alerts: checks every minute; a reminder or urgent message plays a short sound and can show a phone/desktop notification.
(function () {
  var bell = document.getElementById('bell');
  if (!bell || !window.fetch) return;
  var last = parseInt(bell.dataset.count || '0', 10), ctx = null;
  var unlock = function () { try { ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); if (ctx.state === 'suspended') ctx.resume(); } catch (x) {}
    if (window.Notification && Notification.permission === 'default') { try { Notification.requestPermission(); } catch (x) {} } };
  document.addEventListener('click', unlock, { once: true });
  var beep = function () {
    if (!ctx) return;
    [0, 0.25].forEach(function (t) { var o = ctx.createOscillator(), g = ctx.createGain(); o.frequency.value = 880; o.connect(g); g.connect(ctx.destination);
      g.gain.setValueAtTime(0.0001, ctx.currentTime + t); g.gain.exponentialRampToValueAtTime(0.2, ctx.currentTime + t + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + t + 0.2);
      o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + 0.22); });
  };
  var check = function () {
    if (document.hidden) return;
    fetch(bell.dataset.poll, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
      if (!d) return;
      var c = bell.querySelector('.count');
      if (d.count > 0) { if (!c) { c = document.createElement('span'); c.className = 'count'; bell.appendChild(c); } c.textContent = d.count; } else if (c) { c.remove(); }
      if (d.count > last && d.loud) {
        beep();
        if (window.Notification && Notification.permission === 'granted' && d.title) { try { var n = new Notification(d.title); n.onclick = function () { window.focus(); location.href = d.url; }; } catch (x) {} }
      }
      last = d.count;
    }).catch(function () {});
  };
  setInterval(check, 60000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
})();

// "Tick all": a checkbox with data-check-all="class" ticks every checkbox with that class.
document.addEventListener('change', (e) => {
  const all = e.target.closest('[data-check-all]');
  if (!all) return;
  document.querySelectorAll('input[type="checkbox"].' + all.dataset.checkAll).forEach((c) => { c.checked = all.checked; });
});

// Daily report: show only the fields for the kind of visit chosen.
(function () {
  var sw = document.querySelector('[data-kind-switch]');
  if (!sw) return;
  var apply = function () {
    document.querySelectorAll('[data-kind-show]').forEach(function (el) { el.hidden = el.dataset.kindShow !== sw.value; });
  };
  sw.addEventListener('change', apply);
  apply();
})();
