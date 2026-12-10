<?php
    // Page finder (Ctrl K) shared by the themes: every page the user can open, driven by
    // assets/js/palette.js. Themes call it with their class prefix so their CSS keeps matching:
    // makeLayoutPartial('backskin_palette', ['prefix' => 'nd']). A theme overrides it by shipping
    // its own layouts/_backskin_palette.php (theme paths come first in the layout path chain).
    $ctx = $backskinLayout ?? ($this->vars['backskinLayout'] ??= new LucasPalomba\Backskin\Classes\LayoutContext($this));
    // The prefix ends up in class names and selectors: anything else than a plain code falls back.
    $px = preg_match('/^[a-z][a-z0-9]{0,15}$/', (string) ($prefix ?? '')) ? $prefix : 'backskin';
?>
<div class="<?= $px ?>-palette" data-backskin-palette data-prefix="<?= $px ?>" hidden>
    <div class="<?= $px ?>-palette-box" role="dialog" aria-modal="true" aria-label="<?= e(__('lucaspalomba.backskin::lang.ui.search_menu')) ?>">
        <div class="<?= $px ?>-palette-field">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" data-backskin-palette-input autocomplete="off" role="combobox" aria-expanded="true" aria-controls="<?= $px ?>-palette-list"
                placeholder="<?= e(__('lucaspalomba.backskin::lang.ui.search_placeholder')) ?>"
                aria-label="<?= e(__('lucaspalomba.backskin::lang.ui.search_menu')) ?>">
            <kbd>Esc</kbd>
        </div>
        <ul class="<?= $px ?>-palette-list" id="<?= $px ?>-palette-list" role="listbox">
            <?php foreach ($ctx->menu() as $entry): $main = $entry->item ?>
                <?php if (!$entry->dropdown): ?>
                    <li role="option" data-backskin-entry>
                        <a href="<?= e($main->url) ?>"><?= $ctx->icon($main, $px . '-icon') ?><span class="<?= $px ?>-entry-label"><?= e(__($main->label)) ?></span></a>
                    </li>
                <?php endif ?>
                <?php // The items of a section driven by its own script (Builder) only work on its page. ?>
                <?php foreach ($ctx->isScripted($entry) ? [] : $entry->links as $sub): ?>
                    <li role="option" data-backskin-entry>
                        <a href="<?= e($sub->url) ?>"><?= $ctx->icon($sub->icon || $sub->iconSvg ? $sub : $main, $px . '-icon') ?><span class="<?= $px ?>-entry-label"><?= e(__($sub->label)) ?></span><span class="<?= $px ?>-entry-group"><?= e(__($main->label)) ?></span></a>
                    </li>
                <?php endforeach ?>
            <?php endforeach ?>
            <?php // Entries added by plugins (registerBackskinPalette, backskin.palette.extendItems), already checked. ?>
            <?php foreach ($ctx->paletteItems() as $item): ?>
                <li role="option" data-backskin-entry<?php if ($item->keywords !== ''): ?> data-keywords="<?= e($item->keywords) ?>"<?php endif ?>>
                    <a href="<?= e($item->url) ?>"><?= $ctx->icon($item, $px . '-icon') ?><span class="<?= $px ?>-entry-label"><?= e($item->label) ?></span><?php if ($item->group !== ''): ?><span class="<?= $px ?>-entry-group"><?= e($item->group) ?></span><?php endif ?><?php if ($item->shortcut): ?><kbd class="backskin-entry-kbd <?= $px ?>-entry-kbd" data-backskin-shortcut="<?= e($item->shortcut) ?>"><?= e(ucwords($item->shortcut, '+')) ?></kbd><?php endif ?></a>
                </li>
            <?php endforeach ?>
            <?php foreach ($ctx->settingsLinks() as $category => $items): ?>
                <?php foreach ($items as $item): ?>
                    <li role="option" data-backskin-entry>
                        <a href="<?= e($item->url) ?>"><?= $ctx->icon($item, $px . '-icon') ?><span class="<?= $px ?>-entry-label"><?= e(__($item->label)) ?></span><span class="<?= $px ?>-entry-group"><?= e(__('lucaspalomba.backskin::lang.ui.settings')) ?> · <?= e(__($category)) ?></span></a>
                    </li>
                <?php endforeach ?>
            <?php endforeach ?>
            <?php foreach ($ctx->accountLinks() as $item): ?>
                <li role="option" data-backskin-entry>
                    <a href="<?= e($item->url) ?>"><?= $ctx->icon($item, $px . '-icon') ?><span class="<?= $px ?>-entry-label"><?= e(__($item->label)) ?></span><span class="<?= $px ?>-entry-group"><?= e(__('lucaspalomba.backskin::lang.ui.account')) ?></span></a>
                </li>
            <?php endforeach ?>
        </ul>
        <p class="<?= $px ?>-palette-empty" data-backskin-palette-empty hidden><?= e(__('lucaspalomba.backskin::lang.ui.no_result')) ?></p>
        <div class="<?= $px ?>-palette-foot"><?= e(__('lucaspalomba.backskin::lang.ui.shortcuts')) ?></div>
    </div>
</div>
