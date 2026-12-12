<?php
require __DIR__ . '/includes/init.php';
Auth::require('admin');
$statuses = config('statuses');
$reasonFor = config('reason_for');
$db = Database::get();

// Смена статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    $stmt = $db->prepare('SELECT status FROM requests WHERE id = ?');
    $stmt->execute([$id]);
    $current = $stmt->fetchColumn();

    if ($current === false || !in_array($status, $statuses, true)) {
        flash('Заявка или статус не найдены');
    } elseif (config('change_only_new') && $current !== $statuses[0]) {
        flash('Статус меняется только у новых заявок');
    } elseif ($status === $reasonFor && $reason === '') {
        flash('Укажите причину');
    } else {
        if ($reasonFor) {
            $db->prepare('UPDATE requests SET status = ?, reason = ? WHERE id = ?')
               ->execute([$status, $status === $reasonFor ? $reason : null, $id]);
        } else {
            $db->prepare('UPDATE requests SET status = ? WHERE id = ?')->execute([$status, $id]);
        }
        // Занятость: машина занята при статусах из 'busy_on', иначе свободна
        $list = Request::listField();
        if (isset($list['busy_on'])) {
            $db->prepare('UPDATE ' . Request::listTable() . ' SET busy = ? WHERE id = (SELECT category_id FROM requests WHERE id = ?)')
               ->execute([(int) in_array($status, $list['busy_on'], true), $id]);
        }
        flash("Статус заявки №$id: $status");
        $_SESSION['changed'] = $id; // плашка этой заявки мигнет
    }
    redirect('admin.php?' . ($_POST['back'] ?? ''));
}

// Фильтр, сортировка, страницы
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$sort = ($_GET['sort'] ?? '') === 'old' ? 'ASC' : 'DESC';
$conds = $filter !== '' ? ['r.status = ?'] : [];
$args = $filter !== '' ? [$filter] : [];

// Свои фильтры из 'admin_filters': список — выбор, дата — календарь
$filters = [];
foreach (Request::fields() as $f) {
    if (in_array($f['name'], config('admin_filters') ?? [], true)) {
        $f['value'] = trim($_GET[$f['name']] ?? '');
        if ($f['value'] !== '') {
            $conds[] = "r.{$f['name']} = ?";
            $args[] = $f['value'];
        }
        $filters[] = $f;
    }
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
$changed = $_SESSION['changed'] ?? 0;
unset($_SESSION['changed']);

$stmt = $db->prepare("SELECT COUNT(*) FROM requests r $where");
$stmt->execute($args);
$total = (int) $stmt->fetchColumn();
$perPage = config('per_page');
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;

$stmt = $db->prepare(Request::select($where, "ORDER BY r.created_at $sort, r.id $sort LIMIT $perPage OFFSET $offset"));
$stmt->execute($args);
$requests = $stmt->fetchAll();

$query = ['status' => $filter] + array_column($filters, 'value', 'name') + ['sort' => $sort === 'ASC' ? 'old' : 'new', 'page' => $page];
$title = 'Панель администратора';
require __DIR__ . '/includes/header.php';
?>
<section class="page-head container">
    <h1>Заявки</h1>
    <span class="muted">Всего: <?= $total ?></span>
</section>

<div class="container">
<form class="toolbar" method="get">
    <label class="field">
        <span class="field__label">Статус</span>
        <select class="field__input" name="status" onchange="this.form.submit()">
            <option value="">Все</option>
            <?php foreach ($statuses as $s): ?>
                <option <?= $s === $filter ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php foreach ($filters as $f): ?>
        <label class="field">
            <span class="field__label"><?= e($f['label']) ?></span>
            <?php if ($f['type'] === 'select'): ?>
                <select class="field__input" name="<?= $f['name'] ?>" onchange="this.form.submit()">
                    <option value="">Все</option>
                    <?php // в фильтре все варианты, и занятые тоже ?>
                    <?php foreach (Request::options(array_diff_key($f, ['busy_on' => 1])) as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= (string) $value === $f['value'] ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            <?php else: ?>
                <input class="field__input" type="date" name="<?= $f['name'] ?>" value="<?= e($f['value']) ?>" onchange="this.form.submit()">
            <?php endif ?>
        </label>
    <?php endforeach ?>
    <label class="field">
        <span class="field__label">Сортировка</span>
        <select class="field__input" name="sort" onchange="this.form.submit()">
            <option value="new">Сначала новые</option>
            <option value="old" <?= $sort === 'ASC' ? 'selected' : '' ?>>Сначала старые</option>
        </select>
    </label>
    <noscript><button class="btn btn--small" type="submit">Показать</button></noscript>
</form>
<?php if (!$requests): ?>
    <div class="card empty">Заявок нет</div>
<?php elseif (config('admin_view') === 'cards'): ?>
    <div class="cards">
        <?php foreach ($requests as $r): ?>
            <article class="card animate__animated animate__fadeIn">
                <div class="card__content">
<header class="card__head">
                    <h3 class="card__title">№<?= $r['id'] ?> от <?= date('d.m.Y', strtotime($r['created_at'])) ?></h3>
                    <span class="<?= badge($r['status']) ?><?= $r['id'] == $changed ? ' animate__animated animate__flipInX' : '' ?>"><?= e($r['status']) ?></span>
                </header>
                <p class="card__client"><?= e($r['client']) ?><br><span class="muted"><?= e($r['client_phone']) ?>, <?= e($r['client_email']) ?></span></p>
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
                <?php if (!empty($r['review'])): ?>
                    <p class="review"><?= icon('message-square') ?> <?= e($r['review']) ?></p>
                <?php endif ?>
                <div class="card__actions">
                    <?php require __DIR__ . '/includes/status-form.php'; ?>
                </div>
                </div>
                
            </article>
        <?php endforeach ?>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>№</th><th>Клиент</th><th>Заявка</th><th>Статус</th><th>Действие</th></tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td><?= $r['id'] ?><br><span class="muted"><?= date('d.m.Y', strtotime($r['created_at'])) ?></span></td>
                        <td><?= e($r['client']) ?><br><span class="muted"><?= e($r['client_phone']) ?><br><?= e($r['client_email']) ?></span></td>
                        <td>
                            <?php foreach (Request::fields() as $f): ?>
                                <div><span class="muted"><?= e($f['label']) ?>:</span> <?= e(Request::show($r, $f)) ?></div>
                            <?php endforeach ?>
                            <?php if (!empty($r['review'])): ?>
                                <div><span class="muted">Отзыв:</span> <?= e($r['review']) ?></div>
                            <?php endif ?>
                        </td>
                        <td>
                            <span class="<?= badge($r['status']) ?><?= $r['id'] == $changed ? ' animate__animated animate__flipInX' : '' ?>"><?= e($r['status']) ?></span>
                            <?php if (!empty($r['reason'])): ?><br><span class="muted"><?= e($r['reason']) ?></span><?php endif ?>
                        </td>
                        <td><?php require __DIR__ . '/includes/status-form.php'; ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>

<?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Страницы">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="is-current"><?= $i ?></span>
            <?php else: ?>
                <a href="?<?= e(http_build_query(['page' => $i] + $query)) ?>"><?= $i ?></a>
            <?php endif ?>
        <?php endfor ?>
    </nav>
<?php endif ?>
</div>


<?php require __DIR__ . '/includes/footer.php'; ?>
