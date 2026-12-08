<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
define('ROOT', dirname(__DIR__));

final class DB {
    private static ?PDO $pdo = null;
    public static function pdo(): PDO {
        if (self::$pdo === null) {
            $path = getenv('DB_PATH') ?: ROOT . '/database/pulse.sqlite';
            self::$pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA foreign_keys=ON');
            self::$pdo->exec((string) file_get_contents(ROOT . '/database/schema.sql'));
        }
        return self::$pdo;
    }
    public static function all(string $sql, array $p = []): array {
        $s = self::pdo()->prepare($sql); $s->execute($p); return $s->fetchAll();
    }
    public static function one(string $sql, array $p = []): ?array {
        return self::all($sql, $p)[0] ?? null;
    }
    public static function run(string $sql, array $p = []): int {
        $s = self::pdo()->prepare($sql); $s->execute($p); return (int) self::pdo()->lastInsertId();
    }
}

function e(?string $v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="_token" value="' . csrf() . '">'; }
function csrf_check(): void {
    $t = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf(), (string) $t)) { http_response_code(419); exit('Page expired (CSRF).'); }
}
function redirect(string $to): never { header('Location: ' . $to); exit; }
function json_out(array $d, int $code = 200): never {
    http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit;
}
function me(): ?array {
    static $u = false;
    if ($u === false) { $u = isset($_SESSION['uid']) ? DB::one('SELECT id,name,email,role FROM users WHERE id=?', [$_SESSION['uid']]) : null; }
    return $u;
}
function must_login(): array { return me() ?? redirect('/login'); }
function render(string $view, array $d = []): void {
    extract($d); ob_start(); require ROOT . "/views/$view.php"; $content = ob_get_clean(); require ROOT . '/views/layout.php';
}
function partial(string $view, array $d = []): string {
    extract($d); ob_start(); require ROOT . "/views/$view.php"; return (string) ob_get_clean();
}
function format_body(string $b): string {
    return nl2br(preg_replace('/#(\w+)/u', '<a class="tag" href="/?tag=$1">#$1</a>', e($b)));
}

final class Auth {
    public static function validate(array $in, bool $register): array {
        $err = [];
        if ($register && mb_strlen(trim((string) ($in['name'] ?? ''))) < 2) $err['name'] = 'Name needs 2+ letters.';
        if (!filter_var($in['email'] ?? '', FILTER_VALIDATE_EMAIL)) $err['email'] = 'Enter a valid email.';
        if (strlen((string) ($in['password'] ?? '')) < 6) $err['password'] = 'Password needs 6+ characters.';
        if ($register && !$err && DB::one('SELECT 1 FROM users WHERE email=?', [$in['email']])) $err['email'] = 'Email already used.';
        return $err;
    }
    public static function register(string $name, string $email, string $pass, string $role = 'user'): int {
        return DB::run('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)', [trim($name), $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
    }
    public static function attempt(string $email, string $pass): bool {
        $u = DB::one('SELECT * FROM users WHERE email=?', [$email]);
        if ($u && password_verify($pass, $u['password'])) { if (!headers_sent()) session_regenerate_id(true); $_SESSION['uid'] = $u['id']; return true; }
        return false;
    }
}

final class Policy {
    /** Authors edit only their own posts; admin edits all. */
    public static function canEdit(?array $user, array $post): bool {
        return $user !== null && ($user['role'] === 'admin' || (int) $user['id'] === (int) $post['user_id']);
    }
}

final class Upload {
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public static function check(array $f): ?string {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ($f['error'] !== UPLOAD_ERR_OK) return 'Upload failed.';
        if ($f['size'] > 2 * 1024 * 1024) return 'Image must be under 2 MB.';
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        return isset(self::TYPES[$mime]) ? null : 'Only JPG, PNG or WEBP images.';
    }
    public static function save(array $f): ?string {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
        $ext = self::TYPES[(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])];
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        move_uploaded_file($f['tmp_name'], ROOT . '/public/uploads/' . $name);
        return $name;
    }
}

final class Posts {
    private const BASE = "SELECT p.*, u.name AS author, c.name AS category,
        (SELECT COUNT(*) FROM likes WHERE post_id=p.id) AS likes,
        (SELECT COUNT(*) FROM comments WHERE post_id=p.id) AS comments,
        EXISTS(SELECT 1 FROM likes WHERE post_id=p.id AND user_id=?) AS liked
        FROM posts p JOIN users u ON u.id=p.user_id LEFT JOIN categories c ON c.id=p.category_id";

    public static function feed(?int $uid, string $q = '', int $cat = 0, string $tag = '', ?int $author = null): array {
        $w = []; $p = [(int) $uid];
        if ($author !== null) { $w[] = 'p.user_id=?'; $p[] = $author; $w[] = "(p.status='published' OR p.user_id=?)"; $p[] = (int) $uid; }
        else { $w[] = "p.status='published'"; }
        if ($q !== '') { $w[] = "(p.title LIKE ? ESCAPE '\\' OR p.body LIKE ? ESCAPE '\\')"; $like = '%' . addcslashes($q, '%_\\') . '%'; array_push($p, $like, $like); }
        if ($cat > 0) { $w[] = 'p.category_id=?'; $p[] = $cat; }
        if ($tag !== '') { $w[] = 'p.id IN (SELECT pt.post_id FROM post_tag pt JOIN tags t ON t.id=pt.tag_id WHERE t.name=?)'; $p[] = strtolower($tag); }
        return DB::all(self::BASE . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY p.id DESC LIMIT 50', $p);
    }
    public static function find(int $id, ?int $uid): ?array { return DB::one(self::BASE . ' WHERE p.id=?', [(int) $uid, $id]); }

    public static function validate(array $in): array {
        $err = [];
        $t = mb_strlen(trim((string) ($in['title'] ?? '')));
        if ($t < 3 || $t > 120) $err['title'] = 'Title: 3–120 characters.';
        $b = mb_strlen(trim((string) ($in['body'] ?? '')));
        if ($b < 1 || $b > 2000) $err['body'] = 'Write 1–2000 characters.';
        if (!DB::one('SELECT 1 FROM categories WHERE id=?', [(int) ($in['category_id'] ?? 0)])) $err['category_id'] = 'Pick a category.';
        return $err;
    }
    public static function extractTags(string $body): array {
        preg_match_all('/#(\w+)/u', $body, $m);
        return array_values(array_unique(array_map('strtolower', $m[1])));
    }
    public static function save(?int $id, int $uid, array $in, ?string $image): int {
        $v = [trim($in['title']), trim($in['body']), (int) $in['category_id'], isset($in['draft']) ? 'draft' : 'published'];
        if ($id === null) {
            $id = DB::run('INSERT INTO posts(title,body,category_id,status,image,user_id) VALUES(?,?,?,?,?,?)', [...$v, $image, $uid]);
        } else {
            DB::run('UPDATE posts SET title=?,body=?,category_id=?,status=? WHERE id=?', [...$v, $id]);
            if ($image) DB::run('UPDATE posts SET image=? WHERE id=?', [$image, $id]);
        }
        DB::run('DELETE FROM post_tag WHERE post_id=?', [$id]);
        foreach (self::extractTags($in['body']) as $t) {
            DB::run('INSERT OR IGNORE INTO tags(name) VALUES(?)', [$t]);
            DB::run('INSERT INTO post_tag SELECT ?, id FROM tags WHERE name=?', [$id, $t]);
        }
        return $id;
    }
    public static function toggleLike(int $uid, int $pid): array {
        if (DB::one('SELECT 1 FROM likes WHERE user_id=? AND post_id=?', [$uid, $pid])) {
            DB::run('DELETE FROM likes WHERE user_id=? AND post_id=?', [$uid, $pid]); $liked = false;
        } else { DB::run('INSERT INTO likes(user_id,post_id) VALUES(?,?)', [$uid, $pid]); $liked = true; }
        return ['liked' => $liked, 'count' => (int) DB::one('SELECT COUNT(*) c FROM likes WHERE post_id=?', [$pid])['c']];
    }
}
