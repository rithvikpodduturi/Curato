/**
 * Global chrome helpers:
 * - Ctrl+K / Cmd+K focuses header search
 * - Light / Dark theme switcher persisted in localStorage
 */
const initChrome = () => {
  // 1. Ctrl+K / Cmd+K search shortcut
  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      const input = document.querySelector('[data-curato-search-input]');
      if (input) {
        e.preventDefault();
        input.focus();
        input.select();
      }
    }
  });

  // 2. Theme mode toggle
  const toggles = document.querySelectorAll('[data-theme-toggle]');
  const syncToggles = (theme) => {
    const isLight = theme === 'light';
    toggles.forEach((btn) => {
      btn.setAttribute('aria-pressed', isLight ? 'true' : 'false');
      btn.setAttribute('title', isLight ? 'Switch to dark mode' : 'Switch to light mode');
    });
  };

  syncToggles(document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark');

  toggles.forEach((btn) => {
    btn.addEventListener('click', () => {
      const root = document.documentElement;
      const current = root.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
      const next = current === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      syncToggles(next);
      try {
        localStorage.setItem('curato-theme', next);
      } catch (_e) {
        // Ignore storage errors (private browsing)
      }
    });
  });
};

export default { init: initChrome };
