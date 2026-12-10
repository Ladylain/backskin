<style>
    .backskin-safe-mode { margin: 20px 24px 0; }
    .backskin-themes-intro { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 20px 24px; }
    .backskin-themes-intro p { margin: 0; max-width: 760px; }
    .backskin-standard-palette { padding: 0 24px 16px; }
    .backskin-standard-palette .help-block { margin: 4px 0 0; }
    .backskin-themes-actions { display: flex; flex-wrap: wrap; gap: 8px; }

    .backskin-theme-list .backskin-meta { font-size: 13px; color: var(--bs-secondary-color, #6c757d); margin: -18px 0 14px; }
    .backskin-theme-list .backskin-used-by { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 13px; margin-bottom: 18px; }
    .backskin-theme-list .backskin-warning { font-size: 13px; margin: 0 0 14px; padding: 8px 12px; border-radius: 6px; background: var(--bs-warning-bg-subtle, #fff3cd); color: var(--bs-warning-text-emphasis, #664d03); }
    .backskin-theme-list .backskin-used-label { color: var(--bs-secondary-color, #6c757d); }
    .backskin-site-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-weight: 600; background: var(--bs-secondary-bg, #e9ecef); color: var(--bs-emphasis-color, #212529); }
    .theme-item.active .backskin-site-badge { background: var(--bs-primary, #3498db); color: #fff; }

    /* Placeholder thumbnail: a miniature back-office drawn with the theme colors. */
    .backskin-thumb {
        --thumb-ink: #2b3e50; --thumb-paper: #f3f4f6; --thumb-accent: #3498db;
        display: flex; width: 240px; max-width: 100%; aspect-ratio: 16 / 10; border-radius: 6px; overflow: hidden;
        background: var(--thumb-paper); box-shadow: 0 1px 3px rgba(0,0,0,.18), 0 0 0 1px rgba(0,0,0,.06);
    }
    .theme-item:not(.active):not(:hover) .backskin-thumb { opacity: .6; }
    /* October paints the active thumbnail and its side arrow with the brand palette (brown, red…), which clashes with the previews: neutral tint, no arrow (the "Active for" button already says it). */
    .backskin-theme-list .theme-item.active .theme-thumbnail { background: var(--bs-tertiary-bg, #f2f4f7); }
    .backskin-theme-list .theme-item.active .theme-thumbnail img { opacity: 1; }
    .backskin-theme-list .theme-item.active .thumbnail-container::after { content: none; }
    .backskin-thumb .thumb-rail { display: flex; flex-direction: column; gap: 7px; width: 22%; padding: 14px 8px; background: var(--thumb-ink); border-right: 1px solid rgba(127,127,127,.2); }
    .backskin-thumb .thumb-rail i { display: block; height: 5px; border-radius: 3px; background: rgba(127,127,127,.45); }
    .backskin-thumb .thumb-rail i:first-child { background: var(--thumb-accent); }
    .backskin-thumb .thumb-main { flex: 1; display: flex; flex-direction: column; gap: 10px; padding: 12px; }
    .backskin-thumb .thumb-bar { height: 8px; width: 45%; border-radius: 4px; background: rgba(127,127,127,.4); }
    .backskin-thumb .thumb-card { flex: 1; display: flex; flex-direction: column; gap: 7px; padding: 10px; border-radius: 5px; background: rgba(255,255,255,.75); box-shadow: 0 0 0 1px rgba(127,127,127,.18); }
    .backskin-thumb .thumb-card i { display: block; height: 5px; border-radius: 3px; background: rgba(127,127,127,.3); }
    .backskin-thumb .thumb-card i:nth-child(2) { width: 80%; }
    .backskin-thumb .thumb-card i:nth-child(3) { width: 60%; }
    .backskin-thumb .thumb-card b { display: block; margin-top: auto; width: 34%; height: 11px; border-radius: 4px; background: var(--thumb-accent); }

    /* Standard October look and themes that only restyle it: horizontal top menu. */
    .backskin-thumb.is-standard { flex-direction: column; }
    .backskin-thumb.is-standard .thumb-rail { flex-direction: row; align-items: center; width: auto; height: 18%; padding: 0 10px; border-right: 0; background: #fff; border-bottom: 1px solid rgba(0,0,0,.08); }
    .backskin-thumb.is-standard .thumb-rail i { width: 14%; }

    .backskin-thumb.is-broken { align-items: center; justify-content: center; font-size: 40px; color: var(--bs-danger, #c0392b); background: var(--bs-danger-bg-subtle, #fbeaea); }
    .backskin-theme-error .theme-description h3 { font-size: 20px; }
    .backskin-theme-error .theme-description p.description { color: var(--bs-danger, #c0392b); margin-bottom: 0; }
    .backskin-errors-heading .theme-description h4 { margin: 0 0 4px; }
    .backskin-errors-heading .theme-description p { margin: 0; }
    /* Theme of each site (popup). Bootstrap variables only: the popup is drawn inside whatever theme is active. */
    .backskin-sites-popup .modal-header { align-items: flex-start; gap: 16px; }
    /* The title block takes the width, so the close button stays in the corner whatever the theme does to its margins. */
    .backskin-sites-popup .modal-header > div { flex: 1 1 auto; min-width: 0; }
    .backskin-sites-popup .modal-header > .btn-close { flex: 0 0 auto; margin-left: auto; }
    .backskin-sites-popup .bs-intro { margin: 4px 0 0; font-size: 13px; color: var(--bs-secondary-color, #6c757d); }
    .backskin-sites-popup .modal-body { display: flex; flex-direction: column; gap: 14px; }
    .backskin-sites-popup .bs-site {
        display: grid; grid-template-columns: 136px minmax(0, 1fr); gap: 16px; padding: 14px 16px; align-items: start;
        border: 1px solid var(--bs-border-color, #e5e7eb); border-radius: var(--bs-border-radius-lg, 12px);
    }
    .backskin-sites-popup .bs-thumb {
        position: relative; display: block; width: 100%; aspect-ratio: 16 / 10; overflow: hidden;
        border-radius: 8px; border: 1px solid var(--bs-border-color, #e5e7eb); background: var(--bs-tertiary-bg, #f3f4f6);
    }
    .backskin-sites-popup .bs-thumb img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: left top; }
    .backskin-sites-popup .bs-thumb .backskin-thumb { width: 100%; height: 100%; aspect-ratio: auto; border-radius: 0; box-shadow: none; opacity: 1; }
    .backskin-sites-popup .bs-thumb.is-october {
        display: flex; align-items: center; justify-content: center; font-size: 12px; color: var(--bs-secondary-color, #6c757d);
        background: repeating-linear-gradient(45deg, var(--bs-tertiary-bg, #f3f4f6) 0 8px, var(--bs-secondary-bg, #eceef2) 8px 16px);
    }
    .backskin-sites-popup .bs-site-name { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 2px; font-size: 15px; }
    .backskin-sites-popup .bs-chip { font-size: 11px; padding: 2px 8px; border-radius: 999px; background: var(--bs-secondary-bg, #eef1f6); color: var(--bs-secondary-color, #4b5563); }
    .backskin-sites-popup .bs-chip.is-off { background: var(--bs-danger-bg-subtle, #fdecec); color: var(--bs-danger-text-emphasis, #b42318); }
    .backskin-sites-popup .bs-meta { margin: 0 0 10px; font-size: 12.5px; color: var(--bs-secondary-color, #6c757d); }

    /* One row whatever the number of themes: it scrolls sideways, the chosen theme is brought into view. */
    .backskin-sites-popup .bs-picker {
        display: flex; flex-wrap: nowrap; gap: 10px; overflow-x: auto; overscroll-behavior-x: contain;
        padding: 5px 5px 8px; margin: -5px -5px -4px; scroll-padding: 0 24px; scrollbar-width: thin;
    }
    .backskin-sites-popup .bs-picker > .bs-opt { flex: 0 0 auto; }
    /* One line of names keeps the row and its scrollbar tight. */
    .backskin-sites-popup .bs-picker .bs-opt-name { white-space: nowrap; }
    .backskin-sites-popup .bs-picker > .bs-opt:first-child { width: auto; min-width: 84px; }
    .backskin-sites-popup .bs-opt { position: relative; width: 84px; margin: 0; text-align: center; font-size: 12px; cursor: pointer; }
    .backskin-sites-popup .bs-radio { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .backskin-sites-popup .bs-opt-thumb { position: relative; display: block; border-radius: 8px; }
    .backskin-sites-popup .bs-opt .bs-thumb { height: 50px; aspect-ratio: auto; border-radius: 7px; }
    .backskin-sites-popup .bs-opt .bs-thumb.is-october { font-size: 11px; }
    .backskin-sites-popup .bs-opt-name { display: block; margin-top: 6px; line-height: 1.25; overflow-wrap: anywhere; color: var(--bs-body-color, #374151); }
    .backskin-sites-popup .bs-opt:hover .bs-thumb { border-color: var(--bs-primary, #3b6cf6); }
    .backskin-sites-popup .bs-radio:checked + .bs-opt-thumb { outline: 2.5px solid var(--bs-primary, #3b6cf6); outline-offset: 2px; }
    .backskin-sites-popup .bs-radio:checked + .bs-opt-thumb::after {
        content: "\2713"; position: absolute; top: 5px; right: 5px; width: 18px; height: 18px; border-radius: 50%;
        background: var(--bs-primary, #3b6cf6); color: #fff; font-size: 11px; line-height: 18px; text-align: center;
        box-shadow: 0 0 0 2px var(--bs-body-bg, #fff);
    }
    .backskin-sites-popup .bs-radio:checked ~ .bs-opt-name { font-weight: 600; color: var(--bs-emphasis-color, #1d2433); }
    .backskin-sites-popup .bs-radio:focus-visible + .bs-opt-thumb { outline: 3px solid var(--bs-primary, #3b6cf6); outline-offset: 4px; box-shadow: 0 0 0 6px rgba(var(--bs-primary-rgb, 59,108,246), .25); }

    .backskin-sites-popup .bs-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin: 12px 0 0; font-size: 13px; }
    .backskin-sites-popup .bs-actions[hidden] { display: none; }
    .backskin-sites-popup .bs-actions a { font-weight: 500; text-decoration: none; }
    .backskin-sites-popup .bs-actions a:hover { text-decoration: underline; }
    .backskin-sites-popup .bs-badge { font-size: 11.5px; padding: 2px 8px; border-radius: 999px; background: var(--bs-warning-bg-subtle, #fff4dc); color: var(--bs-warning-text-emphasis, #7a4b00); }

    .backskin-sites-popup .bs-footer { justify-content: space-between; gap: 12px; }
    .backskin-sites-popup .bs-note { margin: 0; font-size: 12.5px; color: var(--bs-secondary-color, #6c757d); }
    .backskin-sites-popup .bs-buttons { display: flex; gap: 8px; margin-left: auto; }

    @media (max-width: 640px) {
        .backskin-sites-popup .bs-site { grid-template-columns: minmax(0, 1fr); }
        .backskin-sites-popup .bs-current { max-width: 240px; }
    }

    .backskin-theme-list .backskin-customize-link { margin: -6px 0 16px; font-size: 13px; }
    .backskin-theme-list .backskin-customize-link a { font-weight: 500; text-decoration: none; }
    .backskin-theme-list .backskin-customize-link a:hover { text-decoration: underline; }
    /* Theme search: filters the installed themes and the catalog in the browser. */
    .backskin-theme-search { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 16px; padding: 0 24px 16px; }
    .backskin-theme-search-field { position: relative; flex: 0 1 420px; min-width: 0; }
    .backskin-theme-search-field > i { position: absolute; z-index: 1; left: 12px; top: 50%; transform: translateY(-50%); color: var(--bs-secondary-color, #6c757d); pointer-events: none; }
    .backskin-theme-search-field .form-control { padding-left: 36px; }
    .backskin-theme-search-status { margin: 0; font-size: 13px; color: var(--bs-secondary-color, #6c757d); }
    .backskin-theme-search-status:empty { display: none; }
    .backskin-theme-search-empty { margin: 0; padding: 8px 24px 24px; color: var(--bs-secondary-color, #6c757d); }
    /* Bootstrap's .d-flex is !important on the theme rows. */
    .backskin-search-out, .backskin-catalog[hidden], .backskin-theme-search-empty[hidden] { display: none !important; }

    /* Official themes not installed: the installed-theme cards, with a Marketplace link instead of the activation button. */
    .backskin-catalog { padding: 8px 0 32px; }
    .backskin-catalog-heading { margin: 0 0 8px; padding: 0 24px; }
    .backskin-catalog-heading h3 { margin: 0 0 4px; font-size: 18px; }
    .backskin-catalog-heading p { margin: 0; max-width: 760px; color: var(--bs-secondary-color, #6c757d); }
    .backskin-catalog-item .backskin-meta { margin: -18px 0 14px; }
    @media (max-width: 640px) {
        .backskin-theme-search, .backskin-catalog-heading { padding-left: 16px; padding-right: 16px; }
        .backskin-theme-search-field { flex-basis: 100%; }
    }
</style>
<script>
    // Popup "Theme of each site": the "Customise colours" link follows the chosen thumbnail.
    document.addEventListener('change', function (event) {
        var radio = event.target.closest && event.target.closest('.backskin-sites-popup .bs-radio');
        if (!radio) return;
        var site = radio.closest('[data-bs-site]');
        site.querySelectorAll('[data-bs-actions]').forEach(function (el) {
            el.hidden = el.getAttribute('data-bs-actions') !== radio.value;
        });
    });
    // Bring each site's chosen thumbnail into view when the popup opens.
    // October triggers it through jQuery: a native listener would never hear it.
    window.jQuery && jQuery(document).on('shown.oc.popup', function () {
        document.querySelectorAll('.backskin-sites-popup .bs-picker').forEach(function (picker) {
            var opt = picker.querySelector('.bs-radio:checked');
            opt = opt && opt.closest('.bs-opt');
            if (opt) picker.scrollLeft = Math.max(0, opt.offsetLeft - picker.offsetLeft - (picker.clientWidth - opt.offsetWidth) / 2);
        });
    });
    // Theme search: every [data-backskin-search] block stays visible when it holds all the words typed,
    // case and accents ignored. Escape clears the field.
    (function () {
        var fold = function (text) {
            return String(text || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        };
        var run = function (input) {
            var words = fold(input.value).split(/\s+/).filter(Boolean);
            var shown = 0;
            document.querySelectorAll('[data-backskin-search]').forEach(function (el) {
                var hay = el._backskinHay || (el._backskinHay = fold(el.getAttribute('data-backskin-search')));
                var match = words.every(function (w) { return hay.indexOf(w) !== -1; });
                el.classList.toggle('backskin-search-out', !match);
                if (match) shown++;
            });
            // A heading only stays while something under it does.
            document.querySelectorAll('.backskin-errors-heading').forEach(function (el) {
                el.classList.toggle('backskin-search-out', !document.querySelector('.backskin-theme-error:not(.backskin-search-out)'));
            });
            document.querySelectorAll('[data-backskin-search-section]').forEach(function (section) {
                section.hidden = !section.querySelector('[data-backskin-search]:not(.backskin-search-out)');
            });
            var empty = document.querySelector('[data-backskin-search-empty]');
            if (empty) empty.hidden = !words.length || shown > 0;
            var status = document.getElementById('backskin-theme-search-status');
            if (status) {
                status.textContent = !words.length || !shown ? ''
                    : (shown === 1 ? input.dataset.countOne : input.dataset.countMany.replace(':count', shown));
            }
        };
        document.addEventListener('input', function (event) {
            if (event.target.matches && event.target.matches('[data-backskin-theme-search]')) run(event.target);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape' || !event.target.matches || !event.target.matches('[data-backskin-theme-search]')) return;
            if (event.target.value !== '') {
                event.target.value = '';
                run(event.target);
                event.preventDefault();
            }
        });
        // A value kept by the browser on back / forward is applied at once.
        window.addEventListener('pageshow', function () {
            var input = document.querySelector('[data-backskin-theme-search]');
            if (input && input.value !== '') run(input);
        });
    })();
</script>
