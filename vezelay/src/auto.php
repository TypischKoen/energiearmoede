<?php
declare(strict_types=1);

/** Mails rond het verblijf gaan overdag uit, niet midden in de nacht. */
function mail_time(): bool { $h = (int)date('G'); return $h >= 9 && $h < 21 || getenv('VEZELAY_NO_MAIL'); }
/** Zet een vinkje bij een boeking. Geeft alleen de eerste keer true, dus elke mail gaat één keer uit. */
function once(array $b, string $what): bool { return q("UPDATE bookings SET auto=auto||? WHERE id=? AND instr(auto,?)=0", [",$what,", $b['id'], ",$what,"])->rowCount() > 0; }
/** Voor aankomst, tijdens het verblijf en na vertrek. */
function stay_mails(): void {
    $now = today();
    foreach (rows("SELECT * FROM bookings WHERE status='paid' AND start<=? AND end>=?", [add_days($now, 3), add_days($now, -7)]) as $b) {
        $own = in_array($b['source'], OWN, true); $mail = (bool)filter_var($b['email'], FILTER_VALIDATE_EMAIL); $url = abs_url("beheer/boeking/{$b['id']}");
        if ($now <= $b['start']) {
            if (!fully_paid($b)) { if (once($b, 'open')) mail_owner("Let op: {$b['name']} heeft nog niet alles betaald", "{$b['name']} komt op " . fmt_date($b['start'], true, 'nl') . " in huis {$b['house']}, maar er staat nog " . money(grand($b) - received((int)$b['id']), 'nl') . " open. Tot het betaald is, ziet de gast de code van het kluisje niet.\nBel eventueel: {$b['phone']}\n\n$url"); }
            // Net alles betaald? Dan staat dezelfde link al in die mail.
            elseif ($mail && once($b, 'arrive') && !val('SELECT 1 FROM mails WHERE rcpt=? AND subject=? AND ts>?', [$b['email'], clean_line(t('mail.complete.subject', ['house' => house_name($b['house'], $b['lang'])], $b['lang']), 200), time() - 3 * 86400])) mail_guest($b, 'arrive');
        } elseif ($now < $b['end']) {
            if ($own && $mail && t('mail.during.body', [], $b['lang']) !== '' && once($b, 'during')) mail_guest($b, 'during');
        } elseif ($now > $b['end'] && $own) {
            if ($mail && once($b, 'after')) mail_guest($b, 'after');
            if (!$b['settled'] && $b['borg'] > 0 && received((int)$b['id']) > 0 && once($b, 'borg')) mail_owner("Borg terug: {$b['name']}", "{$b['name']} is op " . fmt_date($b['end'], true, 'nl') . " vertrokken uit huis {$b['house']}. De borg was " . money((int)$b['borg'], 'nl') . ".\n\nKijk naar de stroom, het hout en eventuele schade. Daarna kun je de borg terugbetalen.\n\n$url");
        }
    }
}
/** Elke nacht een kopie van de database en nieuwe foto's, buiten de openbare map. Dertig dagen, plus de eerste van elke maand een jaar lang. */
function nightly_backup(): ?string {
    $dir = setting('backup_dir'); if ($dir === '' || (int)date('G') < 3) return null;
    $file = "$dir/vezelay-" . today() . '.sqlite'; if (is_file($file)) return null;
    $old = umask(0077);
    try {
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Back-upmap kan niet worden gemaakt');
        @unlink("$file.nieuw"); db()->exec('VACUUM INTO ' . db()->quote("$file.nieuw"));
        $c = new PDO("sqlite:$file.nieuw"); $good = $c->query('PRAGMA integrity_check')->fetchColumn() === 'ok' && (int)$c->query('SELECT count(*) FROM bookings')->fetchColumn() === (int)val('SELECT count(*) FROM bookings'); $c = null;
        if (!$good) { unlink("$file.nieuw"); throw new RuntimeException('Back-up is niet goed'); }
        rename("$file.nieuw", $file);
        foreach (['uploads' => glob(ROOT . '/public/uploads/*.webp') ?: [], 'kluisje' => key_photos()] as $to => $fs) foreach ($fs as $f) { if (!is_dir("$dir/$to")) mkdir("$dir/$to", 0700); if (!is_file($x = "$dir/$to/" . basename($f)) && !copy($f, $x)) throw new RuntimeException('Foto niet gekopieerd'); }
        foreach (glob("$dir/vezelay-*.sqlite") ?: [] as $f) if (preg_match('/vezelay-(\d{4}-\d\d-(\d\d))\.sqlite$/', $f, $m) && $m[1] < add_days(today(), $m[2] === '01' ? -366 : -30)) unlink($f);
        set_setting('last_backup', (string)time());
    } finally { umask($old); }
    return $file;
}
