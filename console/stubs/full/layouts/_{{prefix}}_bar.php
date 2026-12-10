<?php $ctx = $backskinLayout ?>
<?php /* Top bar: brand, the main menu from October's navigation, the account. */ ?>
<header class="{{prefix}}-bar">
    <a class="{{prefix}}-brand" href="<?= Backend::url() ?>">
        <?php if ($ctx->navLogo()): ?>
            <img src="<?= e($ctx->navLogo()) ?>" alt="<?= e($ctx->appName()) ?>" height="28">
        <?php else: ?>
            <?= e($ctx->appName()) ?>
        <?php endif ?>
    </a>

    <nav class="{{prefix}}-nav" aria-label="<?= e(__('lucaspalomba.backskin::lang.ui.navigation')) ?>">
        <ul>
            <?php foreach ($ctx->menu() as $entry): $main = $entry->item ?>
                <li class="<?= $entry->active ? 'is-active' : '' ?>" <?= $main->itemAttributes() ?>>
                    <a href="<?= $main->url ?>" <?= $main->linkAttributes() ?> <?= $entry->active ? 'aria-current="page"' : '' ?>>
                        <?= $ctx->icon($main, '{{prefix}}-icon') ?>
                        <span><?= e(__($main->label)) ?></span>
                        <span class="counter <?= !$main->counter ? 'empty' : '' ?>" data-menu-id="<?= e($main->code) ?>"><?= e($main->counter) ?></span>
                    </a>
                </li>
            <?php endforeach ?>
        </ul>
    </nav>

    <div class="{{prefix}}-account">
        <?php foreach ($ctx->accountLinks() as $item): ?>
            <a href="<?= $item->url ?>" <?= $item->linkAttributes() ?>><?= $ctx->icon($item, '{{prefix}}-icon', ' nav-icon') ?><span class="nav-label"><?= e(__($item->label)) ?></span></a>
        <?php endforeach ?>
        <img src="<?= e($this->user->getAvatarThumb(64, ['mode' => 'cover', 'extension' => 'png'])) ?>" alt="" width="32" height="32">
        <a href="<?= Backend::url('backend/auth/signout') ?>"><?= e(trans('backend::lang.account.sign_out')) ?></a>
    </div>
</header>
