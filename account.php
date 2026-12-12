<?php
require __DIR__ . '/includes/init.php';
$user = Auth::require();
if (Auth::isAdmin()) {
    redirect('admin.php');
}
$texts = config('texts');
$reviewAfter = config('review_after');
$db = Database::get();

// Отзыв: только к своей заявке, после нужного статуса и один раз
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reviewAfter) {
    $id = (int) ($_POST['request_id'] ?? 0);
    $text = trim($_POST['text'] ?? '');
    $stmt = $db->prepare(Request::select('WHERE r.id = ? AND r.user_id = ?'));
    $stmt->execute([$id, $user['id']]);
    $request = $stmt->fetch();

    if (!$request || !in_array($request['status'], $reviewAfter, true) || $request['review'] !== null) {
        flash('Отзыв к этой заявке оставить нельзя');
    } elseif ($text === '') {
        flash('Напишите текст отзыва');
    } else {
        $db->prepare('INSERT INTO reviews (request_id, text) VALUES (?, ?)')->execute([$id, $text]);
        flash('Спасибо за отзыв');
    }
    redirect('account.php');
}

$stmt = $db->prepare(Request::select('WHERE r.user_id = ?', 'ORDER BY r.created_at DESC, r.id DESC'));
$stmt->execute([$user['id']]);
$requests = $stmt->fetchAll();

$title = $texts['requests_title'];
require __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div class="container">
 <h1><?= e($texts['requests_title']) ?></h1>
    <a class="btn" href="request.php"><?= icon('plus') ?> <?= e($texts['request_title']) ?></a>
    </div>
</section>

<section>
    <div class="container">
    <?php if (!$requests): ?>
        <div class="card empty">Заявок пока нет</div>
    <?php endif ?>
    <div class="cards">
        <?php foreach ($requests as $r): ?>
            <article class="card animate__animated animate__fadeIn">
                <div class="card__content">
                <header class="card__head">
                    <h3 class="card__title">№<?= $r['id'] ?> от <?= date('d.m.Y', strtotime($r['created_at'])) ?></h3>
                    <span class="<?= badge($r['status']) ?>"><?= e($r['status']) ?></span>
                </header>
                <dl class="props">
                    <?php foreach (Request::fields() as $f): ?>
                        <dt><?= icon(Request::icon($f)) ?> <?= e($f['label']) ?></dt>
                        <dd><?= e(Request::show($r, $f)) ?></dd>
                    <?php endforeach ?>
                    <?php if (!empty($r['reason'])): ?>
                        <dt><?= icon('message-square') ?> Причина</dt>
                        <dd><?= e($r['reason']) ?></dd>
                    <?php endif ?>
                </dl>
                <?php if ($reviewAfter && $r['review'] !== null): ?>
                    <p class="review"><?= icon('message-square') ?> <?= e($r['review']) ?></p>
                <?php elseif ($reviewAfter && in_array($r['status'], $reviewAfter, true)): ?>
                    <form class="review-form" method="post">
                        <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                        <textarea class="field__input" name="text" required placeholder="Ваш отзыв"></textarea>
                        <button class="btn btn--small" type="submit"><?= e($texts['review_button']) ?></button>
                    </form>
                <?php endif ?>
                </div>
               

                
            </article>
            
        <?php endforeach ?>

       
    </div>
    </div>
    
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
