{
  for (const form of document.querySelectorAll('[data-storefront-search]')) {
    const input = form.elements.search;
    const suggestions = document.createElement('div');
    suggestions.className = 'storefront-suggestions';
    suggestions.hidden = true;
    const status = document.createElement('p');
    status.className = 'storefront-suggestions__status';
    status.setAttribute('role', 'status');
    const list = document.createElement('ul');
    suggestions.append(status, list);
    form.append(suggestions);

    let timer;
    let request;

    function dismiss() {
      clearTimeout(timer);
      request?.abort();
      suggestions.hidden = true;
      list.replaceChildren();
    }

    function addLink(title, href, detail = '') {
      const item = document.createElement('li');
      const link = document.createElement('a');
      link.href = href;
      link.textContent = title;
      if (detail) {
        const label = document.createElement('span');
        label.textContent = detail;
        link.append(label);
      }
      item.append(link);
      list.append(item);
    }

    function updateSuggestions() {
      dismiss();
      const query = input.value.trim();
      if (query.length < 2) return;

      timer = setTimeout(async () => {
        const controller = new AbortController();
        request = controller;
        status.textContent = 'در حال جست‌وجو…';
        suggestions.hidden = false;
        try {
          const response = await fetch('api/search-suggestions.php?' + new URLSearchParams({ q: query }), {
            signal: controller.signal,
            headers: { Accept: 'application/json' }
          });
          if (!response.ok) throw new Error('Suggestions unavailable');
          const { products } = await response.json();
          if (controller.signal.aborted) return;
          status.textContent = products.length ? 'محصولات پیشنهادی' : 'محصولی پیدا نشد.';
          for (const product of products) {
            const href = 'product-details.php?' + new URLSearchParams({ id: product.id });
            addLink(product.title, href, product.brand);
          }
          if (products.length) {
            const resultsUrl = new URL(form.action);
            resultsUrl.searchParams.set('search', query);
            addLink('مشاهدهٔ همهٔ نتایج', resultsUrl);
          }
        } catch {
          if (!controller.signal.aborted) status.textContent = 'پیشنهادها در دسترس نیستند. می‌توانید جست‌وجو را اجرا کنید.';
        }
      }, 250);
    }

    input.addEventListener('input', (event) => {
      if (!event.isComposing) updateSuggestions();
    });
    input.addEventListener('compositionend', updateSuggestions);
    form.addEventListener('focusout', (event) => {
      if (!form.contains(event.relatedTarget)) dismiss();
    });
    form.addEventListener('keydown', (event) => {
      if (suggestions.hidden) return;
      if (event.key === 'Escape') {
        event.stopPropagation();
        if (document.activeElement !== input) input.focus();
        dismiss();
      }
      if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;

      const links = Array.from(list.querySelectorAll('a'));
      if (!links.length) return;
      event.preventDefault();
      const index = links.indexOf(document.activeElement);
      if (event.key === 'ArrowDown') {
        links[Math.min(index + 1, links.length - 1)].focus();
      } else {
        (links[index - 1] ?? input).focus();
      }
    });
  }

  const trigger = document.querySelector('.open-mobile_search-modal');
  const panel = document.getElementById('mobile-store-search');
  const input = panel.querySelector('input[type="search"]');
  const closeButton = panel.querySelector('.close-mobile_search-modal');

  function closeSearch() {
    panel.classList.remove('active');
    panel.inert = true;
    trigger.setAttribute('aria-expanded', 'false');
    trigger.focus();
  }

  trigger.addEventListener('click', () => {
    panel.inert = false;
    panel.classList.add('active');
    trigger.setAttribute('aria-expanded', 'true');
    input.focus({ preventScroll: true });
  });

  closeButton.addEventListener('click', closeSearch);
  panel.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeSearch();
  });
}
