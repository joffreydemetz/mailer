# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5** and runs on 8.6, with Symfony 7.4 (from 7.4.27) or 8 (from 8.2.2). On PHP 8.2 to
8.4, stay on the 2.1 line (`^2.1`): it still gets fixes. The mails are the same.

### Keys that did nothing

Setting one of them is a `ConfigException`, and the mail is not sent: look for them in your config files.

| 2.x | 3.0.0 |
|---|---|
| `language` | drop it |
| `smtp.debug` | drop it: the SMTP conversation is in `$mailer->DebugInfos` |
| `dkim.identity` | drop it: the mail is signed as the domain |
| `content.style` | drop it |
| `mailchimp.tags`, `MailchimpConfig::setTags()` | the `tags` key of the mailer, `addTag()` or `addTags()` |

### `addAttachment()`

The unused `$encoding` is gone, and the type comes third:

```php
// 2.x
$mail->addAttachment($path, 'report.pdf', '', 'application/pdf');
// 3.0.0
$mail->addAttachment($path, 'report.pdf', 'application/pdf');
```

A call left as it was is a `ConfigException` (the type is no disposition). In `addAttachments()`, the
`encoding` key is ignored.

### Values given as text

A config read from an `.env` still works without a cast: `'587'` for the port, `'1'` or `'0'` for a switch.
One change: `'false'`, `'off'` and `'no'` are now false, where any text was true. Check a `localMode`,
`useFallback` or `smtp.auth` set that way.

### Also in 3.0.0

- The fluent methods declare `: static` and `send()` `: void`: a subclass that overrides one must declare it
  too.
- `declare(strict_types=1)` in every file. It applies to the package's own code: how your code calls it
  does not change.
- PHPUnit 13 for the package's own tests.

`ConfigException` still extends `\LogicException`, and the last of `setSMTP()` and `setMailchimp()` still decides
the transport.

## From 1.x to 2.0.0

Nothing changes in a consumer that only uses the facade: every 1.x property, setter, config key and exception is still there. What is different underneath:

- `symfony/mailer` is required; `phpmailer/phpmailer` and `mailchimp/transactional` are not used any more (`composer remove` them if nothing else needs them). Mailchimp needs `symfony/mailchimp-mailer`.
- `check()` messages: "Mailchimp needs an API key and symfony/mailchimp-mailer" and "SMTP needs a complete config (host, and user + pass when auth is on)" replace the two "... is required" ones.
- `SmtpException` is thrown (the README used to promise it; `Exception` was thrown).
- Mailchimp goes through Mandrill's SMTP endpoint: `mailchimp.user` is the SMTP username (optional).
- The MIME is Symfony's: the text alternative is nested in the mixed part with the attachments (mail clients showed both versions), the subject is RFC 2047-encoded, `Date` and `Message-ID` are generated when not set, `X-Priority: 1` only on an important mail.
- `DebugInfos` holds the SMTP conversation Symfony reports.
- DKIM signs as the domain (`i=@domain`); the `identity` key is not used.
- `type = 'sendmail'` / `'qmail'` are real sendmail transports (they used to go through `mail()`).
- `language` is kept and unused.
