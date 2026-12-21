<?php
declare(strict_types=1);

/** Alleen gewone letters en geen komma: Namecheap weigert de mail anders ("Relaying not permitted"). */
function mail_from(string $address): string { return "Koert van der Velde <$address>"; }
function send_mail(string $to, string $subject, string $body, string $replyTo = ''): bool {
    $from = setting('email'); $subject = clean_line($subject, 200); $ok = false;
    if (filter_var($to, FILTER_VALIDATE_EMAIL) && filter_var($from, FILTER_VALIDATE_EMAIL) && !getenv('VEZELAY_NO_MAIL')) {
        $h = ['From' => mail_from($from), 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => '8bit'];
        if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $h['Reply-To'] = $replyTo;
        $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, $h, preg_match('/^[\w.+-]+@[\w.-]+$/', $from) ? "-f$from" : '');
    }
    q('INSERT INTO mails(rcpt,subject,body,ok,ts) VALUES(?,?,?,?,?)', [$to, $subject, $body, $ok ? 1 : 0, time()]);
    return $ok;
}
function quote_text(array $b, string $l): string {
    $o = '';
    foreach (json_decode($b['quote'], true) as $x) $o .= '- ' . t('line.' . $x['k'], ['n' => $x['n']], $l) . ': ' . money($x['cents'], $l) . "\n";
    return $o . t('quote.total', [], $l) . ': ' . money((int)$b['total'], $l) . "\n" . t('quote.borg', [], $l) . ': ' . money((int)$b['borg'], $l);
}
/** Mail naar de gast bij elke statuswissel, in de taal van de gast. */
function mail_status(array $b): void {
    $l = $b['lang'];
    $p = ['name' => $b['name'], 'house' => house_name($b['house'], $l), 'from' => fmt_date($b['start'], true, $l), 'to' => fmt_date($b['end'], true, $l), 'quote' => quote_text($b, $l),
        'down' => money((int)$b['down'], $l), 'iban' => setting('iban'), 'holder' => setting('iban_name'), 'ref' => 'V' . $b['id'], 'hours' => setting('hold_hours'),
        'link' => abs_url("$l/b/{$b['token']}"), 'cancel' => t('terms.cancel', [], $l), 'phone' => setting('phone')];
    send_mail($b['email'], t("mail.{$b['status']}.subject", $p, $l), t("mail.{$b['status']}.body", $p, $l) . "\n\n" . t('mail.sign', $p, $l), setting('email'));
}
function mail_owner(array $b): void {
    send_mail(setting('email'), "Nieuwe aanvraag: huis {$b['house']}, {$b['start']}", "{$b['name']} wil huis {$b['house']} van {$b['start']} tot {$b['end']}.\nPersonen: {$b['adults']} volwassenen, {$b['children']} kinderen\nE-mail: {$b['email']}\nTelefoon: {$b['phone']}\n\n{$b['message']}\n\n" . quote_text($b, 'nl') . "\n\nGoedkeuren of afwijzen:\n" . abs_url("beheer/boeking/{$b['id']}"), $b['email']);
}
