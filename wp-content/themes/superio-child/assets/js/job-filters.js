(function (labels) {
    const sidebar = document.querySelector('.offcanvas-filter-sidebar');
    const form = sidebar?.querySelector('form.filter-job-form');
    const main = document.querySelector('.layout-job-sidebar-v2 #main-content');
    // Some Superio layouts render an off-canvas widget without an opener.
    if (form && main && !document.querySelector('.show-filter-jobs,.btn-show-filter,.filter-in-sidebar,.mobile-sidebar-btn,.rs-filter-open')) {
        const dialog = document.createElement('dialog');
        dialog.className = 'rs-job-filters';
        dialog.setAttribute('aria-label', labels.filters);
        const opener = document.createElement('button');
        opener.type = 'button';
        opener.className = 'btn btn-theme rs-filter-open';
        opener.textContent = labels.filters;
        opener.setAttribute('aria-haspopup','dialog');
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn btn-default';
        close.textContent = labels.close;
        const reset = document.createElement('a');
        reset.href = form.action;
        reset.textContent = labels.reset;
        dialog.append(close, form.closest('.widget') || form, reset);
        document.body.append(dialog);
        main.prepend(opener);
        const search = form.querySelector('[name="filter-title"]');
        search?.setAttribute('aria-label',labels.search);
        const location = form.querySelector('.form-group-location');
        location?.setAttribute('role','group');
        location?.setAttribute('aria-label',labels.location);
        for (const [key, text] of [['title', labels.search], ['location', labels.location]]) {
            const heading = form.querySelector('.form-group-' + key + ' .heading-label');
            if (heading && !heading.textContent.trim()) heading.textContent = text;
        }
        opener.onclick = () => { dialog.showModal(); search?.focus(); };
        close.onclick = () => dialog.close();
        dialog.onclose = () => opener.focus();
        // Keep the archive query parameter on installations with plain permalinks.
        form.addEventListener('change', e => e.stopPropagation());
        form.addEventListener('submit', e => {
            e.preventDefault();
            e.stopPropagation();
            const target = new URL(form.action);
            for (const [k,v] of new FormData(form)) if (v) target.searchParams.append(k,v);
            window.location.assign(target);
        });
    }
})(rsJobLabels);
