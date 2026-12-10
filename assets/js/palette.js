// BackSkin page finder (Ctrl K), the behaviour of layouts/_backskin_palette.php.
// Inert without that markup: a theme that brings its own palette keeps its own script.
// State classes follow the theme prefix (data-prefix), so theme CSS keeps matching:
// <prefix>-palette-open on <html> while open, is-cursor on the highlighted entry.
(() => {
    const mac = /Mac|iPhone|iPad/.test(navigator.platform);

    // Shortcuts declared by plugins (alt+n, alt+shift+n), checked on the server and printed in the
    // head as {shortcut: url}: they work in every theme, with or without the palette markup.
    let shortcuts = {};
    try { shortcuts = JSON.parse(document.getElementById('backskin-shortcuts')?.textContent || '{}') || {}; } catch (e) {}
    if (Object.keys(shortcuts).length) {
        document.addEventListener('keydown', e => {
            // AltGr is Ctrl + Alt on Windows keyboards: it types characters, never a shortcut.
            if (!e.altKey || e.ctrlKey || e.metaKey || e.repeat || e.isComposing || e.getModifierState?.('AltGraph')) return;
            if (e.target.closest?.('input, textarea, select, [contenteditable]:not([contenteditable="false"])')) return;
            // The typed letter first (AZERTY puts A where QWERTY has Q); the physical key when the
            // layout turns Alt + key into another character (Option on a Mac, digits on AZERTY).
            const code = (e.code || '').match(/^(?:Key([A-Z])|Digit([0-9]))$/);
            const key = /^[a-z0-9]$/i.test(e.key) ? e.key.toLowerCase() : (code ? (code[1] || code[2]).toLowerCase() : '');
            // Alt alone (or Alt + a key with no letter) is no shortcut: an empty url would reload the page
            if (!key) return;
            const url = shortcuts[(e.shiftKey ? 'alt+shift+' : 'alt+') + key];
            if (typeof url !== 'string') return;
            e.preventDefault();
            window.location.assign(url);
        });
    }
    if (mac) {
        document.querySelectorAll('[data-backskin-shortcut]').forEach(k => {
            k.textContent = k.dataset.backskinShortcut.replace('alt+', '⌥').replace('shift+', '⇧').toUpperCase();
        });
    }

    const palette = document.querySelector('[data-backskin-palette]');
    if (!palette) return;

    const root = document.documentElement;
    const prefix = /^[a-z][a-z0-9]{0,15}$/.test(palette.dataset.prefix || '') ? palette.dataset.prefix : 'backskin';
    const norm = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/\s+/g, ' ').trim();
    const input = palette.querySelector('[data-backskin-palette-input]');
    const empty = palette.querySelector('[data-backskin-palette-empty]');
    const entries = [...palette.querySelectorAll('[data-backskin-entry]')];
    if (!input) return;

    entries.forEach((li, i) => {
        li.id = prefix + '-entry-' + i;
        // Searched: label, group and the plugin's keywords; not the shortcut.
        const kbd = li.querySelector('[data-backskin-shortcut]');
        li.dataset.text = norm(li.textContent.replace(kbd?.textContent || '', '') + ' ' + (li.dataset.keywords || ''));
    });
    let visible = entries;
    let cursor = 0;
    let opener = null;

    const mark = () => {
        entries.forEach(li => li.classList.remove('is-cursor'));
        const li = visible[cursor];
        if (li) {
            li.classList.add('is-cursor');
            li.scrollIntoView({ block: 'nearest' });
            input.setAttribute('aria-activedescendant', li.id);
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    };
    const filter = () => {
        const words = norm(input.value).split(' ').filter(Boolean);
        visible = entries.filter(li => {
            const hit = words.every(w => li.dataset.text.includes(w));
            li.hidden = !hit;
            return hit;
        });
        if (empty) empty.hidden = visible.length > 0;
        cursor = 0;
        mark();
    };
    const open = () => {
        opener = document.activeElement;
        palette.hidden = false;
        root.classList.add(prefix + '-palette-open');
        input.value = '';
        filter();
        input.focus();
    };
    const close = () => {
        palette.hidden = true;
        root.classList.remove(prefix + '-palette-open');
        opener?.focus?.();
    };

    document.querySelectorAll('[data-' + prefix + '-palette-open], [data-backskin-palette-open]')
        // No default action: an opener inside a <label> would otherwise move the focus to its field.
        .forEach(b => b.addEventListener('click', e => { e.preventDefault(); open(); }));
    palette.addEventListener('mousedown', e => { if (e.target === palette) close(); });
    palette.addEventListener('mousemove', e => {
        const i = visible.indexOf(e.target.closest('[data-backskin-entry]'));
        if (i >= 0 && i !== cursor) { cursor = i; mark(); }
    });
    input.addEventListener('input', filter);
    input.addEventListener('keydown', e => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (!visible.length) return;
            cursor = (cursor + (e.key === 'ArrowDown' ? 1 : -1) + visible.length) % visible.length;
            mark();
        }
        if (e.key === 'Enter' && visible[cursor]) {
            e.preventDefault();
            visible[cursor].querySelector('a')?.click();
        }
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); }
        // The focus stays in the dialog: the list is reached with the arrow keys.
        if (e.key === 'Tab') e.preventDefault();
    });
    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            palette.hidden ? open() : close();
        }
    });
    if (mac) {
        document.querySelectorAll('[data-' + prefix + '-kbd], [data-backskin-kbd]').forEach(k => { k.textContent = '⌘K'; });
    }
})();
