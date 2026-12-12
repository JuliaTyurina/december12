<?php
require __DIR__ . '/includes/init.php';
$title = 'Главная';
$user = Auth::user();
$texts = config('texts');

// Лента
$cards = config('ribbon') === 'photo' ? config('slider')['images'] : array_fill(0, 6, null);

$list = current(array_filter(config('request_fields'), fn($f) => $f['name'] === 'category_id')) ?: null;
$items = !empty($list['columns'])
    ? Database::get()->query('SELECT * FROM ' . ($list['table'] ?? 'categories') . ' ORDER BY id')->fetchAll()
    : [];
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero__text">
        <?php ?>
        <h1><?= preg_replace('/(?<=^|\s)(\S{1,3}) /u', '$1&nbsp;', e($texts['hero_title'])) ?></h1>
        <p class="hero__lead"><?= e($texts['hero_text']) ?></p>
        <div class="actions">
            <?php if (!$user): ?>
                <a class="btn" href="register.php"><?= icon('user-plus') ?> Регистрация</a>
                <a class="btn btn--ghost" href="login.php">Войти</a>
            <?php elseif (Auth::isAdmin()): ?>
                <a class="btn" href="admin.php"><?= icon('list') ?> Все заявки</a>
            <?php else: ?>
                <a class="btn" href="request.php"><?= icon('plus') ?> <?= e($texts['request_title']) ?></a>
                <a class="btn btn--ghost" href="account.php"><?= e($texts['requests_title']) ?></a>
            <?php endif ?>
        </div>
    </div>
</section>

<div class="ribbon" aria-hidden="true">
    <div class="ribbon__track">
        <?php foreach (array_merge($cards, $cards, $cards, $cards) as $i => $img): ?>
            <div class="ribbon__card ribbon__card--<?= $i % 6 + 1 ?>">
                <?php if ($img): ?>
                    <img src="images/slider/<?= e($img) ?>" alt="" loading="lazy">
                <?php endif ?>
            </div>
        <?php endforeach ?>
    </div>
</div>

<?php if ($items): ?>
<section class="showcase">
    <div class="container">
    <h2><?= e($list['title'] ?? $list['label']) ?></h2>
<div class="cards">
        <?php foreach ($items as $i => $item): 
            
            ?>
            <?php ?>
            <article class="card animate__animated animate__fadeInUp" style="animation-delay: <?= $i * 0.1 ?>s">
            <div class="card__media">
                <img src="images/<?= e($item['photo']) ?>" alt="" class="card__img">
            <?php if (isset($item['busy'])): ?>
                        <span class="badge <?= $item['busy'] ? 'badge--cancel' : 'badge--done' ?>"><?= $item['busy'] ? 'Занят' : 'Свободен' ?></span>
                    <?php endif ?>
            </div>    
               
            <div class="card__content">
                <header class="card__head">
                    <h3 class="card__title"><?= e($item['name']) ?></h3>
                    
                </header>
                <dl class="props">
                    <?php foreach ($list['columns'] as $col => $label): 
                        ?>
                        <dt><?= e($label) ?></dt>
                        <dd><?= e($item[$col]) ?></dd>
                    <?php endforeach ?>
                </dl>
                  <a class="btn card__request" href="request.php">Забронировать</a>

            </div>
            
            </article>
        <?php endforeach ?>
    </div>
    </div>  
    
</section>
<?php endif ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
