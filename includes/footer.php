</div>

<div class="storage-note">
</div>

<script>
  const themeToggle = document.querySelector('[data-theme-toggle]');
  const themeLabel = document.querySelector('[data-theme-label]');

  function updateThemeToggle() {
    const isLight = document.documentElement.classList.contains('light-theme');
    themeLabel.textContent = isLight ? 'Mode gelap' : 'Mode terang';
    themeToggle.setAttribute('aria-label', isLight ? 'Aktifkan mode gelap' : 'Aktifkan mode terang');
  }

  updateThemeToggle();
  themeToggle.addEventListener('click', function() {
    const isLight = document.documentElement.classList.toggle('light-theme');
    localStorage.setItem('theme', isLight ? 'light' : 'dark');
    updateThemeToggle();
  });
</script>

</body>
</html>