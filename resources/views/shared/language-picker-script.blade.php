<script>
(() => {
    const pickers = [...document.querySelectorAll('.language-picker')];
    pickers.forEach(picker => {
        picker.addEventListener('toggle', () => {
            if (picker.open) pickers.forEach(other => { if (other !== picker) other.open = false; });
        });
        // Remember the choice: the English home page sends a returning visitor to their language.
        picker.querySelectorAll('[data-lang]').forEach(link => link.addEventListener('click', () => {
            try { localStorage.setItem('zabi_lang', link.dataset.lang); } catch (_) {}
        }));
    });
    document.addEventListener('click', event => {
        pickers.forEach(picker => { if (!picker.contains(event.target)) picker.open = false; });
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') pickers.forEach(picker => {
            if (picker.open) { picker.open = false; picker.querySelector('summary').focus(); }
        });
    });
})();
</script>
