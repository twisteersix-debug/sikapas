/* SIKAPAS.RIAU — pilihan warna tema (tersimpan di browser pengguna) */
(function () {
  var COLORS = [
    ['biru',   'Biru',   '#0b6bcb'],
    ['hijau',  'Hijau',  '#0e7c4a'],
    ['teal',   'Teal',   '#0f766e'],
    ['ungu',   'Ungu',   '#6d28d9'],
    ['oranye', 'Oranye', '#d97706'],
    ['marun',  'Marun',  '#b42318']
  ];
  var saved = 'biru';
  try { saved = localStorage.getItem('sikapas-color') || 'biru'; } catch (e) {}
  document.documentElement.setAttribute('data-color', saved);

  document.addEventListener('DOMContentLoaded', function () {
    var bar = document.querySelector('.topbar-right');
    if (!bar || document.querySelector('.color-picker')) return;
    var wrap = document.createElement('div');
    wrap.className = 'color-picker';
    wrap.title = 'Pilih warna tampilan';
    var label = document.createElement('span');
    label.className = 'cp-label';
    label.textContent = 'Warna';
    wrap.appendChild(label);
    COLORS.forEach(function (c) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'color-dot' + (c[0] === saved ? ' sel' : '');
      b.style.background = c[2];
      b.title = c[1];
      b.setAttribute('aria-label', 'Warna ' + c[1]);
      b.addEventListener('click', function () {
        document.documentElement.setAttribute('data-color', c[0]);
        try { localStorage.setItem('sikapas-color', c[0]); } catch (e) {}
        wrap.querySelectorAll('.color-dot').forEach(function (d) { d.classList.remove('sel'); });
        b.classList.add('sel');
      });
      wrap.appendChild(b);
    });
    bar.insertBefore(wrap, bar.firstChild);
  });
})();
