<?php
    $standard = [
        'code' => '',
        'name' => __('lucaspalomba.backskin::lang.site.standard'),
        'author' => 'October CMS',
        'description' => __('lucaspalomba.backskin::lang.themes.standard_description'),
        'meta' => [],
        'preview' => null,
        'colors' => [],
        'usedBy' => $standardUsedBy,
    ];
    // The theme worn by the site being edited comes first, then Standard, then the others.
    $activeCode = isset($editCode) && $editCode !== '' && isset($themes[$editCode]) ? (string) $editCode : null;
    $ordered = $activeCode !== null ? [$activeCode => $themes[$activeCode]] + $themes : $themes;
    $standardShown = false;
?>
<?php foreach ($ordered as $code => $theme): ?>
    <?php if ((string) $code !== $activeCode && !$standardShown): $standardShown = true ?>
        <?= $this->makePartial('theme_list_item', ['item' => $standard]) ?>
    <?php endif ?>
    <?php
        $meta = [$theme['kind'] === 'declarative'
            ? __('lucaspalomba.backskin::lang.themes.kind_declarative')
            : __('lucaspalomba.backskin::lang.themes.kind_full')];
        if ($theme['parent']) {
            $meta[] = __('lucaspalomba.backskin::lang.themes.based_on', ['name' => $theme['parent']]);
        }
        if ($theme['version'] !== '') {
            $meta[] = __('lucaspalomba.backskin::lang.themes.version', ['version' => $theme['version']]);
        }
    ?>
    <?= $this->makePartial('theme_list_item', ['item' => $theme + ['meta' => $meta]]) ?>
<?php endforeach ?>
<?php if (!$standardShown): ?>
    <?= $this->makePartial('theme_list_item', ['item' => $standard]) ?>
<?php endif ?>

<?php if ($errors): ?>
    <div class="d-flex theme-item theme-item-links backskin-errors-heading" data-backskin-search-heading>
        <div class="theme-thumbnail"></div>
        <div class="theme-description">
            <h4><?= __('lucaspalomba.backskin::lang.themes.errors') ?></h4>
            <p class="text-muted"><?= __('lucaspalomba.backskin::lang.themes.errors_comment') ?></p>
        </div>
    </div>
    <?php foreach ($errors as $code => $message): ?>
        <div class="d-flex theme-item backskin-theme-error" data-backskin-search="<?= e($code . ' ' . $message) ?>">
            <div class="theme-thumbnail">
                <div class="thumbnail-container">
                    <div class="backskin-thumb is-broken" aria-hidden="true"><i class="icon-warning"></i></div>
                </div>
            </div>
            <div class="theme-description">
                <h3><?= e($code) ?></h3>
                <p class="description"><?= e($message) ?></p>
            </div>
        </div>
    <?php endforeach ?>
<?php endif ?>
