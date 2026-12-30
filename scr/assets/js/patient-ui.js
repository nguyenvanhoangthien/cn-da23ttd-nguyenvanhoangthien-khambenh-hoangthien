(() => {
    const header = document.querySelector('.site-header--patient');
    if (!header) return;

    const nav = header.querySelector('.site-nav');
    const menuToggle = header.querySelector('.nav-menu-toggle');
    if (nav && menuToggle) header.classList.add('has-mobile-menu');
    const currentFile = window.location.pathname.replace(/\/+$/, '').split('/').pop() || 'index.php';
    const activeFile = {
        'bac-si-detail.php': 'tim-bac-si.php',
        'dat-lich.php': 'tim-bac-si.php',
        'video-call.php': 'lich-hen.php',
    }[currentFile] || currentFile;

    nav?.querySelectorAll(':scope > a[href]').forEach((link) => {
        const linkFile = new URL(link.href, window.location.href).pathname.replace(/\/+$/, '').split('/').pop();
        const active = linkFile === activeFile;
        link.classList.toggle('active', active);
        if (active) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });

    if (menuToggle) {
        const setMenuOpen = (open) => {
            nav.classList.toggle('is-open', open);
            menuToggle.setAttribute('aria-expanded', String(open));
            menuToggle.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu');
        };

        menuToggle.addEventListener('click', () => {
            setMenuOpen(menuToggle.getAttribute('aria-expanded') !== 'true');
        });
        nav.querySelectorAll('a[href]').forEach((link) => {
            link.addEventListener('click', () => setMenuOpen(false));
        });
        header.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setMenuOpen(false);
                menuToggle.focus();
            }
        });
    }

    document.querySelectorAll('.doctor-result-card').forEach((card) => {
        const identity = card.querySelector('.doctor-card-heading > div:first-child');
        const name = card.querySelector('.doctor-name')?.textContent.trim();
        if (!identity || !name || identity.querySelector('img')) return;

        const normalizedName = name.replace(/^(?:(?:BS(?:CK(?:I{1,2})?)?|PGS|TS|ThS)\.?\s*)+/iu, '');
        const words = normalizedName.split(/\s+/).filter(Boolean);
        const initials = words.length > 1
            ? `${Array.from(words[0])[0]}${Array.from(words[words.length - 1])[0]}`
            : Array.from(words[0] || name)[0];
        identity.dataset.initials = initials.toLocaleUpperCase('vi-VN');
    });

    const searchForm = document.querySelector('.doctor-search-page .doctor-search-filters')
        ?.closest('form');
    const sortSelect = searchForm?.querySelector('[name="sort"]');
    const resultGrid = document.querySelector('.doctor-search-page .doctor-results');

    if (searchForm && sortSelect && resultGrid) {
        const allowedSorts = new Set(Array.from(sortSelect.options, (option) => option.value));
        const requestedSort = new URLSearchParams(window.location.search).get('sort');
        if (allowedSorts.has(requestedSort)) sortSelect.value = requestedSort;

        const sortResults = () => {
            const cards = Array.from(resultGrid.querySelectorAll('.doctor-result-item'));
            const sortBy = sortSelect.value;
            const valueFor = (card, key) => Number(card.querySelector('.doctor-result-card')?.dataset[key] || 0);

            if (sortBy !== 'default') {
                const sorters = {
                    price_asc: (a, b) => valueFor(a, 'price') - valueFor(b, 'price'),
                    experience_desc: (a, b) => valueFor(b, 'experience') - valueFor(a, 'experience'),
                    rating_desc: (a, b) => valueFor(b, 'rating') - valueFor(a, 'rating'),
                };
                cards.sort(sorters[sortBy]);
            }
            cards.forEach((card) => resultGrid.appendChild(card));
        };

        sortSelect.addEventListener('change', sortResults);
        sortResults();
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)
            || !form.matches('.doctor-search-page form, .booking-page form')
            || event.defaultPrevented) {
            return;
        }

        const button = event.submitter || form.querySelector('button[type="submit"]');
        if (!button || button.disabled) return;

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        const spinner = document.createElement('span');
        spinner.className = 'patient-loading-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        button.replaceChildren(spinner, document.createTextNode('Đang xử lý...'));
    });

    const backToTop = document.createElement('button');
    backToTop.type = 'button';
    backToTop.className = 'patient-back-to-top';
    backToTop.setAttribute('aria-label', 'Lên đầu trang');
    backToTop.innerHTML = '<i class="fa fa-arrow-up" aria-hidden="true"></i>';
    backToTop.hidden = true;
    backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    document.body.appendChild(backToTop);

    const updateBackToTop = () => {
        backToTop.hidden = window.scrollY < 400;
    };
    window.addEventListener('scroll', updateBackToTop, { passive: true });
    updateBackToTop();
})();
