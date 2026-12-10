<div class="backskin-docs-bar">
    <a href="<?= Backend::url('lucaspalomba/backskin/themes') ?>" class="btn btn-secondary">
        <i class="icon-arrow-left"></i> <?= __('lucaspalomba.backskin::lang.docs.back') ?>
    </a>
</div>

<div class="backskin-docs">
    <?= $html /* Shipped with the plugin, not user input. */ ?>
</div>

<style>
    .backskin-docs-bar { padding: 20px 24px 0; }
    .backskin-docs { max-width: 860px; padding: 8px 24px 48px; line-height: 1.6; }
    .backskin-docs h1 { font-size: 28px; margin: 16px 0 12px; }
    .backskin-docs h2 { font-size: 21px; margin: 36px 0 12px; padding-top: 16px; border-top: 1px solid var(--bs-border-color, #e5e7eb); }
    .backskin-docs h3 { font-size: 17px; margin: 24px 0 8px; }
    .backskin-docs pre { padding: 14px 16px; border-radius: 8px; background: var(--bs-tertiary-bg, #f6f8fa); overflow-x: auto; font-size: 13px; }
    .backskin-docs :not(pre) > code { padding: 1px 5px; border-radius: 4px; background: var(--bs-tertiary-bg, #f6f8fa); font-size: .9em; }
    .backskin-docs table { border-collapse: collapse; margin: 12px 0; }
    .backskin-docs th, .backskin-docs td { padding: 8px 12px; border: 1px solid var(--bs-border-color, #e5e7eb); vertical-align: top; }
    .backskin-docs ul { padding-left: 22px; }
</style>
