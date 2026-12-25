<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $url = 'index.php'): never {
    header("Location: {$url}");
    exit;
}
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
}

$errors = [];
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'author' => trim($_POST['author'] ?? ''),
            'publisher' => trim($_POST['publisher'] ?? ''),
            'publish_year' => trim($_POST['publish_year'] ?? ''),
            'category' => trim($_POST['category'] ?? ''),
            'edition' => trim($_POST['edition'] ?? ''),
            'stock' => trim($_POST['stock'] ?? '0'),
        ];

        foreach (['title' => 'Judul buku', 'author' => 'Penulis', 'publisher' => 'Penerbit', 'publish_year' => 'Tahun terbit', 'category' => 'Kategori'] as $key => $label) {
            if ($data[$key] === '') $errors[] = "{$label} wajib diisi.";
        }
        if ($data['publish_year'] !== '' && (!ctype_digit($data['publish_year']) || (int)$data['publish_year'] < 1000 || (int)$data['publish_year'] > (int)date('Y'))) {
            $errors[] = 'Tahun terbit harus berupa tahun yang valid.';
        }
        if ($data['stock'] === '' || !ctype_digit($data['stock'])) {
            $errors[] = 'Stok harus berupa bilangan bulat nol atau lebih.';
        }

        if (!$errors) {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO books (title, author, publisher, publish_year, category, edition, stock) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$data['title'], $data['author'], $data['publisher'], $data['publish_year'], $data['category'], $data['edition'] ?: null, (int)$data['stock']]);
                flash('success', 'Buku baru berhasil ditambahkan.');
            } else {
                $stmt = $pdo->prepare('UPDATE books SET title=?, author=?, publisher=?, publish_year=?, category=?, edition=?, stock=? WHERE id=?');
                $stmt->execute([$data['title'], $data['author'], $data['publisher'], $data['publish_year'], $data['category'], $data['edition'] ?: null, (int)$data['stock'], $id]);
                flash('success', 'Data buku berhasil diperbarui.');
            }
            redirect();
        }
        $editing = $data;
        $editing['id'] = $id;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM books WHERE id = ?');
        $stmt->execute([$id]);
        flash('success', 'Data buku berhasil dihapus.');
        redirect();
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM books WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare('SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR category LIKE ? ORDER BY id DESC');
    $like = "%{$search}%";
    $stmt->execute([$like, $like, $like]);
    $books = $stmt->fetchAll();
} else {
    $books = $pdo->query('SELECT * FROM books ORDER BY id DESC')->fetchAll();
}
$totalBooks = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
$totalStock = (int)$pdo->query('SELECT COALESCE(SUM(stock), 0) FROM books')->fetchColumn();
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$values = $editing ?: ['id'=>'', 'title'=>'', 'author'=>'', 'publisher'=>'', 'publish_year'=>'', 'category'=>'', 'edition'=>'', 'stock'=>'0'];
$isUpdate = !empty($values['id']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perpustakaan Digital | CRUD</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="brand-mark">P</div>
    <div>
        <div class="brand-title">Perpustakaan Digital</div>
        <div class="brand-subtitle">Sistem pengelolaan data buku</div>
    </div>
    <span class="top-label">TUGAS PRAKTIKUM WEB</span>
</header>

<main class="container">
    <section class="welcome">
        <div>
            <p class="eyebrow">APLIKASI CRUD PERPUSTAKAAN</p>
            <h1>Kelola koleksi buku dengan mudah.</h1>
            <p class="intro">Tambah, lihat, perbarui, dan hapus data buku dalam satu halaman.</p>
            <div class="student">
                <span><b>Nama</b> Muhammad Hamzah Fauzi Ibrahim</span>
                <span><b>NPM</b> 552012356</span>
            </div>
        </div>
        <div class="book-illustration" aria-hidden="true">▤</div>
    </section>

    <section class="stats">
        <article class="stat-card"><span class="stat-icon">▣</span><div><p>Total judul buku</p><strong><?= $totalBooks ?></strong></div></article>
        <article class="stat-card"><span class="stat-icon green">▤</span><div><p>Total stok buku</p><strong><?= $totalStock ?></strong></div></article>
    </section>

    <?php if ($flash): ?>
        <div class="alert success"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert error"><b>Periksa kembali data:</b><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="content-grid">
        <section class="panel form-panel">
            <div class="panel-heading">
                <div><p class="eyebrow">FORMULIR BUKU</p><h2><?= $isUpdate ? 'Perbarui Data Buku' : 'Tambah Buku Baru' ?></h2></div>
                <span class="step"><?= $isUpdate ? 'EDIT' : 'CREATE' ?></span>
            </div>
            <form method="post" action="index.php" class="book-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="<?= $isUpdate ? 'update' : 'create' ?>">
                <input type="hidden" name="id" value="<?= e((string)$values['id']) ?>">
                <label>Judul Buku<input name="title" required maxlength="150" placeholder="Masukkan judul buku" value="<?= e((string)$values['title']) ?>"></label>
                <label>Penulis<input name="author" required maxlength="120" placeholder="Nama penulis" value="<?= e((string)$values['author']) ?>"></label>
                <label>Penerbit<input name="publisher" required maxlength="120" placeholder="Nama penerbit" value="<?= e((string)$values['publisher']) ?>"></label>
                <div class="two-cols">
                    <label>Tahun Terbit<input name="publish_year" type="number" min="1000" max="<?= date('Y') ?>" required placeholder="2024" value="<?= e((string)$values['publish_year']) ?>"></label>
                    <label>Stok Buku<input name="stock" type="number" min="0" required value="<?= e((string)$values['stock']) ?>"></label>
                </div>
                <label>Kategori
                    <select name="category" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach (['Novel','Sastra','Pendidikan','Teknologi','Sejarah','Agama','Lainnya'] as $category): ?>
                            <option value="<?= e($category) ?>" <?= ($values['category'] ?? '') === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Edisi Buku<input name="edition" maxlength="80" placeholder="Contoh: Edisi 1 / Cetakan 2" value="<?= e((string)($values['edition'] ?? '')) ?>"></label>
                <div class="form-actions">
                    <button class="btn primary" type="submit"><?= $isUpdate ? 'Simpan Perubahan' : '+ Tambahkan Buku' ?></button>
                    <?php if ($isUpdate): ?><a class="btn secondary" href="index.php">Batal</a><?php endif; ?>
                </div>
            </form>
        </section>

        <section class="panel table-panel">
            <div class="panel-heading table-heading">
                <div><p class="eyebrow">DATA PERPUSTAKAAN</p><h2>Daftar Buku</h2></div>
                <span class="count"><?= count($books) ?> data</span>
            </div>
            <form method="get" class="search-form">
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari judul, penulis, atau kategori...">
                <button class="btn dark" type="submit">Cari</button>
                <?php if ($search !== ''): ?><a class="clear-search" href="index.php">Reset</a><?php endif; ?>
            </form>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Buku</th><th>Penulis</th><th>Tahun</th><th>Stok</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (!$books): ?>
                        <tr><td colspan="5" class="empty">Belum ada data buku yang sesuai.</td></tr>
                    <?php else: foreach ($books as $book): ?>
                        <tr>
                            <td><div class="book-name"><?= e($book['title']) ?></div><div class="book-meta"><?= e($book['category']) ?> · <?= e($book['publisher']) ?></div></td>
                            <td><?= e($book['author']) ?></td>
                            <td><?= e((string)$book['publish_year']) ?></td>
                            <td><span class="stock"><?= (int)$book['stock'] ?></span></td>
                            <td><div class="actions">
                                <a class="action edit" href="index.php?edit=<?= (int)$book['id'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$book['id'] ?>">
                                    <button class="action delete" type="submit">Hapus</button>
                                </form>
                            </div></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="table-note">Gunakan tombol <b>Edit</b> untuk memperbarui stok atau edisi buku, dan tombol <b>Hapus</b> untuk menghapus data.</p>
        </section>
    </div>
    <footer>© <?= date('Y') ?> Perpustakaan Digital · Tugas Praktikum Web</footer>
</main>
</body>
</html>
