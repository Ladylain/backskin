<style>
    /* Customise page: built on Bootstrap variables so it fits the standard skin and every theme. */
    .backskin-customize { padding: 20px 24px 32px; container-type: inline-size; }
    .backskin-customize .bc-callout { margin: 0 0 16px; }
    .backskin-customize .bc-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; align-items: start; }
    .backskin-customize .bc-form { max-width: 640px; }
    @container (min-width: 1020px) {
        .backskin-customize .bc-grid { grid-template-columns: minmax(360px, 430px) minmax(0, 1fr); }
        .backskin-customize .bc-preview { position: sticky; top: 16px; }
    }
    .backskin-customize .bc-card {
        background: var(--bs-body-bg, #fff); color: var(--bs-body-color, #212529);
        border: 1px solid var(--bs-border-color, #e5e7eb); border-radius: var(--bs-border-radius-lg, 12px);
        padding: 18px 20px;
    }

    .backskin-customize .bc-scope { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; margin-bottom: 18px; }
    .backskin-customize .bc-scope-field { flex: 1 1 150px; min-width: 0; }
    .backskin-customize .bc-scope .form-label { font-size: 12px; color: var(--bs-secondary-color, #6c757d); margin-bottom: 4px; }
    .backskin-customize.js-ready .bc-scope-submit { display: none; }

    .backskin-customize .bc-heading { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--bs-secondary-color, #6c757d); margin: 4px 0 6px; }

    .backskin-customize .bc-heading-group { margin-top: 22px; }
    .backskin-customize .bc-field {
        display: grid; grid-template-columns: minmax(0, 1fr) 132px 32px; gap: 6px 12px; align-items: center;
        padding: 10px 0; border-top: 1px solid var(--bs-border-color-translucent, rgba(0,0,0,.08));
    }
    .backskin-customize .bc-color { position: relative; }
    .backskin-customize .bc-swatch {
        position: absolute; z-index: 1; left: 6px; top: 50%; transform: translateY(-50%);
        width: 24px; height: 24px; padding: 0; border: 1px solid rgba(127,127,127,.35); border-radius: 6px;
        background: none; cursor: pointer; overflow: hidden;
    }
    .backskin-customize .bc-swatch::-webkit-color-swatch-wrapper { padding: 0; }
    .backskin-customize .bc-swatch::-webkit-color-swatch { border: 0; border-radius: 5px; }
    .backskin-customize .bc-swatch::-moz-color-swatch { border: 0; border-radius: 5px; }
    .backskin-customize .bc-label label { display: block; font-weight: 600; margin: 0; line-height: 1.3; }
    .backskin-customize .bc-help { display: block; font-size: 12px; color: var(--bs-secondary-color, #6c757d); }
    .backskin-customize .bc-dot { display: none; width: 7px; height: 7px; margin-left: 6px; border-radius: 50%; background: var(--bs-warning, #e8a10e); vertical-align: middle; }
    .backskin-customize .bc-dot-text { display: none; }
    .backskin-customize .bc-field.is-modified .bc-dot { display: inline-block; }
    .backskin-customize .bc-field.is-modified .bc-dot-text { display: inline; }
    .backskin-customize .bc-hex { font-family: var(--bs-font-monospace, ui-monospace, monospace); font-size: 13px; padding: 6px 8px 6px 38px; text-align: left; text-transform: lowercase; }
    .backskin-customize .bc-hex.is-invalid { border-color: var(--bs-danger, #dc3545); }
    .backskin-customize .bc-reset {
        width: 32px; height: 32px; border: 0; border-radius: 8px; background: none;
        color: var(--bs-secondary-color, #6c757d); font-size: 17px; line-height: 1; cursor: pointer;
    }
    .backskin-customize .bc-reset:hover { background: var(--bs-tertiary-bg, #f1f3f5); color: var(--bs-emphasis-color, #212529); }
    .backskin-customize .bc-field:not(.is-modified) .bc-reset { opacity: .35; }
    .backskin-customize .bc-warn {
        grid-column: 1 / -1; font-size: 12.5px; padding: 7px 10px; border-radius: 8px;
        background: var(--bs-warning-bg-subtle, #fff3cd); color: var(--bs-warning-text-emphasis, #664d03);
    }
    .backskin-customize .bc-warn[hidden] { display: none; }
    .backskin-customize .bc-warn .bc-chip { display: inline-block; width: 11px; height: 11px; border-radius: 3px; margin: 0 4px -1px 2px; border: 1px solid rgba(0,0,0,.2); }
    .backskin-customize .bc-warn button { padding: 0 2px; border: 0; background: none; color: inherit; font-weight: 600; text-decoration: underline; cursor: pointer; }

    .backskin-customize .bc-branding {
        margin-top: 16px; padding: 12px 14px; border-radius: 10px; font-size: 13px;
        background: var(--bs-tertiary-bg, #f7f8fa); color: var(--bs-secondary-color, #4b5563);
    }
    .backskin-customize .bc-branding p { margin: 0; }
    .backskin-customize .bc-branding strong { color: var(--bs-emphasis-color, #212529); }
    .backskin-customize .bc-branding ul { margin: 6px 0; padding-left: 18px; }

    .backskin-customize .bc-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 18px; }
    .backskin-customize .bc-reset-all { margin-left: auto; color: var(--bs-danger, #b42318); text-decoration: none; padding-inline: 4px; }
    .backskin-customize .bc-reset-all:disabled { color: var(--bs-secondary-color, #6c757d); }

    .backskin-customize .bc-empty { padding: 28px 8px; text-align: center; color: var(--bs-secondary-color, #6c757d); }
    .backskin-customize .bc-empty i { font-size: 28px; display: block; margin-bottom: 8px; }
    .backskin-customize .bc-empty p { margin: 0 0 4px; }

    .backskin-customize .bc-preview { padding: 14px; min-width: 0; }
    .backskin-customize .bc-preview-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px; font-size: 13px; color: var(--bs-secondary-color, #6c757d); }
    .backskin-customize .bc-toggle { display: inline-flex; border: 1px solid var(--bs-border-color, #d6d9e0); border-radius: 8px; overflow: hidden; }
    .backskin-customize .bc-toggle button { border: 0; padding: 4px 12px; background: none; color: inherit; font-size: 13px; cursor: pointer; }
    .backskin-customize .bc-toggle button[aria-pressed="true"] { background: var(--bs-emphasis-color, #1d2433); color: var(--bs-body-bg, #fff); }
    .backskin-customize .bc-preview-note { font-size: 12.5px; margin: 0 0 10px; padding: 7px 10px; border-radius: 8px; background: var(--bs-info-bg-subtle, #e7f5fb); color: var(--bs-info-text-emphasis, #055160); }
    /* The dashboard is drawn at desktop width, then scaled down to the card (see customize.js). */
    .backskin-customize .bc-frame-wrap {
        position: relative; overflow: hidden; height: 560px;
        border: 1px solid var(--bs-border-color, #e5e7eb); border-radius: 10px; background: var(--bs-tertiary-bg, #f3f4f6);
    }
    .backskin-customize .bc-frame { display: block; width: 100%; height: 100%; border: 0; transform-origin: 0 0; }
    .backskin-customize .bc-frame-wrap.is-scaled .bc-frame { position: absolute; top: 0; left: 0; }

    .backskin-customize :is(.bc-swatch, .bc-reset, .bc-toggle button, .bc-warn button):focus-visible {
        outline: 2px solid var(--bs-primary, #3b6cf6); outline-offset: 2px;
    }

    @media (max-width: 480px) {
        .backskin-customize { padding: 16px; }
        .backskin-customize .bc-field { grid-template-columns: minmax(0, 1fr) 32px; }
        .backskin-customize .bc-color { grid-column: 1; }
        .backskin-customize .bc-reset { grid-row: 1; grid-column: 2; }
    }
</style>
