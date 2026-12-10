<?php Block::put('breadcrumb') ?>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= Backend::url('lucaspalomba/backskin/themes') ?>"><?= __('lucaspalomba.backskin::lang.themes.title') ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= __('lucaspalomba.backskin::lang.customize.breadcrumb') ?></li>
    </ol>
<?php Block::endPut() ?>

<?php
    $indexUrl = Backend::url('lucaspalomba/backskin/themes');
    $selfUrl = Backend::url('lucaspalomba/backskin/themes/customize');
    $textStrings = [
        'themeDefault' => __('lucaspalomba.backskin::lang.customize.theme_default'),
        'themeDefaultWas' => __('lucaspalomba.backskin::lang.customize.theme_default_was'),
        'contrastLow' => __('lucaspalomba.backskin::lang.customize.contrast_low'),
        'contrastSuggest' => __('lucaspalomba.backskin::lang.customize.contrast_suggest'),
        'contrastUse' => __('lucaspalomba.backskin::lang.customize.contrast_use'),
    ];
?>

<div class="backskin-customize" data-backskin-customize data-strings="<?= e(json_encode($textStrings)) ?>">
    <?php if ($safeMode): ?>
        <div class="callout callout-warning no-subheader bc-callout">
            <div class="content"><p><?= __('lucaspalomba.backskin::lang.themes.safe_mode') ?></p></div>
        </div>
    <?php endif ?>
    <?php if ($notice): ?>
        <div class="callout callout-warning no-subheader bc-callout" role="alert">
            <div class="content"><p><?= e($notice) ?></p></div>
        </div>
    <?php endif ?>

    <div class="bc-grid">
        <section class="bc-card bc-form">
            <form method="get" action="<?= e($selfUrl) ?>" class="bc-scope" data-bc-scope>
                <div class="bc-scope-field">
                    <label class="form-label" for="bc-site"><?= __('lucaspalomba.backskin::lang.customize.site') ?></label>
                    <select class="form-select" id="bc-site" name="site">
                        <?php foreach ($sites as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $site && $site->id === $item->id ? 'selected' : '' ?>><?= e($item->name) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="bc-scope-field">
                    <label class="form-label" for="bc-theme"><?= __('lucaspalomba.backskin::lang.customize.theme') ?></label>
                    <select class="form-select" id="bc-theme" name="theme">
                        <?php foreach ($themes as $code => $item): ?>
                            <option value="<?= e($code) ?>" <?= $theme && $theme->code === $code ? 'selected' : '' ?>><?= e($item->name()) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary bc-scope-submit"><?= __('lucaspalomba.backskin::lang.customize.show') ?></button>
            </form>

            <?php if (!$theme): ?>
                <div class="bc-empty">
                    <i class="icon-paint-brush" aria-hidden="true"></i>
                    <p><strong><?= __('lucaspalomba.backskin::lang.customize.no_theme') ?></strong></p>
                </div>
            <?php elseif (!$fields): ?>
                <div class="bc-empty">
                    <i class="icon-paint-brush" aria-hidden="true"></i>
                    <p><strong><?= __('lucaspalomba.backskin::lang.customize.no_colors') ?></strong></p>
                    <p><?= __('lucaspalomba.backskin::lang.customize.no_colors_comment') ?></p>
                </div>
            <?php else: ?>
                <?= Form::ajax('onSaveColors', ['class' => 'bc-colors', 'data-bc-colors' => true]) ?>
                    <input type="hidden" name="site_id" value="<?= (int) $site->id ?>">
                    <input type="hidden" name="theme" value="<?= e($theme->code) ?>">

                    <h3 class="bc-heading"><?= __('lucaspalomba.backskin::lang.customize.colors') ?></h3>

                    <?php $group = null ?>
                    <?php foreach ($fields as $name => $field): ?>
                        <?php if (($field['group'] ?? null) !== $group): $group = $field['group'] ?>
                            <!-- Colours declared by a plugin, under that plugin's name. -->
                            <h3 class="bc-heading bc-heading-group"><?= e($group) ?></h3>
                        <?php endif ?>
                        <?php
                            $id = 'bc-color-' . $name;
                            $modified = $field['value'] !== $field['default'];
                        ?>
                        <div class="bc-field <?= $modified ? 'is-modified' : '' ?>"
                            data-bc-field
                            data-name="<?= e($name) ?>"
                            data-default="<?= e($field['default']) ?>"
                            <?php if ($field['contrast']): ?>data-contrast="<?= e($field['contrast']) ?>"<?php endif ?>>
                            <div class="bc-label">
                                <label for="<?= e($id) ?>">
                                    <?= e($field['label']) ?><span class="bc-dot" aria-hidden="true"></span><span class="visually-hidden bc-dot-text"> (<?= __('lucaspalomba.backskin::lang.customize.modified') ?>)</span>
                                </label>
                                <small class="bc-help" data-bc-help>
                                    <?= e($modified
                                        ? __('lucaspalomba.backskin::lang.customize.theme_default_was', ['color' => $field['default']])
                                        : __('lucaspalomba.backskin::lang.customize.theme_default')) ?>
                                </small>
                            </div>
                            <!-- One control: the swatch inside the hex field opens the colour picker. -->
                            <div class="bc-color">
                                <input type="color" class="bc-swatch" value="<?= e($field['value']) ?>"
                                    aria-label="<?= e(__('lucaspalomba.backskin::lang.customize.pick', ['label' => $field['label']])) ?>"
                                    data-bc-swatch>
                                <input type="text" class="form-control bc-hex" id="<?= e($id) ?>"
                                    name="colors[<?= e($name) ?>]" value="<?= e($field['value']) ?>"
                                    maxlength="7" spellcheck="false" autocomplete="off"
                                    aria-describedby="<?= e($id) ?>-warn"
                                    data-bc-hex>
                            </div>
                            <button type="button" class="bc-reset" data-bc-reset
                                title="<?= e(__('lucaspalomba.backskin::lang.customize.reset_one', ['color' => $field['default']])) ?>"
                                aria-label="<?= e(__('lucaspalomba.backskin::lang.customize.reset_one', ['color' => $field['default']])) ?>">
                                <span aria-hidden="true">↺</span>
                            </button>
                            <div class="bc-warn" id="<?= e($id) ?>-warn" role="status" data-bc-warn hidden></div>
                        </div>
                    <?php endforeach ?>

                    <div class="bc-branding">
                        <p><strong><?= __('lucaspalomba.backskin::lang.customize.branding_title') ?></strong> · <?= __('lucaspalomba.backskin::lang.customize.branding_intro') ?></p>
                        <ul>
                            <li><?= __('lucaspalomba.backskin::lang.customize.branding_logo') ?></li>
                            <li><?= __('lucaspalomba.backskin::lang.customize.branding_login') ?></li>
                            <li><?= __('lucaspalomba.backskin::lang.customize.branding_mode') ?></li>
                        </ul>
                        <?php if ($brandingUrl): ?>
                            <a href="<?= e($brandingUrl) ?>"><?= __('lucaspalomba.backskin::lang.customize.branding_open') ?> <span aria-hidden="true">↗</span></a>
                        <?php endif ?>
                    </div>

                    <div class="bc-bar">
                        <button type="submit" class="btn btn-primary" data-attach-loading><?= __('backend::lang.form.save') ?></button>
                        <a href="<?= e($indexUrl) ?>" class="btn btn-secondary"><?= __('backend::lang.form.cancel') ?></a>
                        <button type="button" class="btn btn-link bc-reset-all"
                            data-request="onResetColors"
                            data-request-confirm="<?= e(__('lucaspalomba.backskin::lang.customize.reset_confirm')) ?>"
                            <?= $customised ? '' : 'disabled' ?>>
                            <?= __('lucaspalomba.backskin::lang.customize.reset_all') ?>
                        </button>
                    </div>
                <?= Form::close() ?>
            <?php endif ?>
        </section>

        <?php if ($previewUrl): ?>
            <section class="bc-card bc-preview">
                <div class="bc-preview-head">
                    <span><?= __('lucaspalomba.backskin::lang.customize.preview') ?></span>
                    <span class="bc-toggle" role="group" aria-label="<?= e(__('lucaspalomba.backskin::lang.customize.mode')) ?>">
                        <button type="button" data-bc-mode="light" aria-pressed="false"><?= __('lucaspalomba.backskin::lang.customize.light') ?></button>
                        <button type="button" data-bc-mode="dark" aria-pressed="false"><?= __('lucaspalomba.backskin::lang.customize.dark') ?></button>
                    </span>
                </div>
                <?php if ($theme && !$isCurrent): ?>
                    <?php $current = \LucasPalomba\Backskin\Classes\ThemeRegistry::instance()->find(\LucasPalomba\Backskin\Classes\SiteThemes::theme($site)); ?>
                    <p class="bc-preview-note" role="note"><?= e(__('lucaspalomba.backskin::lang.customize.preview_other', [
                        'site' => $site->name,
                        'current' => $current ? $current->name() : __('lucaspalomba.backskin::lang.site.standard'),
                        'theme' => $theme->name(),
                    ])) ?></p>
                <?php endif ?>
                <div class="bc-frame-wrap" data-bc-frame-wrap>
                    <iframe class="bc-frame" src="<?= e($previewUrl) ?>" data-bc-frame
                        <?= $theme && $isCurrent ? 'data-live="1"' : '' ?>
                        title="<?= e(__('lucaspalomba.backskin::lang.customize.preview_frame', ['site' => $site->name])) ?>"></iframe>
                </div>
            </section>
        <?php endif ?>
    </div>
</div>

<?= $this->makePartial('customize_styles') ?>
