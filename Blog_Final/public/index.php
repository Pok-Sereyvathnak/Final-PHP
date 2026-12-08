<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$path = rtrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST') csrf_check();
$user = me();
$uid = $user ? (int) $user['id'] : null;
$cats = DB::all('SELECT * FROM categories ORDER BY name');
function notfound(): never { http_response_code(404); exit('Not found'); }
function forbid(): never { http_response_code(403); exit('Forbidden'); }

if ($path === '/' && $method === 'GET') {
    $q = trim((string) ($_GET['q'] ?? '')); $cat = (int) ($_GET['cat'] ?? 0); $tag = trim((string) ($_GET['tag'] ?? ''), '# ');
    $posts = Posts::feed($uid, $q, $cat, $tag);
    if (isset($_GET['ajax'])) { echo partial('_cards', compact('posts', 'user')); exit; }
    render('feed', compact('posts', 'cats', 'q', 'cat', 'tag', 'user'));
} elseif ($path === '/register' || $path === '/login') {
    $reg = $path === '/register'; $errors = []; $old = $_POST;
    if ($method === 'POST') {
        if ($reg) {
            $errors = Auth::validate($_POST, true);
            if (!$errors) { Auth::register($_POST['name'], $_POST['email'], $_POST['password']); Auth::attempt($_POST['email'], $_POST['password']); redirect('/'); }
        } elseif (Auth::attempt((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''))) { redirect('/'); }
        else { $errors['email'] = 'Wrong email or password.'; }
    }
    render('auth', compact('reg', 'errors', 'old', 'user', 'cats'));
} elseif ($path === '/logout' && $method === 'POST') {
    session_destroy(); redirect('/login');
} elseif ($path === '/post/new') {
    $u = must_login(); $errors = []; $post = $_POST;
    if ($method === 'POST') {
        $errors = Posts::validate($_POST);
        if ($msg = Upload::check($_FILES['image'] ?? [])) $errors['image'] = $msg;
        if (!$errors) redirect('/post/' . Posts::save(null, (int) $u['id'], $_POST, Upload::save($_FILES['image'] ?? [])));
    }
    render('post_form', compact('errors', 'post', 'cats', 'user') + ['editing' => false]);
} elseif (preg_match('#^/post/(\d+)/edit$#', $path, $m)) {
    $u = must_login(); $row = Posts::find((int) $m[1], $uid) ?? notfound();
    if (!Policy::canEdit($u, $row)) forbid();
    $errors = []; $post = $method === 'POST' ? $_POST : $row;
    if ($method === 'POST') {
        $errors = Posts::validate($_POST);
        if ($msg = Upload::check($_FILES['image'] ?? [])) $errors['image'] = $msg;
        if (!$errors) { Posts::save((int) $row['id'], (int) $row['user_id'], $_POST, Upload::save($_FILES['image'] ?? [])); redirect('/post/' . $row['id']); }
    }
    render('post_form', compact('errors', 'post', 'cats', 'user') + ['editing' => true, 'id' => $row['id']]);
} elseif (preg_match('#^/post/(\d+)/delete$#', $path, $m) && $method === 'POST') {
    $u = must_login(); $row = Posts::find((int) $m[1], $uid) ?? notfound();
    if (!Policy::canEdit($u, $row)) forbid();
    DB::run('DELETE FROM posts WHERE id=?', [$row['id']]);
    if ($row['image']) @unlink(ROOT . '/public/uploads/' . basename($row['image']));
    redirect('/');
} elseif (preg_match('#^/post/(\d+)/like$#', $path, $m) && $method === 'POST') {
    $u = me() ?? json_out(['error' => 'Login first'], 401);
    Posts::find((int) $m[1], $uid) ?? json_out(['error' => 'Not found'], 404);
    json_out(Posts::toggleLike((int) $u['id'], (int) $m[1]));
} elseif (preg_match('#^/post/(\d+)/comment$#', $path, $m) && $method === 'POST') {
    $u = me() ?? json_out(['error' => 'Login first'], 401);
    Posts::find((int) $m[1], $uid) ?? json_out(['error' => 'Not found'], 404);
    $body = trim((string) ($_POST['body'] ?? ''));
    if ($body === '' || mb_strlen($body) > 500) json_out(['error' => 'Comment: 1–500 characters.'], 422);
    DB::run('INSERT INTO comments(post_id,user_id,body) VALUES(?,?,?)', [$m[1], $u['id'], $body]);
    json_out(['name' => $u['name'], 'body' => $body, 'count' => (int) DB::one('SELECT COUNT(*) c FROM comments WHERE post_id=?', [$m[1]])['c']]);
} elseif (preg_match('#^/post/(\d+)$#', $path, $m)) {
    $post = Posts::find((int) $m[1], $uid);
    if (!$post || ($post['status'] === 'draft' && !Policy::canEdit($user, $post))) notfound();
    $comments = DB::all('SELECT c.*, u.name FROM comments c JOIN users u ON u.id=c.user_id WHERE post_id=? ORDER BY c.id', [$m[1]]);
    render('post_show', compact('post', 'comments', 'user', 'cats'));
} elseif (preg_match('#^/u/(\d+)$#', $path, $m)) {
    $profile = DB::one('SELECT id,name,created_at FROM users WHERE id=?', [$m[1]]) ?? notfound();
    $posts = Posts::feed($uid, '', 0, '', (int) $m[1]);
    render('profile', compact('profile', 'posts', 'user', 'cats'));
} elseif ($path === '/admin') {
    $u = must_login(); if ($u['role'] !== 'admin') forbid();
    $users = DB::all('SELECT u.*, (SELECT COUNT(*) FROM posts WHERE user_id=u.id) n FROM users u ORDER BY id');
    $posts = Posts::feed($uid);
    render('admin', compact('users', 'posts', 'user', 'cats'));
} else { notfound(); }
