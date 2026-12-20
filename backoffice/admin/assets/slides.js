(function () {
  var list = document.getElementById('sl-list'), slides = [], dirty = false, dragFrom = -1;
  function setDirty(v) { dirty = v; document.getElementById('sl-dirty').hidden = !v; }
  function render() {
    list.innerHTML = '';
    slides.forEach(function (s, i) {
      var li = document.createElement('li');
      li.className = 'slide-item'; li.draggable = true;
      li.innerHTML = '<span class="n">' + (i + 1) + '</span><img alt="" src="../' + WK.esc(s.path) + '">' +
        '<div class="alts"><label>Testo alternativo (IT)<input data-k="alt_it" value="' + WK.esc(s.alt_it) + '"></label>' +
        '<label>Alt text (EN)<input data-k="alt_en" value="' + WK.esc(s.alt_en) + '"></label></div>' +
        '<div class="acts"><button type="button" class="btn btn-sm" data-a="up"' + (i === 0 ? ' disabled' : '') + '>↑ Su</button>' +
        '<button type="button" class="btn btn-sm" data-a="down"' + (i === slides.length - 1 ? ' disabled' : '') + '>↓ Giù</button>' +
        '<button type="button" class="btn btn-sm" data-a="img">Cambia foto</button>' +
        '<button type="button" class="btn btn-sm btn-danger" data-a="del">Elimina</button></div>';
      li.addEventListener('dragstart', function () { dragFrom = i; });
      li.addEventListener('dragover', function (e) { e.preventDefault(); li.classList.add('drag-over'); });
      li.addEventListener('dragleave', function () { li.classList.remove('drag-over'); });
      li.addEventListener('drop', function (e) {
        e.preventDefault();
        if (dragFrom < 0 || dragFrom === i) return;
        slides.splice(i, 0, slides.splice(dragFrom, 1)[0]); dragFrom = -1; setDirty(true); render();
      });
      list.appendChild(li);
    });
    document.getElementById('sl-count').textContent = slides.length + ' slide (da 1 a 10)';
  }
  list.addEventListener('input', function (e) {
    var li = e.target.closest('.slide-item'); if (!li) return;
    var i = Array.prototype.indexOf.call(list.children, li);
    slides[i][e.target.getAttribute('data-k')] = e.target.value; setDirty(true);
  });
  list.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-a]'); if (!b) return;
    var li = b.closest('.slide-item'), i = Array.prototype.indexOf.call(list.children, li), a = b.getAttribute('data-a');
    if (a === 'up' && i > 0) slides.splice(i - 1, 0, slides.splice(i, 1)[0]);
    else if (a === 'down' && i < slides.length - 1) slides.splice(i + 1, 0, slides.splice(i, 1)[0]);
    else if (a === 'del') { if (slides.length <= 1) return WK.toast('Serve almeno una slide.', 'err'); if (!confirm('Eliminare questa slide dalla home?')) return; slides.splice(i, 1); }
    else if (a === 'img') { return WK.pickImage(function (f) { slides[i].path = f.path; setDirty(true); render(); }); }
    setDirty(true); render();
  });
  document.getElementById('sl-add').addEventListener('click', function () {
    if (slides.length >= 10) return WK.toast('Massimo 10 slide.', 'err');
    WK.pickImage(function (f) { slides.push({ path: f.path, alt_it: '', alt_en: '' }); setDirty(true); render(); });
  });
  document.getElementById('sl-save').addEventListener('click', function () {
    WK.api('slides.save', { slides: slides }).then(function () { setDirty(false); WK.toast('Slide salvate in italiano e inglese.', 'ok'); }).catch(WK.fail);
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  WK.api('slides.load').then(function (j) { slides = j.slides; render(); }).catch(WK.fail);
})();
