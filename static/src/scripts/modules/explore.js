/**
 * Live search, category filter, sort, and pagination for Explore Directory
 */
export default {
  init() {
    const root = document.querySelector('[data-explore-root]');
    if (!root) return;

    const searchInput = root.querySelector('[data-explore-search]');
    const catSelect = root.querySelector('[data-explore-category]');
    const sortSelect = root.querySelector('[data-explore-sort]');
    const grid = root.querySelector('[data-explore-grid]');
    const pagination = root.querySelector('[data-explore-pagination]');
    const summary = root.querySelector('[data-explore-summary]');
    const ajaxUrl = document.body.dataset.ajaxSource;
    const perPage = parseInt(root.dataset.perPage || '9', 10);

    if (!grid || !ajaxUrl) return;

    let currentPage = 1;
    let debounceTimer = null;
    let activeController = null;

    const fetchResults = async (page = 1, scrollIntoView = false) => {
      currentPage = page;

      if (activeController) {
        activeController.abort();
      }
      activeController = new AbortController();

      grid.classList.add('is-loading');

      const body = new URLSearchParams({
        action: 'curato_explore_directory',
        search: searchInput ? searchInput.value.trim() : '',
        category: catSelect ? catSelect.value : 'all',
        sort: sortSelect ? sortSelect.value : 'upvoted',
        paged: String(currentPage),
        per_page: String(perPage),
      });

      try {
        const res = await fetch(ajaxUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: body.toString(),
          signal: activeController.signal,
        });
        const json = await res.json();

        if (json && json.success && json.data) {
          grid.innerHTML = json.data.html || '';
          if (pagination) pagination.innerHTML = json.data.pagination || '';
          if (summary) summary.textContent = json.data.summary || '';
          if (scrollIntoView) {
            root.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
        }
      } catch (err) {
        if (err && err.name !== 'AbortError') {
          // Keep current state on transient network errors
        }
      } finally {
        grid.classList.remove('is-loading');
      }
    };

    if (searchInput) {
      searchInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchResults(1, false), 260);
      });
    }

    if (catSelect) {
      catSelect.addEventListener('change', () => fetchResults(1, false));
    }

    if (sortSelect) {
      sortSelect.addEventListener('change', () => fetchResults(1, false));
    }

    if (pagination) {
      pagination.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-explore-page]');
        if (!btn || btn.disabled) return;
        const targetPage = parseInt(btn.dataset.explorePage || '1', 10);
        if (targetPage > 0 && targetPage !== currentPage) {
          fetchResults(targetPage, true);
        }
      });
    }
  },
};
