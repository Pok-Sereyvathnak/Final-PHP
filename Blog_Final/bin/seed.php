<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
$pdo = DB::pdo();
foreach (['likes', 'comments', 'post_tag', 'tags', 'posts', 'categories', 'users'] as $t) $pdo->exec("DELETE FROM $t");
$admin = Auth::register('Admin', 'admin@example.com', 'password', 'admin');
$sara = Auth::register('Sara', 'sara@example.com', 'password');
$leo = Auth::register('Leo', 'leo@example.com', 'password');
$cat = [];
foreach (['Life', 'Food', 'Travel', 'Tech', 'Fun'] as $c) $cat[$c] = DB::run('INSERT INTO categories(name) VALUES(?)', [$c]);
$rows = [
    [$sara, 'Sunrise in Siem Reap', 'Woke up at 4am for Angkor Wat. Worth every minute! #travel #cambodia', 'Travel'],
    [$leo, 'Best noodles ever', 'Found a tiny street stall with amazing noodles. #food #streetfood', 'Food'],
    [$sara, 'My PHP journey', 'Built my first social app today. Prepared statements everywhere! #php #coding', 'Tech'],
    [$leo, 'Rainy day mood', 'Coffee, music and a good book. #life #cozy', 'Life'],
    [$admin, 'Welcome to Pulse', 'Share moments, use #hashtags, like and comment. Be kind! #welcome', 'Fun'],
    [$sara, 'Weekend plans', 'Still thinking about this one… (draft)', 'Life'],
];
foreach ($rows as $i => [$u, $t, $b, $c]) {
    $id = Posts::save(null, $u, ['title' => $t, 'body' => $b, 'category_id' => $cat[$c]] + ($i === 5 ? ['draft' => 1] : []), null);
    if ($i < 5) { DB::run('INSERT INTO likes VALUES(?,?)', [$leo, $id]); DB::run('INSERT INTO likes VALUES(?,?)', [$admin, $id]);
        DB::run('INSERT INTO comments(post_id,user_id,body) VALUES(?,?,?)', [$id, $sara, 'Love this! 🔥']); }
}
echo "Seeded. Login: admin@example.com / password\n";
