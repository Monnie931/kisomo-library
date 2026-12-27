(function () {
  var saved = null;
  try { saved = localStorage.getItem('theme'); } catch (e) {}

  var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  var theme = saved || (prefersDark ? 'dark' : 'light');
  document.documentElement.setAttribute('data-theme', theme);

  function label() {
    return document.documentElement.getAttribute('data-theme') === 'dark' ? '☀️ Light' : '🌙 Dark';
  }

  window.toggleTheme = function () {
    var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    try { localStorage.setItem('theme', next); } catch (e) {}
    var b = document.getElementById('theme-toggle');
    if (b) b.textContent = label();
  };

  document.addEventListener('DOMContentLoaded', function () {
    var b = document.createElement('button');
    b.id = 'theme-toggle';
    b.className = 'theme-toggle';
    b.type = 'button';
    b.setAttribute('aria-label', 'Switch between light and dark mode');
    b.textContent = label();
    b.onclick = window.toggleTheme;
    document.body.appendChild(b);
  });
})();