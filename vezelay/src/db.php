<?php
declare(strict_types=1);

/** Ophogen bij elke nieuwe stap in migrate(). */
const DB_VERSION = 14;
function db(): PDO {
    static $db = null;
    if ($db) return $db;
    $file = getenv('VEZELAY_DB') ?: ROOT . '/data/vezelay.sqlite';
    $db = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout=8000; PRAGMA foreign_keys=ON;');
    if (!$db->query("SELECT 1 FROM sqlite_master WHERE name='ready'")->fetch()) {
        $db->exec('BEGIN IMMEDIATE');
        if (!$db->query("SELECT 1 FROM sqlite_master WHERE name='ready'")->fetch()) { schema($db); seed($db); }
        $db->exec('COMMIT');
    }
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < DB_VERSION) migrate($db);
    return $db;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []): mixed { return q($sql, $p)->fetchColumn(); }
function setting(string $k): string { $v = val('SELECT v FROM settings WHERE k=?', [$k]); return $v === false ? '' : (string)$v; }
function set_setting(string $k, string $v): void { q('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$k, $v]); }

function schema(PDO $db): void {
    $db->exec("
    CREATE TABLE settings(k TEXT PRIMARY KEY, v TEXT NOT NULL);
    CREATE TABLE texts(lang TEXT, k TEXT, v TEXT NOT NULL, PRIMARY KEY(lang,k));
    CREATE TABLE prices(start TEXT PRIMARY KEY, cents INTEGER NOT NULL);
    CREATE TABLE bookings(id INTEGER PRIMARY KEY, token TEXT UNIQUE NOT NULL, house TEXT NOT NULL, start TEXT NOT NULL, end TEXT NOT NULL,
        adults INTEGER NOT NULL, children INTEGER NOT NULL, name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT NOT NULL DEFAULT '', message TEXT NOT NULL DEFAULT '',
        lang TEXT NOT NULL DEFAULT 'nl', status TEXT NOT NULL, source TEXT NOT NULL DEFAULT 'website', quote TEXT NOT NULL, total INTEGER NOT NULL, down INTEGER NOT NULL, borg INTEGER NOT NULL,
        expires INTEGER, created INTEGER NOT NULL, note TEXT NOT NULL DEFAULT '');
    CREATE INDEX b_range ON bookings(house,start,end);
    CREATE TABLE channels(id INTEGER PRIMARY KEY, house TEXT NOT NULL, name TEXT NOT NULL, url TEXT NOT NULL DEFAULT '', token TEXT UNIQUE NOT NULL, last_try INTEGER, last_ok INTEGER, error TEXT NOT NULL DEFAULT '');
    CREATE TABLE blocks(id INTEGER PRIMARY KEY, house TEXT NOT NULL, start TEXT NOT NULL, end TEXT NOT NULL, label TEXT NOT NULL DEFAULT '', uid TEXT NOT NULL DEFAULT '', channel_id INTEGER REFERENCES channels(id) ON DELETE CASCADE);
    CREATE INDEX k_range ON blocks(house,start,end);
    CREATE TABLE api_keys(id INTEGER PRIMARY KEY, name TEXT NOT NULL, hash TEXT UNIQUE NOT NULL, created INTEGER NOT NULL, used INTEGER);
    CREATE TABLE faq(id INTEGER PRIMARY KEY, sort INTEGER NOT NULL, data TEXT NOT NULL);
    CREATE TABLE reviews(id INTEGER PRIMARY KEY, sort INTEGER NOT NULL, name TEXT NOT NULL, date TEXT NOT NULL, body TEXT NOT NULL, visible INTEGER NOT NULL DEFAULT 1);
    CREATE TABLE photos(id INTEGER PRIMARY KEY, house TEXT NOT NULL, file TEXT NOT NULL, w INTEGER NOT NULL, h INTEGER NOT NULL, sort INTEGER NOT NULL, alt TEXT NOT NULL DEFAULT '{}');
    CREATE TABLE mails(id INTEGER PRIMARY KEY, rcpt TEXT NOT NULL, subject TEXT NOT NULL, body TEXT NOT NULL, ok INTEGER NOT NULL, ts INTEGER NOT NULL);
    CREATE TABLE rate(k TEXT NOT NULL, ts INTEGER NOT NULL);
    CREATE TABLE ready(x);");
}

/** Uitbreiding voor databases van voor het contract en betalen. */
function migrate(PDO $db): void {
    $db->exec('BEGIN IMMEDIATE');
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 1) {
        foreach (["contract TEXT NOT NULL DEFAULT ''", "extra TEXT NOT NULL DEFAULT ''", 'signed INTEGER', "signed_name TEXT NOT NULL DEFAULT ''", 'reminded INTEGER NOT NULL DEFAULT 0', 'settled INTEGER NOT NULL DEFAULT 0'] as $c) $db->exec("ALTER TABLE bookings ADD COLUMN $c");
        $db->exec("CREATE TABLE payments(id INTEGER PRIMARY KEY, booking_id INTEGER NOT NULL REFERENCES bookings(id) ON DELETE CASCADE, kind TEXT NOT NULL, method TEXT NOT NULL, cents INTEGER NOT NULL, status TEXT NOT NULL,
            ref TEXT UNIQUE NOT NULL, intent TEXT NOT NULL DEFAULT '', created INTEGER NOT NULL, paid INTEGER);
            CREATE INDEX p_booking ON payments(booking_id);");
        $s = $db->prepare('INSERT OR IGNORE INTO settings(k,v) VALUES(?,?)');
        foreach (['mail_name' => 'Koert | Vezelay.eu', 'copy_to' => '', 'address' => '', 'city' => '', 'kwh_free' => '70', 'wood' => '800', 'rest_weeks' => '4', 'last_tick' => '0', 'reset' => ''] as $k => $v) $s->execute([$k, $v]);
        $db->exec("DELETE FROM settings WHERE k='cancel_published'; PRAGMA user_version=1;");
    }
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 2) $db->exec("INSERT OR IGNORE INTO settings(k,v) VALUES('pay_days','7'); PRAGMA user_version=2;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 3) $db->exec("DELETE FROM settings WHERE k IN ('stripe_key','stripe_hook'); INSERT OR IGNORE INTO settings(k,v) VALUES('mollie_key',''),('mollie_methods',''),('mollie_day',''); PRAGMA user_version=3;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 4) $db->exec("DELETE FROM settings WHERE k LIKE 'mollie!_%' ESCAPE '!'; INSERT OR IGNORE INTO settings(k,v) VALUES('stripe_key',''),('stripe_methods',''),('stripe_day',''),('stripe_hook',''); PRAGMA user_version=4;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 5) $db->exec("INSERT OR IGNORE INTO settings(k,v) VALUES('bic',''); PRAGMA user_version=5;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 6) $db->exec("INSERT OR IGNORE INTO settings(k,v) VALUES('siret',''); PRAGMA user_version=6;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 7) $db->exec("DELETE FROM settings WHERE k LIKE 'stripe!_%' ESCAPE '!'; DELETE FROM payments WHERE status<>'paid'; PRAGMA user_version=7;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 8) $db->exec("INSERT OR IGNORE INTO settings(k,v) VALUES('stripe_key',''),('stripe_methods',''),('stripe_day',''),('stripe_hook',''); PRAGMA user_version=8;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 9) $db->exec('CREATE TABLE IF NOT EXISTS logins(hash TEXT PRIMARY KEY, until INTEGER NOT NULL); PRAGMA user_version=9;');
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 10) $db->exec("INSERT OR IGNORE INTO settings(k,v) VALUES('ical_key',lower(hex(randomblob(32)))); PRAGMA user_version=10;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 11) $db->exec("ALTER TABLE bookings ADD COLUMN auto TEXT NOT NULL DEFAULT ''; INSERT OR IGNORE INTO settings(k,v) VALUES('backup_dir',''),('last_backup','0'); PRAGMA user_version=11;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 12) $db->exec('ALTER TABLE bookings ADD COLUMN channel_id INTEGER; PRAGMA user_version=12;');
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 13) $db->exec("INSERT OR IGNORE INTO settings(k,v) VALUES('google_verify',''),('geo_26',''),('geo_28',''); PRAGMA user_version=13;");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 14) {
        $db->exec("ALTER TABLE reviews ADD COLUMN tr TEXT NOT NULL DEFAULT '{}'");
        $s = $db->prepare('UPDATE reviews SET tr=? WHERE body=?'); // alleen reviews waarvan de tekst nog precies zo is
        foreach ((require ROOT . '/seed/data.php')['reviews'] as $r) $s->execute([json_encode($r[3], JSON_UNESCAPED_UNICODE), $r[2]]);
        $db->exec('PRAGMA user_version=14;');
    }
    $db->exec('COMMIT');
}

function seed(PDO $db): void {
    $s = require ROOT . '/seed/data.php';
    $ins = fn(string $sql, array $p) => $db->prepare($sql)->execute($p);
    foreach ($s['settings'] + ['secret' => bin2hex(random_bytes(32)), 'cron_key' => bin2hex(random_bytes(12))] as $k => $v) $ins('INSERT INTO settings VALUES(?,?)', [$k, (string)$v]);
    foreach ($s['prices'] as $d => $eur) $ins('INSERT INTO prices VALUES(?,?)', [$d, $eur * 100]);
    foreach ($s['reviews'] as $i => $r) $ins('INSERT INTO reviews(sort,name,date,body) VALUES(?,?,?,?)', [$i, ...array_slice($r, 0, 3)]);
    foreach ($s['photos'] as $i => $p) {
        [$house, $file, $alt] = $p;
        [$w, $h] = getimagesize(ROOT . "/public/assets/img/$file-1800.webp");
        $ins('INSERT INTO photos(house,file,w,h,sort,alt) VALUES(?,?,?,?,?,?)', [$house, "assets/img/$file", $w, $h, $i, json_encode(array_combine(array_keys(LANGS), $alt), JSON_UNESCAPED_UNICODE)]);
    }
    foreach (faq_seed() as $i => $d) $ins('INSERT INTO faq(sort,data) VALUES(?,?)', [$i, json_encode($d, JSON_UNESCAPED_UNICODE)]);
}
/** Vragen uit seed/faq.*.txt. Een kop is "rubriek| Vraag". */
function faq_seed(): array {
    $out = [];
    foreach (array_keys(LANGS) as $l) { $i = 0; foreach (read_texts(ROOT . "/seed/faq.$l.txt") as $k => $a) { [$c, $q] = array_map('trim', explode('|', (string)$k, 2)); $out[$i]['cat'] ??= $c; $out[$i++][$l] = ['q' => $q, 'a' => $a]; } }
    return $out;
}
