    </div>
  </main>
  <script>
    document.querySelectorAll('[data-toggle]').forEach(function (b) {
      b.addEventListener('click', function () {
        var i = document.getElementById(b.dataset.toggle);
        var show = i.type === 'password';
        i.type = show ? 'text' : 'password';
        b.textContent = show ? 'Ocultar' : 'Mostrar';
        b.setAttribute('aria-pressed', show);
      });
    });
    document.querySelectorAll('form').forEach(function (f) {
      f.addEventListener('submit', function () {
        var s = f.querySelector('button[type=submit]');
        if (s) { s.disabled = true; s.classList.add('loading'); }
      });
    });
  </script>
</body>
</html>
