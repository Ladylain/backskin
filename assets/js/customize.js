/*
 * BackSkin: "Customise the theme" page.
 * Keeps the colour picker and the hex field in sync, checks contrast, and recolours the
 * preview frame live through the --backskin-<name> custom properties. Nothing is saved here.
 */
(function () {
    'use strict';

    var HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;
    var MIN_CONTRAST = 4.5;

    function normalise(value) {
        value = String(value || '').trim().toLowerCase();
        if (value !== '' && value[0] !== '#') {
            value = '#' + value;
        }
        if (!HEX.test(value)) {
            return null;
        }
        if (value.length === 4) {
            value = '#' + value[1] + value[1] + value[2] + value[2] + value[3] + value[3];
        }
        return value;
    }

    function rgb(hex) {
        return [1, 3, 5].map(function (i) { return parseInt(hex.substr(i, 2), 16); });
    }

    function toHex(channels) {
        return '#' + channels.map(function (c) {
            return ('0' + Math.round(Math.max(0, Math.min(255, c))).toString(16)).slice(-2);
        }).join('');
    }

    function luminance(hex) {
        var c = rgb(hex).map(function (v) {
            v /= 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
    }

    function contrast(a, b) {
        var la = luminance(a), lb = luminance(b);
        return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
    }

    function toHsl(hex) {
        var c = rgb(hex).map(function (v) { return v / 255; });
        var max = Math.max.apply(null, c), min = Math.min.apply(null, c);
        var l = (max + min) / 2, h = 0, s = 0, d = max - min;
        if (d) {
            s = d / (1 - Math.abs(2 * l - 1));
            if (max === c[0]) { h = ((c[1] - c[2]) / d) % 6; }
            else if (max === c[1]) { h = (c[2] - c[0]) / d + 2; }
            else { h = (c[0] - c[1]) / d + 4; }
            h *= 60;
            if (h < 0) { h += 360; }
        }
        return [h, s, l];
    }

    function fromHsl(h, s, l) {
        var c = (1 - Math.abs(2 * l - 1)) * s;
        var x = c * (1 - Math.abs((h / 60) % 2 - 1));
        var m = l - c / 2;
        var parts = h < 60 ? [c, x, 0] : h < 120 ? [x, c, 0] : h < 180 ? [0, c, x]
            : h < 240 ? [0, x, c] : h < 300 ? [x, 0, c] : [c, 0, x];
        return toHex(parts.map(function (v) { return (v + m) * 255; }));
    }

    /**
     * suggest keeps the hue and the saturation, and darkens the colour (light background) or
     * lightens it (dark background) just enough to reach the minimum contrast.
     */
    function suggest(color, background) {
        var hsl = toHsl(color);
        var target = luminance(background) > 0.18 ? 0 : 1;
        var at = function (t) { return fromHsl(hsl[0], hsl[1], hsl[2] + (target - hsl[2]) * t); };
        if (contrast(at(1), background) < MIN_CONTRAST) {
            return null;
        }
        var lo = 0, hi = 1;
        for (var i = 0; i < 24; i++) {
            var mid = (lo + hi) / 2;
            if (contrast(at(mid), background) >= MIN_CONTRAST) { hi = mid; } else { lo = mid; }
        }
        return at(hi);
    }

    function format(template, params) {
        return Object.keys(params).reduce(function (text, key) {
            return text.split(':' + key).join(params[key]);
        }, template);
    }

    function init(root) {
        if (root.dataset.bcReady) {
            return;
        }
        root.dataset.bcReady = '1';
        root.classList.add('js-ready');

        var strings = {};
        try { strings = JSON.parse(root.dataset.strings || '{}'); } catch (e) {}

        // Site / theme selectors reload the page for the chosen pair.
        var scope = root.querySelector('[data-bc-scope]');
        if (scope) {
            var siteSelect = scope.querySelector('[name="site"]');
            var themeSelect = scope.querySelector('[name="theme"]');
            if (siteSelect) {
                siteSelect.addEventListener('change', function () {
                    // Another site opens on its own current theme.
                    if (themeSelect) { themeSelect.disabled = true; }
                    scope.submit();
                });
            }
            if (themeSelect) {
                themeSelect.addEventListener('change', function () { scope.submit(); });
            }
        }

        var frame = root.querySelector('[data-bc-frame]');
        var live = frame && frame.dataset.live === '1';
        var mode = null;
        var fields = Array.prototype.slice.call(root.querySelectorAll('[data-bc-field]'));

        function frameRoot() {
            try {
                return frame && frame.contentDocument ? frame.contentDocument.documentElement : null;
            }
            catch (e) {
                return null;
            }
        }

        // A colour picker fires dozens of input events per second while dragging. Each write
        // restyles the whole preview document, so writes are batched to one per frame, and only
        // the properties that really changed are touched.
        var pending = 0;
        function applyToFrame() {
            if (!pending) {
                pending = window.requestAnimationFrame(flushToFrame);
            }
        }

        function flushToFrame() {
            pending = 0;
            var html = frameRoot();
            if (!html) {
                return;
            }
            if (live) {
                fields.forEach(function (field) {
                    var property = '--backskin-' + field.dataset.name;
                    var value = field.dataset.value || field.dataset.default;
                    if (html.style.getPropertyValue(property) !== value) {
                        html.style.setProperty(property, value);
                    }
                });
            }
            if (mode && html.getAttribute('data-bs-theme') !== mode) {
                html.setAttribute('data-bs-theme', mode);
            }
        }

        function updateField(field, value, source) {
            var hex = field.querySelector('[data-bc-hex]');
            var swatch = field.querySelector('[data-bc-swatch]');
            var help = field.querySelector('[data-bc-help]');
            var warn = field.querySelector('[data-bc-warn]');
            var color = normalise(value);

            hex.classList.toggle('is-invalid', color === null);
            hex.setAttribute('aria-invalid', color === null ? 'true' : 'false');
            if (color === null) {
                return;
            }

            field.dataset.value = color;
            if (source !== 'hex') { hex.value = color; }
            if (source !== 'swatch') { swatch.value = color; }

            var modified = color !== String(field.dataset.default).toLowerCase();
            field.classList.toggle('is-modified', modified);
            help.textContent = modified
                ? format(strings.themeDefaultWas || '', { color: field.dataset.default })
                : (strings.themeDefault || '');

            var background = field.dataset.contrast ? normalise(field.dataset.contrast) : null;
            var ratio = background ? contrast(color, background) : 99;
            if (ratio < MIN_CONTRAST) {
                var better = suggest(color, background);
                warn.textContent = '';
                warn.appendChild(document.createTextNode('⚠ ' + format(strings.contrastLow || '', {
                    ratio: (Math.floor(ratio * 10) / 10).toString(),
                    background: background
                }) + ' '));
                if (better) {
                    warn.appendChild(document.createTextNode((strings.contrastSuggest || '') + ' '));
                    var chip = document.createElement('span');
                    chip.className = 'bc-chip';
                    chip.style.background = better;
                    chip.setAttribute('aria-hidden', 'true');
                    warn.appendChild(chip);
                    var use = document.createElement('button');
                    use.type = 'button';
                    use.textContent = better;
                    use.title = format(strings.contrastUse || ':color', { color: better });
                    use.setAttribute('aria-label', use.title);
                    use.addEventListener('click', function () {
                        updateField(field, better);
                        hex.focus();
                    });
                    warn.appendChild(use);
                }
                warn.hidden = false;
            }
            else {
                warn.hidden = true;
                warn.textContent = '';
            }

            applyToFrame();
        }

        fields.forEach(function (field) {
            var hex = field.querySelector('[data-bc-hex]');
            var swatch = field.querySelector('[data-bc-swatch]');
            field.dataset.value = normalise(hex.value) || field.dataset.default;

            swatch.addEventListener('input', function () { updateField(field, swatch.value, 'swatch'); });
            hex.addEventListener('input', function () { updateField(field, hex.value, 'hex'); });
            hex.addEventListener('change', function () {
                var color = normalise(hex.value);
                if (color) { hex.value = color; }
            });
            field.querySelector('[data-bc-reset]').addEventListener('click', function () {
                updateField(field, field.dataset.default);
            });

            updateField(field, hex.value, 'init');
        });

        // Light / dark toggle: only the preview changes, the user's own mode stays as it is.
        var buttons = Array.prototype.slice.call(root.querySelectorAll('[data-bc-mode]'));
        function pressed() {
            var html = frameRoot();
            var current = mode || (html && html.getAttribute('data-bs-theme')) || 'light';
            buttons.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.bcMode === current ? 'true' : 'false'); });
        }
        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                mode = button.dataset.bcMode;
                flushToFrame();
                pressed();
            });
        });

        // The frame shows the dashboard at desktop width, scaled down to fit the card.
        var wrap = root.querySelector('[data-bc-frame-wrap]');
        var DESKTOP_WIDTH = 1280, DESKTOP_HEIGHT = 820;
        function fit() {
            var width = wrap.clientWidth;
            if (!width) {
                return;
            }
            var scale = Math.min(1, width / DESKTOP_WIDTH);
            wrap.classList.add('is-scaled');
            frame.style.width = DESKTOP_WIDTH + 'px';
            frame.style.height = DESKTOP_HEIGHT + 'px';
            frame.style.transform = 'scale(' + scale + ')';
            wrap.style.height = Math.round(DESKTOP_HEIGHT * scale) + 'px';
        }
        if (frame && wrap) {
            fit();
            if (window.ResizeObserver) {
                new ResizeObserver(fit).observe(wrap);
            }
            else {
                window.addEventListener('resize', fit);
            }
        }

        if (frame) {
            // Navigating inside the frame loads a new document: apply the values again.
            frame.addEventListener('load', function () {
                flushToFrame();
                pressed();
            });
            flushToFrame();
            pressed();
        }
    }

    function boot() {
        document.querySelectorAll('[data-backskin-customize]').forEach(init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    }
    else {
        boot();
    }
})();
