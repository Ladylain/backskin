<?php
    $code = (string) $item['code'];
    $isActive = $editCode !== null && $editCode === $code;
    $colors = $item['colors'];
    $style = '';
    foreach (['ink', 'paper', 'accent'] as $name) {
        // Colors are validated as hex values by the controller.
        if (isset($colors[$name])) {
            $style .= '--thumb-' . $name . ':' . $colors[$name] . ';';
        }
    }
?>
<div class="d-flex theme-item <?= $isActive ? 'active' : '' ?>" data-theme-code="<?= e($code) ?>"
    data-backskin-search="<?= e(implode(' ', [$item['name'], $item['author'], $item['description']])) ?>">
    <div class="theme-thumbnail">
        <div class="thumbnail-container">
            <?php if ($item['preview']): ?>
                <img src="<?= e($item['preview']) ?>" alt="" />
            <?php else: ?>
                <div class="backskin-thumb <?= isset($colors['ink']) ? '' : 'is-standard' ?>" style="<?= e($style) ?>" aria-hidden="true">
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
        <h3><?= e($item['name']) ?></h3>
        <?php if ($item['author'] !== ''): ?>
            <p class="author"><?= __('lucaspalomba.backskin::lang.themes.by_author', ['name' => e($item['author'])]) ?></p>
        <?php endif ?>
        <?php if ($item['description'] !== ''): ?>
            <p class="description"><?= e($item['description']) ?></p>
        <?php endif ?>
        <?php if ($item['meta']): ?>
            <p class="backskin-meta"><?= e(implode(' · ', $item['meta'])) ?></p>
        <?php endif ?>

        <?php if (!empty($item['incompatible'])): ?>
            <p class="backskin-warning" role="status"><?= e($item['incompatible']) ?></p>
        <?php elseif (!empty($item['broken'])): ?>
            <p class="backskin-warning" role="status"><?= __('lucaspalomba.backskin::lang.themes.broken') ?></p>
        <?php endif ?>

        <p class="backskin-used-by">
            <?php if ($item['usedBy']): ?>
                <span class="backskin-used-label"><?= __('lucaspalomba.backskin::lang.themes.used_by_label') ?></span>
                <?php foreach ($item['usedBy'] as $siteName): ?>
                    <span class="backskin-site-badge"><?= e($siteName) ?></span>
                <?php endforeach ?>
            <?php else: ?>
                <span class="backskin-used-label"><?= __('lucaspalomba.backskin::lang.themes.unused') ?></span>
            <?php endif ?>
        </p>

        <?php if (!empty($item['hasColors'])): ?>
            <p class="backskin-customize-link">
                <a href="<?= e($item['customizeUrl']) ?>"><?= __('lucaspalomba.backskin::lang.customize.link') ?> <span aria-hidden="true">→</span></a>
            </p>
        <?php endif ?>

        <?php if ($editSite): ?>
            <div class="controls">
                <?php if (!empty($item['incompatible'])): ?>
                    <?php // Not activatable: no button. ?>
                <?php elseif ($isActive): ?>
                    <?= Ui::button(
                        label: __('lucaspalomba.backskin::lang.themes.active_for', ['site' => $editSite->name]),
                        icon: 'icon-star',
                        secondary: true,
                        disabled: true
                    ) ?>
                <?php else: ?>
                    <?= Ui::ajaxButton(
                        label: __('lucaspalomba.backskin::lang.themes.use_for', ['site' => $editSite->name]),
                        handler: 'onUseTheme',
                        icon: 'icon-check',
                        primary: true,
                        requestData: ['theme' => $code, 'site_id' => $editSite->id],
                        dataStripeLoadIndicator: true
                    ) ?>
                <?php endif ?>
            </div>
        <?php endif ?>
    </div>
</div>
