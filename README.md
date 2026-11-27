# tempmail-nl/sdk

Test inboxes for your e2e tests: create an inbox, wait for the mail, assert on links and codes, check the
deliverability score. PHP 8.1+, ext-curl. Docs: https://tempmail.nl/docs/api

```sh
composer require --dev tempmail-nl/sdk
export TEMPMAIL_API_KEY=...
```

```php
use TempmailNl\Expect;
use TempmailNl\Tempmail;

$tm = new Tempmail();
$inbox = $tm->createInbox();
$this->post('/register', ['email' => $inbox->address]);
$mail = $inbox->waitForMessage(subject: 'Confirm');
$link = Expect::link($mail, '#/verify#');
Expect::scoreAtLeast($tm->getReport($mail['id']), 8);
$inbox->delete();
```

MIT licensed, by Elayne B.V.
