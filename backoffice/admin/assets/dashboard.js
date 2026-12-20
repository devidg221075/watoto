(function () {
  var img = document.getElementById('dash-hero-img');
  if (!img) return;
  var list = [];
  try { list = JSON.parse(img.getAttribute('data-slides') || '[]'); } catch (e) {}
  if (list.length < 2) return;
  var i = 0, paused = false, n = document.getElementById('dash-hero-n');
  function show(k) { i = (k + list.length) % list.length; img.src = list[i].src; img.alt = list[i].alt; n.textContent = i + 1; }
  document.getElementById('dash-prev').addEventListener('click', function () { show(i - 1); });
  document.getElementById('dash-next').addEventListener('click', function () { show(i + 1); });
  var pb = document.getElementById('dash-pause');
  pb.addEventListener('click', function () { paused = !paused; pb.textContent = paused ? 'Riprendi' : 'Pausa'; });
  setInterval(function () { if (!paused && !matchMedia('(prefers-reduced-motion: reduce)').matches) show(i + 1); }, 5000);
})();
