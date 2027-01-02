(function () {
    const media = matchMedia('(prefers-color-scheme: dark)');
    const key = 'axis-color-mode';
    let mode = 'system';
    try { mode = localStorage.getItem(key) || mode; } catch (error) {}
    if (!['light', 'dark', 'system'].includes(mode)) mode = 'system';
    function sync() {
        document.documentElement.dataset.theme = mode === 'system' ? (media.matches ? 'dark' : 'light') : mode;
    }
    sync();
    if (media.addEventListener) media.addEventListener('change', sync);
    else media.addListener(sync);
    document.addEventListener('DOMContentLoaded', function () {
        const choice = document.getElementById('axis-color-mode');
        if (!choice) return;
        choice.value = mode;
        choice.closest('details').hidden = false;
        choice.addEventListener('change', function () {
            mode = choice.value;
            sync();
            try { localStorage.setItem(key, mode); } catch (error) {}
        });
    });
}());
