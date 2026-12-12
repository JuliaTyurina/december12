<?php $slider = config('slider'); ?>
<div class="slider" data-slider data-interval="<?= (int) $slider['interval'] ?>">
    <div class="slider__track" data-slider-track>
        <?php foreach ($slider['images'] as $i => $img): ?>
            <img class="slider__slide" src="images/slider/<?= e($img) ?>" alt="Слайд <?= $i + 1 ?>">
        <?php endforeach ?>
    </div>
    <button class="slider__btn slider__btn--prev" type="button" data-slider-prev aria-label="Назад"><?= icon('chevron-left') ?></button>
    <button class="slider__btn slider__btn--next" type="button" data-slider-next aria-label="Вперед"><?= icon('chevron-right') ?></button>
</div>
