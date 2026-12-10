<?php if ($safeMode): ?>
    <div class="callout callout-warning no-subheader backskin-safe-mode">
        <div class="content"><p><?= __('lucaspalomba.backskin::lang.themes.safe_mode') ?></p></div>
    </div>
<?php endif ?>

<div class="backskin-themes-intro">
    <p>
        <?php if ($editSite): ?>
            <?= __('lucaspalomba.backskin::lang.themes.edit_site_intro', ['site' => '<strong>' . e($editSite->name) . '</strong>']) ?>
        <?php endif ?>
        <?php if (count($sites) > 1): ?>
            <?= __('lucaspalomba.backskin::lang.themes.other_sites_intro') ?>
        <?php endif ?>
    </p>
    <div class="backskin-themes-actions">
    <a href="<?= Backend::url('lucaspalomba/backskin/themes/docs') ?>" class="btn btn-secondary">
        <i class="icon-book"></i> <?= __('lucaspalomba.backskin::lang.docs.link') ?>
    </a>
    <?php if (count($sites) > 1): ?>
        <?= Ui::popupButton(
            label: __('lucaspalomba.backskin::lang.themes.by_site'),
            handler: 'onLoadSitesForm',
            icon: 'icon-sitemap',
            secondary: true,
            dataSize: 'large'
        ) ?>
    <?php endif ?>
    </div>
</div>

<?php // Applies to every site wearing the standard skin; the finder never shows in safe mode. ?>
<?= Form::open(['class' => 'backskin-standard-palette', 'onsubmit' => 'return false']) ?>
    <div class="form-check form-switch">
        <input type="hidden" name="standard_palette" value="0">
        <input class="form-check-input" type="checkbox" role="switch" id="backskin-standard-palette-switch" name="standard_palette" value="1"
            <?= $standardPalette ? 'checked' : '' ?> data-request="onSetStandardPalette">
        <label class="form-check-label" for="backskin-standard-palette-switch"><?= e(__('lucaspalomba.backskin::lang.standard_palette.label')) ?></label>
    </div>
    <p class="help-block"><?= e(__('lucaspalomba.backskin::lang.standard_palette.comment')) ?></p>
<?= Form::close() ?>

<?php // Filters both lists in the browser; outside any form, so Enter never sends a request. ?>
<div class="backskin-theme-search" role="search">
    <label class="visually-hidden" for="backskin-theme-search"><?= e(__('lucaspalomba.backskin::lang.themes.search_label')) ?></label>
    <div class="backskin-theme-search-field">
        <i class="icon-search" aria-hidden="true"></i>
        <input type="search" id="backskin-theme-search" class="form-control" autocomplete="off" spellcheck="false"
            placeholder="<?= e(__('lucaspalomba.backskin::lang.themes.search_placeholder')) ?>"
            aria-describedby="backskin-theme-search-status"
            data-backskin-theme-search
            data-count-one="<?= e(__('lucaspalomba.backskin::lang.themes.search_count_one')) ?>"
            data-count-many="<?= e(__('lucaspalomba.backskin::lang.themes.search_count_many')) ?>">
    </div>
    <p class="backskin-theme-search-status" id="backskin-theme-search-status" role="status" aria-live="polite"></p>
</div>
<p class="backskin-theme-search-empty" data-backskin-search-empty hidden><?= e(__('lucaspalomba.backskin::lang.themes.search_empty')) ?></p>

<?= Form::open(['onsubmit' => 'return false']) ?>
    <div class="theme-selector-layout backskin-theme-list" id="theme-list">
        <?= $this->makePartial('theme_list') ?>
    </div>
<?= Form::close() ?>

<?php if ($catalog): ?>
    <section class="backskin-catalog" aria-labelledby="backskin-catalog-title" data-backskin-search-section>
        <div class="backskin-catalog-heading">
            <h3 id="backskin-catalog-title"><?= e(__('lucaspalomba.backskin::lang.catalog.title')) ?></h3>
            <p><?= e(__('lucaspalomba.backskin::lang.catalog.comment')) ?></p>
        </div>
        <?php // Same cards as the installed themes, with a link to the Marketplace instead of the activation button. ?>
        <div class="theme-selector-layout backskin-theme-list backskin-catalog-list">
            <?php foreach ($catalog as $entry): ?>
                <div class="d-flex theme-item backskin-catalog-item" data-theme-code="<?= e($entry['code']) ?>"
                    data-backskin-search="<?= e(implode(' ', [$entry['name'], $entry['author'], $entry['plugin'], $entry['description']])) ?>">
                    <div class="theme-thumbnail">
                        <div class="thumbnail-container">
                            <?php if ($entry['preview']): ?>
                                <img src="<?= e($entry['preview']) ?>" alt="" loading="lazy" />
                            <?php else: ?>
                                <?php // The accent is checked as a hex colour by ThemeCatalog. ?>
                                <div class="backskin-thumb" style="<?= $entry['accent'] ? e('--thumb-accent:' . $entry['accent']) : '' ?>" aria-hidden="true">
                                    <span class="thumb-rail"><i></i><i></i><i></i><i></i></span>
                                    <span class="thumb-main">
                                        <span class="thumb-bar"></span>
                                        <span class="thumb-card"><i></i><i></i><i></i><b></b></span>
                                    </span>
                                </div>
                            <?php endif ?>
                        </div>
                    </div>
                    <div class="theme-description">
                        <h3><?= e($entry['name']) ?></h3>
                        <?php if ($entry['author'] !== ''): ?>
                            <p class="author"><?= __('lucaspalomba.backskin::lang.themes.by_author', ['name' => e($entry['author'])]) ?></p>
                        <?php endif ?>
                        <?php if ($entry['description'] !== ''): ?>
                            <p class="description"><?= e($entry['description']) ?></p>
                        <?php endif ?>
                        <?php if ($entry['plugin'] !== ''): ?>
                            <p class="backskin-meta"><?= e(__('lucaspalomba.backskin::lang.catalog.plugin', ['plugin' => $entry['plugin']])) ?></p>
                        <?php endif ?>
                        <div class="controls">
                            <?php if ($entry['url']): ?>
                                <a href="<?= e($entry['url']) ?>" class="btn btn-primary" target="_blank" rel="noopener noreferrer"
                                    aria-label="<?= e(__('lucaspalomba.backskin::lang.catalog.view_named', ['name' => $entry['name']])) ?>">
                                    <i class="icon-external-link" aria-hidden="true"></i> <?= e(__('lucaspalomba.backskin::lang.catalog.view')) ?>
                                </a>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary" disabled><?= e(__('lucaspalomba.backskin::lang.catalog.soon')) ?></button>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </section>
<?php endif ?>

<?= $this->makePartial('styles') ?>
