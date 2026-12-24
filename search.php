<?php
session_start();
require 'db.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$subjects = ['History', 'Person', 'Landscape'];
$genres = ['Baroque', 'Renaissance', 'Realism'];
$images = [];
foreach (['brera', 'nga'] as $p) for ($i = 1; $i <= 4; $i++) $images[] = "images/$p$i.jpg";

// Add, edit and delete (POST), then redirect so refresh does not repeat the action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (isset($_POST['delete_id']) || $action === 'bulk') {
        $ids = isset($_POST['delete_id']) ? [$_POST['delete_id']] : ($_POST['ids'] ?? []);
        $stmt = $pdo->prepare('DELETE FROM paintings WHERE id = :id');
        foreach ($ids as $id) $stmt->execute([':id' => (int)$id]);
        $_SESSION['flash'] = $ids ? 'Artwork deleted.' : 'No artwork selected.';
    } elseif ($action === 'add' || $action === 'update') {
        $data = [
            ':title' => trim($_POST['title'] ?? ''),
            ':artist' => trim($_POST['artist'] ?? ''),
            ':year' => (int)($_POST['year'] ?? 0),
            ':subject' => $_POST['subject'] ?? '',
            ':genre' => $_POST['genre'] ?? '',
            ':image_path' => $_POST['image_path'] ?? ''
        ];
        if ($data[':title'] === '' || $data[':artist'] === '') {
            $_SESSION['flash'] = 'Title and artist are required.';
        } elseif ($action === 'add') {
            $pdo->prepare('INSERT INTO paintings (title, artist, year, subject, genre, image_path)
                VALUES (:title, :artist, :year, :subject, :genre, :image_path)')->execute($data);
            $_SESSION['flash'] = 'Artwork added successfully.';
        } else {
            $data[':id'] = (int)$_POST['id'];
            $pdo->prepare('UPDATE paintings SET title = :title, artist = :artist, year = :year,
                subject = :subject, genre = :genre, image_path = :image_path WHERE id = :id')->execute($data);
            $_SESSION['flash'] = 'Artwork updated successfully.';
        }
    }
    header('Location: search.php');
    exit;
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if (isset($_GET['reset'])) {
    unset($_SESSION['last_search']);
    header('Location: search.php');
    exit;
}
if (isset($_GET['search'])) {
    $_SESSION['last_search'] = [
        'search' => trim($_GET['search']),
        'subject' => $_GET['subject'] ?? 'All',
        'genre' => $_GET['genre'] ?? ''
    ];
}
$f = $_SESSION['last_search'] ?? ['search' => '', 'subject' => 'All', 'genre' => ''];

$sql = 'SELECT * FROM paintings WHERE 1=1';
$params = [];
if ($f['search'] !== '') {
    $sql .= ' AND (title LIKE :t OR artist LIKE :a OR year LIKE :y)';
    $params[':t'] = $params[':a'] = $params[':y'] = '%' . $f['search'] . '%';
}
if ($f['subject'] !== 'All') { $sql .= ' AND subject = :subject'; $params[':subject'] = $f['subject']; }
if ($f['genre'] !== '') { $sql .= ' AND genre = :genre'; $params[':genre'] = $f['genre']; }
$stmt = $pdo->prepare($sql . ' ORDER BY id');
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$edit = null;
if (isset($_GET['edit_id'])) {
    $s = $pdo->prepare('SELECT * FROM paintings WHERE id = :id');
    $s->execute([':id' => (int)$_GET['edit_id']]);
    $edit = $s->fetch(PDO::FETCH_ASSOC) ?: null;
}
$active = $f['search'] !== '' || $f['subject'] !== 'All' || $f['genre'] !== '';

function options($list, $selected) {
    foreach ($list as $v) echo '<option value="' . h($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . h($v) . '</option>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Art Work Search</title>
    <link rel="stylesheet" href="variables-palette-7.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="search-page">
<nav class="top-nav"><a href="proj1.html">Home</a> <a href="search.php">Search</a> <a href="gallery1.html">Gallery</a></nav>
<h1 class="page-title">Advanced Art Work Search</h1>

<?php if ($flash): ?><p class="alert"><?= h($flash) ?></p><?php endif; ?>
<?php if ($active): ?>
<p class="session-bar">Last Filter in Session: <?= h($f['search'] ?: 'Any text') ?> | Subject: <?= h($f['subject']) ?> | Genre: <?= h($f['genre'] ?: 'All') ?> <a href="search.php?reset=1">Clear Filter</a></p>
<?php endif; ?>

<form action="search.php" method="GET">
    <input type="text" name="search" placeholder="Search Title, Artist, or Year" value="<?= h($f['search']) ?>">
    <span>Subject:</span>
    <?php foreach (array_merge(['All'], $subjects) as $s): ?>
        <label><input type="radio" name="subject" value="<?= $s ?>" <?= $f['subject'] === $s ? 'checked' : '' ?>> <?= $s ?></label>
    <?php endforeach; ?>
    <select name="genre"><option value="">All Genres</option><?php options($genres, $f['genre']); ?></select>
    <button type="submit">Search</button>
    <button type="button" id="toggleAdd">+ Add New Artwork</button>
</form>

<form action="search.php" method="POST" id="artForm" <?= $edit ? '' : 'hidden' ?>>
    <h2><?= $edit ? 'Edit Artwork #' . (int)$edit['id'] : 'Add New Artwork' ?></h2>
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
    <input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>">
    <input type="text" name="title" placeholder="Painting Title" required value="<?= h($edit['title'] ?? '') ?>">
    <input type="text" name="artist" placeholder="Artist Name" required value="<?= h($edit['artist'] ?? '') ?>">
    <input type="number" name="year" placeholder="Year" required value="<?= h($edit['year'] ?? '') ?>">
    <select name="subject"><?php options($subjects, $edit['subject'] ?? ''); ?></select>
    <select name="genre"><?php options($genres, $edit['genre'] ?? ''); ?></select>
    <select name="image_path"><?php options($images, $edit['image_path'] ?? ''); ?></select>
    <button type="submit"><?= $edit ? 'Save Changes' : 'Save Artwork' ?></button>
    <?php if ($edit): ?><a href="search.php">Cancel</a><?php endif; ?>
</form>

<form action="search.php" method="POST" id="bulkForm">
    <input type="hidden" name="action" value="bulk">
    <select id="bulkAction"><option value="">Bulk Actions</option><option value="delete">Delete Selected</option></select>
    <button type="submit" id="applyBtn">Apply In All</button>
    <table>
        <caption>Paintings (<?= count($rows) ?>)</caption>
        <thead><tr>
            <th><input type="checkbox" id="selectAll" aria-label="Select all"></th>
            <th>Title</th><th>Artist</th><th>Year</th><th>Genre</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr data-title="<?= h($r['title']) ?>" data-artist="<?= h($r['artist']) ?>" data-year="<?= h($r['year']) ?>" data-subject="<?= h($r['subject']) ?>" data-genre="<?= h($r['genre']) ?>" data-image="<?= h($r['image_path']) ?>">
                <td><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>"></td>
                <td data-label="Title"><img src="<?= h($r['image_path']) ?>" alt="<?= h($r['title']) ?>"> <?= h($r['title']) ?></td>
                <td data-label="Artist"><?= h($r['artist']) ?></td>
                <td data-label="Year"><?= h($r['year']) ?></td>
                <td data-label="Genre"><?= h($r['genre']) ?></td>
                <td data-label="Actions">
                    <button type="button" class="view-btn">View</button>
                    <a href="search.php?edit_id=<?= (int)$r['id'] ?>">Edit</a>
                    <button type="submit" name="delete_id" value="<?= (int)$r['id'] ?>">Delete</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</form>

<div id="previewModal" class="modal-overlay" hidden>
    <div class="modal-box">
        <button type="button" id="closeModal">Close</button>
        <h2 id="modalTitle"></h2>
        <img id="modalImage" src="" alt="">
        <p id="modalInfo"></p>
    </div>
</div>
<script src="search.js"></script>
</body>
</html>
