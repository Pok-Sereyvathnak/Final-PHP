<?php
declare(strict_types=1);
putenv('DB_PATH=:memory:');
require __DIR__ . '/../src/bootstrap.php';
$pass = 0; $fail = 0;
function test(string $name, callable $fn): void {
    global $pass, $fail;
    try { $fn(); echo "  ✓ $name\n"; $pass++; } catch (Throwable $e) { echo "  ✗ $name — {$e->getMessage()}\n"; $fail++; }
}
function ok(bool $c, string $m = 'assertion failed'): void { if (!$c) throw new Exception($m); }

$cat = DB::run("INSERT INTO categories(name) VALUES('Life')");
$alice = Auth::register('Alice', 'a@x.com', 'secret1');
$bob = Auth::register('Bob', 'b@x.com', 'secret2');
$admin = Auth::register('Root', 'r@x.com', 'secret3', 'admin');

echo "Pulse tests\n";
test('password is stored hashed', function () use ($alice) {
    $h = DB::one('SELECT password FROM users WHERE id=?', [$alice])['password'];
    ok($h !== 'secret1' && password_verify('secret1', $h));
});
test('registration rejects duplicate email and bad input', function () {
    ok(isset(Auth::validate(['name' => 'Z', 'email' => 'a@x.com', 'password' => '123'], true)['password']));
    ok(isset(Auth::validate(['name' => 'Zed', 'email' => 'a@x.com', 'password' => '123456'], true)['email']));
});
test('login works with right password only', function () {
    ok(Auth::attempt('a@x.com', 'secret1')); ok(!Auth::attempt('a@x.com', 'nope'));
});
test('post validation fails on empty title/body', function () use ($cat) {
    $e = Posts::validate(['title' => '', 'body' => '', 'category_id' => $cat]);
    ok(isset($e['title'], $e['body']) && !isset($e['category_id']));
});
test('saving a post creates tags (many-to-many)', function () use ($alice, $cat) {
    $id = Posts::save(null, $alice, ['title' => 'Hello', 'body' => 'Hi #php #Web #php', 'category_id' => $cat], null);
    ok((int) DB::one('SELECT COUNT(*) c FROM post_tag WHERE post_id=?', [$id])['c'] === 2);
});
test('non-owner cannot edit; owner and admin can', function () use ($alice, $bob, $admin) {
    $post = ['user_id' => $alice];
    ok(!Policy::canEdit(['id' => $bob, 'role' => 'user'], $post));
    ok(Policy::canEdit(['id' => $alice, 'role' => 'user'], $post));
    ok(Policy::canEdit(['id' => $admin, 'role' => 'admin'], $post));
    ok(!Policy::canEdit(null, $post));
});
test('like toggle returns JSON-ready data', function () use ($bob) {
    $pid = (int) DB::one('SELECT id FROM posts LIMIT 1')['id'];
    ok(Posts::toggleLike($bob, $pid) === ['liked' => true, 'count' => 1]);
    ok(Posts::toggleLike($bob, $pid) === ['liked' => false, 'count' => 0]);
});
test('search and tag filter narrow the feed', function () use ($alice) {
    ok(count(Posts::feed($alice, 'Hello')) === 1 && count(Posts::feed($alice, 'zzz')) === 0);
    ok(count(Posts::feed($alice, '', 0, 'php')) === 1);
});
test("SQL injection text is treated as plain text", function () use ($alice) {
    ok(Posts::feed($alice, "' OR 1=1 --") === []);
});
test('drafts are hidden from the public feed', function () use ($alice, $cat) {
    Posts::save(null, $alice, ['title' => 'Secret', 'body' => 'x', 'category_id' => $cat, 'draft' => 1], null);
    ok(count(Posts::feed(null, 'Secret')) === 0);
});
test('output escaping blocks XSS', function () {
    ok(!str_contains(format_body('<script>alert(1)</script>'), '<script>'));
});
test('upload rejects php file and oversized file', function () {
    $f = tempnam(sys_get_temp_dir(), 'u'); file_put_contents($f, '<?php echo 1;');
    ok(Upload::check(['error' => 0, 'size' => 10, 'tmp_name' => $f]) !== null);
    ok(Upload::check(['error' => 0, 'size' => 5_000_000, 'tmp_name' => $f]) !== null);
});
echo "\nTests: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
