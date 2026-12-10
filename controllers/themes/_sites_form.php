<?php
    $registry = \LucasPalomba\Backskin\Classes\ThemeRegistry::instance();
    $choices = array_filter($themes, fn($theme) => empty($theme['incompatible']));
    $customizeUrl = Backend::url('lucaspalomba/backskin/themes/customize');
?>
<?= Form::ajax('onSave', ['data-popup-load-indicator' => true, 'class' => 'backskin-sites-popup']) ?>
    <div class="modal-header">
        <div>
            <h4 class="modal-title"><?= __('lucaspalomba.backskin::lang.themes.popup_title') ?></h4>
            <p class="bs-intro"><?= __('lucaspalomba.backskin::lang.themes.popup_comment') ?></p>
        </div>
        <button type="button" class="btn-close" data-dismiss="popup"></button>
    </div>
    <div class="modal-body">
        <?php foreach ($sites as $site): ?>
            <?php
                $currentCode = $registry->find(\LucasPalomba\Backskin\Classes\SiteThemes::theme($site)) ? (string) \LucasPalomba\Backskin\Classes\SiteThemes::theme($site) : '';
                $current = $currentCode !== '' ? ($themes[$currentCode] ?? null) : null;
                $currentTheme = $currentCode !== '' ? $registry->find($currentCode) : null;
                $customised = $currentTheme && \LucasPalomba\Backskin\Classes\ThemeColors::isCustomised($site, $currentTheme);
                $groupId = 'backskin-site-' . $site->id;
            ?>
            <div class="bs-site" data-bs-site>
                <div class="bs-current">
                    <?= $this->makePartial('theme_thumb', ['thumb' => $current]) ?>
                </div>
                <div class="bs-site-body">
                    <div class="bs-site-name">
                        <strong id="<?= $groupId ?>-name"><?= e($site->name) ?></strong>
                        <?php if ($site->is_primary): ?>
                            <span class="bs-chip"><?= __('lucaspalomba.backskin::lang.themes.chip_primary') ?></span>
                        <?php endif ?>
                        <?php if (!$site->is_enabled): ?>
                            <span class="bs-chip is-off"><?= __('lucaspalomba.backskin::lang.themes.chip_disabled') ?></span>
                        <?php endif ?>
                    </div>
                    <p class="bs-meta">
                        <?= e(__('lucaspalomba.backskin::lang.themes.current_theme', [
                            'theme' => $current ? $current['name'] : __('lucaspalomba.backskin::lang.site.standard'),
                        ])) ?>
                        <?php if ($current && $current['hasColors']): ?>
                            · <?= $customised
                                ? __('lucaspalomba.backskin::lang.themes.colors_custom')
                                : __('lucaspalomba.backskin::lang.themes.colors_theme') ?>
                        <?php endif ?>
                    </p>

                    <div class="bs-picker" role="radiogroup" aria-label="<?= e(__('lucaspalomba.backskin::lang.themes.choose_for', ['site' => $site->name])) ?>">
                        <label class="bs-opt">
                            <input type="radio" class="bs-radio" name="site_themes[<?= $site->id ?>]" value="" <?= $currentCode === '' ? 'checked' : '' ?>>
                            <span class="bs-opt-thumb"><?= $this->makePartial('theme_thumb', ['thumb' => null]) ?></span>
                            <span class="bs-opt-name"><?= __('lucaspalomba.backskin::lang.site.standard') ?></span>
                        </label>
                        <?php foreach ($choices as $code => $theme): ?>
                            <label class="bs-opt">
                                <input type="radio" class="bs-radio" name="site_themes[<?= $site->id ?>]" value="<?= e($code) ?>" <?= $currentCode === (string) $code ? 'checked' : '' ?>>
                                <span class="bs-opt-thumb"><?= $this->makePartial('theme_thumb', ['thumb' => $theme]) ?></span>
                                <span class="bs-opt-name"><?= e($theme['name']) ?></span>
                            </label>
                        <?php endforeach ?>
                    </div>

                    <?php foreach ($choices as $code => $theme): ?>
                        <?php if (!$theme['hasColors']) continue; ?>
                        <?php $themeObject = $registry->find($code); ?>
                        <p class="bs-actions" data-bs-actions="<?= e($code) ?>" <?= $currentCode === (string) $code ? '' : 'hidden' ?>>
                            <a href="<?= e($customizeUrl . '?' . http_build_query(['site' => $site->id, 'theme' => $code])) ?>">
                                <?= __('lucaspalomba.backskin::lang.customize.link') ?> <span aria-hidden="true">→</span>
                            </a>
                            <?php if ($themeObject && \LucasPalomba\Backskin\Classes\ThemeColors::isCustomised($site, $themeObject)): ?>
                                <span class="bs-badge"><?= __('lucaspalomba.backskin::lang.customize.customised') ?></span>
                            <?php endif ?>
                        </p>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <div class="modal-footer bs-footer">
        <p class="bs-note">
            <?= __('lucaspalomba.backskin::lang.themes.branding_note') ?>
            <?php if ($brandingUrl): ?>
                <a href="<?= e($brandingUrl) ?>"><?= __('lucaspalomba.backskin::lang.themes.branding_name') ?> <span aria-hidden="true">↗</span></a>
            <?php else: ?>
                <?= __('lucaspalomba.backskin::lang.themes.branding_name') ?>
            <?php endif ?>
        </p>
        <div class="bs-buttons">
            <?= Ui::button(
                label: __('backend::lang.form.cancel'),
                secondary: true,
                dataDismiss: 'popup'
            ) ?>
            <?= Ui::ajaxButton(
                label: __('backend::lang.form.save'),
                handler: 'onSave',
                primary: true,
                dataPopupLoadIndicator: true
            ) ?>
        </div>
    </div>
<?= Form::close() ?>
