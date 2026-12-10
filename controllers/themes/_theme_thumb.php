<?php
    // $thumb: null for the standard October back-office, else a theme entry of prepareVars().
    $style = '';
    foreach (['ink', 'paper', 'accent'] as $name) {
        // Colors are validated as hex values by the controller.
        if (isset($thumb['colors'][$name])) {
            $style .= '--thumb-' . $name . ':' . $thumb['colors'][$name] . ';';
        }
    }
?>
<?php if ($thumb === null): ?>
    <span class="bs-thumb is-october" aria-hidden="true"><span>October</span></span>
<?php elseif ($thumb['preview']): ?>
    <span class="bs-thumb"><img src="<?= e($thumb['preview']) ?>" alt="" loading="lazy"></span>
<?php else: ?>
    <span class="bs-thumb" aria-hidden="true">
        <span class="backskin-thumb <?= isset($thumb['colors']['ink']) ? '' : 'is-standard' ?>" style="<?= e($style) ?>">
            <span class="thumb-rail"><i></i><i></i><i></i><i></i></span>
            <span class="thumb-main">
                <span class="thumb-bar"></span>
                <span class="thumb-card"><i></i><i></i><i></i><b></b></span>
            </span>
        </span>
    </span>
<?php endif ?>
