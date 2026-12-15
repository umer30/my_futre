import { createApp, h, onMounted, ref } from 'vue';

let readyTestSearchApp = null;

function mountReadyTestSearch() {
  if (readyTestSearchApp) {
    readyTestSearchApp.unmount();
    readyTestSearchApp = null;
  }
  const root = document.querySelector('#ready-test-filter');
  if (!root) return;

  readyTestSearchApp = createApp({
    setup() {
      const query = ref('');
      const visibleCount = ref(0);
      let cards = [];

      const applyFilter = () => {
        const needle = query.value.trim().toLocaleLowerCase();
        visibleCount.value = 0;
        cards.forEach((card) => {
          const match = !needle || card.textContent.toLocaleLowerCase().includes(needle);
          card.hidden = !match;
          if (match) visibleCount.value += 1;
        });
      };

      onMounted(() => {
        cards = Array.from(document.querySelectorAll('[data-test-card]'));
        applyFilter();
      });

      return () => h('div', { class: 'modern-search' }, [
        h('label', { for: 'ready-test-search-input' }, 'Search tests'),
        h('input', {
          id: 'ready-test-search-input',
          type: 'search',
          value: query.value,
          placeholder: 'Type a test name or category…',
          autocomplete: 'off',
          onInput: (event) => {
            query.value = event.target.value;
            applyFilter();
          },
          class: 'modern-search-input'
        }),
        h('p', { class: 'modern-search-count', 'aria-live': 'polite' },
          query.value ? `${visibleCount.value} matching tests` : `${visibleCount.value} tests shown`
        )
      ]);
    }
  }).mount(root);
}


function mountInteractiveTableFilters() {
  document.querySelectorAll('table[data-table-filter]').forEach((table, index) => {
    if (table.dataset.filterReady === 'true') return;
    const rows = Array.from(table.querySelectorAll('tr')).filter((row) => row.querySelector('td'));
    if (!rows.length) return;

    const wrapper = document.createElement('div');
    wrapper.className = 'modern-table-tools';
    const label = document.createElement('label');
    const input = document.createElement('input');
    const status = document.createElement('p');
    const inputId = `table-filter-${index + 1}`;

    label.htmlFor = inputId;
    label.textContent = 'Search chapters';
    input.id = inputId;
    input.type = 'search';
    input.className = 'modern-search-input';
    input.placeholder = 'Search chapter, title, group or access…';
    input.autocomplete = 'off';
    status.className = 'modern-search-count';
    status.setAttribute('aria-live', 'polite');

    wrapper.append(label, input, status);
    table.parentNode.insertBefore(wrapper, table);

    const applyFilter = () => {
      const needle = input.value.trim().toLocaleLowerCase();
      let visible = 0;
      rows.forEach((row) => {
        const matches = !needle || row.textContent.toLocaleLowerCase().includes(needle);
        row.hidden = !matches;
        if (matches) visible += 1;
      });
      status.textContent = needle ? `${visible} of ${rows.length} chapters match` : `${rows.length} chapters`;
    };

    input.addEventListener('input', applyFilter);
    applyFilter();
    table.dataset.filterReady = 'true';
  });
}

function mountMcqChapterFilter() {
  document.querySelectorAll('[data-chapter-choice-filter]').forEach((container) => {
    if (container.dataset.filterReady === 'true') return;
    const choices = Array.from(container.querySelectorAll('[data-chapter-option]'));
    if (!choices.length) return;

    const wrapper = document.createElement('div');
    wrapper.className = 'modern-table-tools mcq-chapter-tools';
    const label = document.createElement('label');
    const input = document.createElement('input');
    const status = document.createElement('p');
    const selectedStatus = document.createElement('p');
    const actions = document.createElement('div');
    const selectVisible = document.createElement('button');
    const clearVisible = document.createElement('button');
    const inputId = 'mcq-chapter-search';

    label.htmlFor = inputId;
    label.textContent = 'Search chapters';
    input.id = inputId;
    input.type = 'search';
    input.className = 'modern-search-input';
    input.placeholder = 'Type a chapter number or title…';
    input.autocomplete = 'off';
    status.className = 'modern-search-count';
    status.setAttribute('aria-live', 'polite');
    selectedStatus.className = 'modern-search-count';
    selectedStatus.setAttribute('aria-live', 'polite');
    actions.className = 'mcq-chapter-actions';
    selectVisible.type = 'button';
    selectVisible.className = 'btn ghost';
    selectVisible.textContent = 'Select visible';
    clearVisible.type = 'button';
    clearVisible.className = 'btn ghost';
    clearVisible.textContent = 'Clear visible';
    actions.append(selectVisible, clearVisible);
    wrapper.append(label, input, actions, status, selectedStatus);
    container.parentNode.insertBefore(wrapper, container);

    const checkboxesFor = (choice) => Array.from(choice.querySelectorAll('input[type="checkbox"]:not(:disabled)'));
    const updateSelected = () => {
      const selected = choices.reduce((total, choice) =>
        total + checkboxesFor(choice).filter((checkbox) => checkbox.checked).length, 0);
      selectedStatus.textContent = `${selected} chapters selected`;
    };
    const applyFilter = () => {
      const needle = input.value.trim().toLocaleLowerCase();
      let visible = 0;
      choices.forEach((choice) => {
        const matches = !needle || choice.textContent.toLocaleLowerCase().includes(needle);
        choice.hidden = !matches;
        if (matches) visible += 1;
      });
      status.textContent = needle ? `${visible} of ${choices.length} chapters match` : `${choices.length} chapters available`;
      updateSelected();
    };

    selectVisible.addEventListener('click', () => {
      choices.filter((choice) => !choice.hidden).forEach((choice) => {
        checkboxesFor(choice).forEach((checkbox) => { checkbox.checked = true; });
      });
      updateSelected();
    });
    clearVisible.addEventListener('click', () => {
      choices.filter((choice) => !choice.hidden).forEach((choice) => {
        checkboxesFor(choice).forEach((checkbox) => { checkbox.checked = false; });
      });
      updateSelected();
    });
    container.addEventListener('change', (event) => {
      if (event.target.matches('input[type="checkbox"]')) updateSelected();
    });
    input.addEventListener('input', applyFilter);
    applyFilter();
    container.dataset.filterReady = 'true';
  });
}

function installAjaxNavigation() {
  let activeRequest = null;
  let progress = document.querySelector('#ajax-navigation-progress');
  if (!progress) {
    progress = document.createElement('div');
    progress.id = 'ajax-navigation-progress';
    progress.className = 'ajax-navigation-progress';
    progress.setAttribute('role', 'progressbar');
    progress.setAttribute('aria-label', 'Loading page');
    progress.setAttribute('aria-valuetext', 'Loading');
    progress.setAttribute('aria-hidden', 'true');
    document.body.appendChild(progress);
  }

  async function loadPage(url, pushHistory) {
    if (activeRequest) activeRequest.abort();
    const controller = new AbortController();
    activeRequest = controller;
    const main = document.querySelector('main.wrap');
    if (!main) return;

    main.classList.add('is-loading');
    main.setAttribute('aria-busy', 'true');
    progress.classList.add('is-visible');
    progress.setAttribute('aria-hidden', 'false');
    try {
      const response = await fetch(url.href, {
        method: 'GET',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch-navigation' },
        signal: controller.signal
      });
      if (response.redirected || !response.ok || !response.headers.get('content-type')?.includes('text/html')) {
        window.location.assign(url.href);
        return;
      }

      const html = await response.text();
      const parsed = new DOMParser().parseFromString(html, 'text/html');
      const nextMain = parsed.querySelector('main.wrap');
      if (!nextMain) {
        window.location.assign(url.href);
        return;
      }

      // Scripts parsed through DOMParser do not execute when their parent is inserted.
      // Fall back to a full navigation for pages that need inline/external page scripts.
      if (nextMain.querySelector('script')) {
        window.location.assign(url.href);
        return;
      }

      main.replaceWith(nextMain);
      document.title = parsed.title || document.title;
      if (pushHistory) history.pushState({ ajaxNavigation: true }, '', url.href);
      window.scrollTo({ top: 0, behavior: 'auto' });
      document.dispatchEvent(new CustomEvent('app:page-loaded'));
    } catch (error) {
      if (error.name !== 'AbortError') window.location.assign(url.href);
    } finally {
      if (activeRequest === controller) {
        const currentMain = document.querySelector('main.wrap');
        if (currentMain) {
          currentMain.classList.remove('is-loading');
          currentMain.removeAttribute('aria-busy');
        }
        progress.classList.remove('is-visible');
        progress.setAttribute('aria-hidden', 'true');
        activeRequest = null;
      }
    }
  }

  // AJAX-enhance explicitly marked GET selector forms; normal navigation remains the fallback.
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) ||
        !form.matches('form[data-ajax-form]') ||
        (form.method || 'get').toLowerCase() !== 'get') return;

    const url = new URL(form.action || window.location.href, window.location.href);
    const formData = new FormData(form);
    url.search = '';
    for (const [key, value] of formData.entries()) {
      if (typeof value === 'string' && value !== '') url.searchParams.append(key, value);
    }
    if (url.origin !== window.location.origin || !/\.php$/i.test(url.pathname)) return;
    event.preventDefault();
    loadPage(url, true);
  });

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-ajax-nav]');
    if (!link || event.defaultPrevented || event.button !== 0 ||
        event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ||
        link.target || link.hasAttribute('download')) return;

    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin || url.hash ||
        !/\.php$/i.test(url.pathname)) return;

    event.preventDefault();
    loadPage(url, true);
  });

  window.addEventListener('popstate', () => {
    loadPage(new URL(window.location.href), false);
  });
}

mountReadyTestSearch();
mountInteractiveTableFilters();
mountMcqChapterFilter();
installAjaxNavigation();
document.addEventListener('app:page-loaded', () => {
  mountReadyTestSearch();
  mountInteractiveTableFilters();
  mountMcqChapterFilter();
});
