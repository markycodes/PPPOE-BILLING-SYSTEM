(() => {
    const loader = document.getElementById('page-skeleton');
    if (!loader) return;

    const hide = () => {
        loader.classList.add('is-hidden');
        document.body.classList.remove('page-is-loading');
    };
    const show = () => {
        loader.classList.remove('is-hidden');
        document.body.classList.add('page-is-loading');
    };

    document.body.classList.add('page-is-loading');
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => requestAnimationFrame(hide), { once: true });
    } else {
        requestAnimationFrame(hide);
    }

    window.addEventListener('pageshow', hide);
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target || link.hasAttribute('download') || link.origin !== window.location.origin) return;
        show();
    });
    document.addEventListener('submit', (event) => {
        if (event.target instanceof HTMLFormElement && event.target.method.toLowerCase() !== 'dialog') show();
    });
})();
