const initializeStoreSearch = () => {
    const form = document.querySelector('.vg-search');

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const input = form.querySelector('#vg-q');
    const suggestions = form.querySelector('#vg-search-suggestions');

    if (!(input instanceof HTMLInputElement) || !(suggestions instanceof HTMLElement)) {
        return;
    }

    let debounceTimer;
    let activeRequest;
    let requestNumber = 0;

    const hideSuggestions = () => {
        suggestions.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    };

    const addHeading = (label) => {
        const heading = document.createElement('p');
        heading.className = 'vg-search-suggestion-heading';
        heading.textContent = label;
        suggestions.append(heading);
    };

    const addSuggestion = (item, kind) => {
        const link = document.createElement('a');
        link.className = 'vg-search-suggestion';
        link.href = item.url;
        link.setAttribute('role', 'option');

        if (kind === 'product' && item.image) {
            const image = document.createElement('img');
            image.src = item.image;
            image.alt = '';
            image.loading = 'lazy';
            link.append(image);
        }

        const copy = document.createElement('span');
        copy.className = 'vg-search-suggestion-copy';

        const name = document.createElement('strong');
        name.textContent = item.name;
        copy.append(name);

        const details = document.createElement('small');
        details.textContent = kind === 'product'
            ? `${item.category} · ${item.price}`
            : (item.parent ? `زیرمجموعه ${item.parent}` : 'دسته اصلی');
        copy.append(details);
        link.append(copy);
        suggestions.append(link);
    };

    const renderSuggestions = (data) => {
        suggestions.replaceChildren();
        let resultCount = 0;

        if (data.products.length > 0) {
            addHeading('محصولات');
            data.products.forEach((product) => addSuggestion(product, 'product'));
            resultCount += data.products.length;
        }

        if (data.categories.length > 0) {
            addHeading('دسته‌بندی‌ها');
            data.categories.forEach((category) => addSuggestion(category, 'category'));
            resultCount += data.categories.length;
        }

        if (resultCount === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'vg-search-suggestion-empty';
            emptyMessage.textContent = 'محصول یا دسته‌ای پیدا نشد.';
            suggestions.append(emptyMessage);
        }

        suggestions.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const fetchSuggestions = async (searchTerm) => {
        activeRequest?.abort();
        activeRequest = new AbortController();
        const currentRequestNumber = ++requestNumber;

        try {
            const url = new URL(form.dataset.suggestionsUrl, window.location.origin);
            url.searchParams.set('q', searchTerm);

            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: activeRequest.signal,
            });

            if (!response.ok) {
                throw new Error('Search suggestions request failed.');
            }

            const data = await response.json();

            if (currentRequestNumber === requestNumber && input.value.trim() === searchTerm) {
                renderSuggestions(data);
            }
        } catch (error) {
            if (error.name !== 'AbortError' && currentRequestNumber === requestNumber) {
                hideSuggestions();
            }
        }
    };

    const updateSuggestions = () => {
        window.clearTimeout(debounceTimer);
        const searchTerm = input.value.trim();
        activeRequest?.abort();

        if (searchTerm.length < 2) {
            hideSuggestions();
            return;
        }

        debounceTimer = window.setTimeout(() => fetchSuggestions(searchTerm), 220);
    };

    input.addEventListener('input', updateSuggestions);
    input.addEventListener('focus', updateSuggestions);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hideSuggestions();
        }
    });

    form.addEventListener('focusout', (event) => {
        if (!form.contains(event.relatedTarget)) {
            hideSuggestions();
        }
    });

    document.addEventListener('pointerdown', (event) => {
        if (!form.contains(event.target)) {
            hideSuggestions();
        }
    });
};

const initializeHeaderScrollBehavior = () => {
    const header = document.querySelector('.vg-header');

    if (!(header instanceof HTMLElement)) {
        return;
    }

    let previousScrollY = window.scrollY;

    window.addEventListener('scroll', () => {
        const currentScrollY = window.scrollY;
        const scrollDifference = currentScrollY - previousScrollY;
        const isHeaderInteractionOpen = header.querySelector('details[open]') !== null;

        if (currentScrollY < 80 || scrollDifference < -8 || isHeaderInteractionOpen) {
            header.classList.remove('is-hidden');
        } else if (scrollDifference > 8) {
            header.classList.add('is-hidden');
        }

        previousScrollY = currentScrollY;
    }, { passive: true });
};

const initializeMegaMenuHover = () => {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return;
    }

    document.querySelectorAll('.vg-mega').forEach((menu) => {
        menu.addEventListener('pointerenter', () => {
            menu.open = true;
        });

        menu.addEventListener('pointerleave', () => {
            menu.open = false;
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initializeStoreSearch();
        initializeHeaderScrollBehavior();
        initializeMegaMenuHover();
    }, { once: true });
} else {
    initializeStoreSearch();
    initializeHeaderScrollBehavior();
    initializeMegaMenuHover();
}
