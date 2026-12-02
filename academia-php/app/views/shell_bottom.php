    </main>
  </div>
  <script>
    (function () {
      var side = document.getElementById('side');
      function set(open) { side.classList.toggle('open', open); document.body.classList.toggle('menu-open', open); }
      document.querySelectorAll('[data-menu]').forEach(function (b) {
        b.addEventListener('click', function () { set(b.dataset.menu === 'open'); });
      });
      side.querySelectorAll('nav a').forEach(function (a) { a.addEventListener('click', function () { set(false); }); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
    })();
  </script>
