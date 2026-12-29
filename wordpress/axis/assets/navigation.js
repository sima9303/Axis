(function () {
    const button = document.querySelector('.axis-menu-toggle');
    const nav = document.getElementById('axis-primary-nav');
    if (!button || !nav) return;

    const compact = window.matchMedia('(max-width: 760px)');
    function sync() {
        button.hidden = !compact.matches;
        button.setAttribute('aria-expanded', 'false');
        nav.hidden = compact.matches;
    }
    button.addEventListener('click', function () {
        nav.hidden = !nav.hidden;
        button.setAttribute('aria-expanded', String(!nav.hidden));
    });
    nav.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && compact.matches) {
            sync();
            button.focus();
        }
    });
    if (compact.addEventListener) compact.addEventListener('change', sync);
    else compact.addListener(sync);
    sync();
}());
