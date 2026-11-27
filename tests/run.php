<?php

// Dependency-free checks: php sdk/php/tests/run.php
spl_autoload_register(fn ($c) => str_starts_with($c, 'TempmailNl\\') && require __DIR__.'/../src/'.substr($c, 11).'.php');

use TempmailNl\Expect;
use TempmailNl\Tempmail;
use TempmailNl\TempmailException;

$ok = fn (bool $c, string $what) => $c ? print ("ok - {$what}\n") : (print "FAIL - {$what}\n") && exit(1);
$message = ['id' => '01j', 'subject' => 'Bevestig', 'links' => ['https://app.example/verify?t=1'], 'codes' => ['482913'], 'auth' => ['verdict' => 'pass']];

$calls = [];
$responses = [[201, '{"data":{"address":"test-a@acme.nmail.nl"}}'], [204, ''], [200, json_encode(['data' => $message])]];
$client = new Tempmail('k', 'https://tm.test', function ($method, $url, $headers, $body) use (&$calls, &$responses) {
    $calls[] = compact('method', 'url', 'headers', 'body');

    return array_shift($responses);
});
$mail = $client->createInbox()->waitForMessage(subject: 'Bevestig', timeout: 30);
$ok($mail['id'] === '01j', 'wait returns the message after a 204');
parse_str(parse_url($calls[2]['url'], PHP_URL_QUERY), $q);
$ok($q['to'] === 'test-a@acme.nmail.nl' && $q['timeout'] === '25' && $q['subject'] === 'Bevestig', 'wait query');
$ok($calls[0]['headers']['Authorization'] === 'Bearer k' && $calls[0]['body'] === '[]', 'auth header and empty body');

$ok(Expect::link($message, '#/verify#') === 'https://app.example/verify?t=1', 'link by regex');
$ok(Expect::code($message, 6) === '482913', 'code');
try {
    Expect::scoreAtLeast(['score' => 6.5, 'checks' => [['status' => 'fail', 'title' => 'DMARC fails.', 'fix' => 'Fix it.']]], 8);
    $ok(false, 'score assertion throws');
} catch (TempmailException $e) {
    $ok(str_contains($e->getMessage(), "6.5/10 is below 8:\n- [fail] DMARC fails. Fix it."), 'score assertion message');
}
$fail = new Tempmail('k', 'https://tm.test', fn () => [403, '{"message":"Test inboxes are part of the Dev and Team plans."}']);
try {
    $fail->createInbox();
} catch (TempmailException $e) {
    $ok($e->status === 403 && str_contains($e->getMessage(), 'Dev and Team'), 'error status and message');
}
