<?php
    use Backend\Models\BrandSetting;

    // Data comes from $backskinLayout (see the BackSkin theme docs); the parts of the page are the
    // _{{prefix}}_*.php partials of this folder. This file keeps the layout contract: do not remove
    // the head / footer / sidenav partials, the two events, #layout-canvas, #layout-body.layout-container
    // and the placeholders. Check it with: php artisan backskin:validate {{code}}
    $backskinLayout = $this->vars['backskinLayout'] ??= new LucasPalomba\Backskin\Classes\LayoutContext($this);
?>
<!DOCTYPE html>
<html lang="<?= App::getLocale() ?>" class="no-js <?= BrandSetting::isColorModeAuto() ? 'color-mode-auto' : '' ?>" data-bs-theme="<?= e(BrandSetting::getColorMode()) ?>">
    <head>
        <?= $this->makeLayoutPartial('head') ?>
        <?= $this->fireViewEvent('backend.layout.extendHead', ['default']) ?>
    </head>
    <body class="<?= $this->bodyClass ?> <?= $this->pageSize ? "has-page-size" : '' ?>">
        <div id="layout-canvas" class="{{prefix}}-shell">

            <?= $this->makeLayoutPartial('{{prefix}}_bar') ?>

            <?php if ($bannerAreaContent = Block::placeholder('banner-area')): ?>
                <div class="layout-banner-area" id="layout-banner-area"><?= $bannerAreaContent ?></div>
            <?php endif ?>

            <div class="secondary-nav" id="layout-sidenav-responsive">
                <?= $this->makeLayoutPartial('sidenav-responsive') ?>
            </div>

            <?php $flyoutContent = Block::placeholder('sidepanel-flyout') ?>

            <div class="{{prefix}}-work d-flex flyout-container"
                <?php if ($flyoutContent): ?>
                    data-control="flyout"
                    data-flyout-width="400"
                    data-flyout-toggle="#layout-sidenav"
                <?php endif ?>
            >
                <?php if ($flyoutContent): ?>
                    <div class="flyout-content"><?= $flyoutContent ?></div>
                <?php endif ?>

                <?= $this->makeLayoutPartial('sidenav') ?>

                <?php if ($sidePanelContent = Block::placeholder('sidepanel')): ?>
                    <div class="w-350 hide-on-small" id="layout-side-panel" data-control="layout-sidepanel">
                        <?= $sidePanelContent ?>
                    </div>
                <?php endif ?>

                <div id="layout-body" class="layout-container flex-grow-1 <?= $this->pageSize ? "mw-{$this->pageSize}" : '' ?>">
                    <div class="d-flex flex-column h-100">
                        <?= Block::placeholder('layout-top-row') ?>
                        <div class="flex-grow-1 position-relative">
                            <?= Block::placeholder('body') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?= $this->makeLayoutPartial('mainmenu_responsive') ?>
        <?= $this->makeLayoutPartial('footer') ?>
        <?= $this->fireViewEvent('backend.layout.extendFooter', ['default']) ?>
    </body>
</html>
