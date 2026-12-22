<?php
declare(strict_types=1);

/** Afzender met naam tussen aanhalingstekens. Alleen gewone letters en geen komma: Namecheap weigert de mail anders ("Relaying not permitted"). */
function mail_from(string $address): string { return '"' . trim(preg_replace('/[^A-Za-z0-9 .|&-]/', '', setting('mail_name'))) . "\" <$address>"; }
/** Alles gaat uit vanaf het adres in de instellingen. Van mail aan gasten gaat een blinde kopie naar copy_to; mail aan onszelf stuurt de mailbox al door. */
function send_mail(string $to, string $subject, string $body, string $replyTo = '', bool $keep = true, string $html = ''): bool {
    $from = setting('email'); $subject = clean_line($subject, 200); $ok = false;
    if (filter_var($to, FILTER_VALIDATE_EMAIL) && filter_var($from, FILTER_VALIDATE_EMAIL) && !getenv('VEZELAY_NO_MAIL')) {
        $h = ['From' => mail_from($from), 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => '8bit'];
        if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $h['Reply-To'] = $replyTo;
        if ($to !== $from && filter_var(setting('copy_to'), FILTER_VALIDATE_EMAIL)) $h['Bcc'] = setting('copy_to');
        $send = $body; if ($html !== '') { $x = 'deel-' . bin2hex(random_bytes(12)); $h['Content-Type'] = "multipart/alternative; boundary=\"$x\""; $send = ''; foreach (['plain' => $body, 'html' => $html] as $k => $v) $send .= "--$x\r\nContent-Type: text/$k; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($v)); $send .= "--$x--\r\n"; }
        $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $send, $h, preg_match('/^[\w.+-]+@[\w.-]+$/', $from) ? "-f$from" : '');
    }
    q('INSERT INTO mails(rcpt,subject,body,ok,ts) VALUES(?,?,?,?,?)', [$to, $subject, $keep ? $body : '(niet bewaard)', $ok ? 1 : 0, time()]);
    return $ok;
}
function quote_text(array $b, string $l): string {
    $o = '';
    foreach (json_decode($b['quote'], true) as $x) $o .= '- ' . t('line.' . $x['k'], ['n' => $x['n']], $l) . ': ' . money($x['cents'], $l) . "\n";
    return $o . t('quote.total', [], $l) . ': ' . money((int)$b['total'], $l) . "\n" . t('quote.borg', [], $l) . ': ' . money((int)$b['borg'], $l) . "\n" . t('quote.grand', [], $l) . ': ' . money(grand($b), $l);
}
/** Mail naar de gast, in de taal van de gast. $key is de status of complete, rest, late, refund. */
/** Alles wat er in een tekst voor een gast ingevuld kan worden. */
function guest_vars(array $b, array $more = []): array {
    $l = $b['lang']; $left = max(0, grand($b) - received((int)$b['id']));
    return $more + ['name' => $b['name'], 'house' => house_name($b['house'], $l), 'from' => fmt_date($b['start'], true, $l), 'to' => fmt_date($b['end'], true, $l), 'quote' => quote_text($b, $l), 'left' => money($left, $l),
        'restdate' => fmt_date(max(rest_date($b), today()), true, $l), 'hours' => setting('hold_hours'), 'paydate' => $b['expires'] ? fmt_date(date('Y-m-d', (int)$b['expires']), true, $l) : '', 'link' => abs_url("$l/b/{$b['token']}"), 'contract' => contract_mail($b['contract']), 'phone' => setting('phone'), 'mail' => 1, 'eigen' => in_array($b['source'], OWN, true) ? 1 : 0];
}
function mail_guest(array $b, string $key, array $more = []): bool {
    if ($b['email'] === '') return false;
    $l = $b['lang']; $p = guest_vars($b, $more);
    $m = is_story($key) ? $key : "mail.$key"; $body = preg_replace('/\n{3,}/', "\n\n", t("$m.body", $p, $l)); if (is_story($key)) $body = mail_plain($body);
    $off = is_story($key) ? "\n\n" . t('story.off.link', [], $l) . ": {$p['link']}#verhalen" : '';
    return send_mail($b['email'], t("$m.subject", $p, $l), t("$m.head", $p, $l) . "\n\n$body\n\n" . t('mail.sign', $p, $l) . $off, setting('email'), true, mail_guest_html($b, $key, $p));
}
/** Mail aan onszelf, met een grote knop in plaats van de link naar het beheer. */
function mail_owner(string $subject, string $body, string $replyTo = ''): bool { return send_mail(setting('email'), $subject, $body, $replyTo, true, mail_owner_html($subject, $body)); }
function mail_request(array $b): void {
    mail_owner("Nieuwe aanvraag: {$b['name']}, huis {$b['house']}, " . fmt_date($b['start'], true, 'nl'), "{$b['name']} wil huis {$b['house']} van " . fmt_date($b['start'], true, 'nl') . ' tot ' . fmt_date($b['end'], true, 'nl') . ".\nPersonen: {$b['adults']} volwassenen, {$b['children']} kinderen\nE-mail: {$b['email']}\nTelefoon: {$b['phone']}\n\n{$b['message']}\n\n" . quote_text($b, 'nl') . "\n\nBekijken en goedkeuren:\n" . abs_url("beheer/boeking/{$b['id']}"), $b['email']);
}
