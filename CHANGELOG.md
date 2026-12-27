# Changelog

## 3.0.0 — 2026-12-27

PHP >= 8.5, tested on 8.5 and 8.6, with Symfony 7.4 and 8. The mails are the same. The 2.1 line stays open for
fixes on PHP 8.2 to 8.4. How to move: [UPGRADE.md](UPGRADE.md).

### Added

- `ExceptionInterface`, on every exception of the package: one `catch` for all of them, `ConfigException`
  included.
- Symfony 8 is accepted, from 8.2.2 (earlier releases have security advisories).

### Changed

- A switch given as text is read: `'false'`, `'off'` and `'no'` are false. They were true, as any text is for
  PHP. A text that is not a switch is a `ConfigException`.
- `addAttachment()` loses its third argument, `$encoding`, which was not used. A disposition other than
  `attachment` and `inline` is a `ConfigException`, so a call left as it was is refused.
- The fluent methods declare `: static`, `send()` `: void`.
- `declare(strict_types=1)` in every file.

### Removed

- What did nothing: `Mailer::$language`, `SmtpConfig::$debug`, `DkimConfig::$identity`,
  `ContentConfig::$style`, `Attachment::$encoding`, `MailchimpConfig::$tags` and `setTags()`. Setting one of
  these keys is a `ConfigException`.

### Tests

- PHPUnit 13.

## 2.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 3.0.0 changes.

- `set()` / `setProperties()`: a value of the wrong shape is a `ConfigException` naming the key. An address key (`from`, `noReply`, `recipient`, `replyTo`, `cc`, `bcc`) needs `['email' => string, 'name' => string]`, a config key (`content`, `smtp`, `dkim`, `mailchimp`) and a list key (`recipients`, `replyTos`, `ccs`, `bccs`, `attachments`, `tags`) an array, a property a value of its type. It was a `TypeError`, or a warning and a skipped entry.
- An empty value (`null`, `false`, `''`) of those keys sets nothing; so does `[]` for an address key. `'noReply' => false` used to be a `TypeError`.
- `addRecipients()`, `addReplyTos()`, `addCcs()`, `addBccs()`, `addAttachments()` and `addTags()` check each entry the same way.
- `Config::set()` turns a `TypeError` into a `ConfigException` (`'port' => 'abc'`); `Config::setProperties()` returns `$this`, like `Mailer::setProperties()`.
- `SmtpConfig::check()` refuses a host holding `/`, `?`, `#`, `@`, `:` or a space: it went into the DSN as is, and could change the host, the port or the options.
- `Address` and `BasicAltBody` also trim the form feed `\f`, on every PHP version (PHP 8.6's `trim()` does, 8.2–8.5 did not).
- `BasicAltBody`: when the head/style/script removal fails (PCRE backtrack limit), the html is kept and its tags stripped. It gave an empty text alternative and a deprecation.
- Deprecated, not used, removed in 3.0.0: `Mailer::$language`, `SmtpConfig::$debug`, `DkimConfig::$identity`, `MailchimpConfig::$tags` and `setTags()` (use `Mailer::addTag()`), `ContentConfig::$style`, `Attachment::$encoding` and the `$encoding` argument.
- Docblocks on every class and method; `setMailchimp()` without a key, `localMode` and the `ConfigException` hierarchy documented.
- soundasleep/html2text: 2.0.0 has no `char_set` option, so `SoundasleepAltBody` threw on every conversion with it. composer.json now conflicts with `<2.1` and requires `^2.1` in dev.
- composer.json description and keywords. PHPUnit fails on a deprecation.
- Examples: the unused keys gone; `mail.php` reads its SMTP settings from `.env` like the others, its DKIM block commented, no `exit()`.

## 2.0.1 — 2026-12-19

- symfony/mailer and symfony/mime floors raised to 7.4.27 (bare-LF SMTP smuggling, STARTTLS reply injection, address and display-name advisories).
- With DKIM on, an unreadable attachment is a `JDZ\Mailer\Exception\Exception`, as `send()` promises, not Symfony's raw exception.

## 2.0.0 — 2026-10-11

- On symfony/mailer: `DsnBuilder` (configs → DSN, `failover()` with `useFallback`, a `dsn` property to bypass the configs), `EmailBuilder` (facade → `Email`, Mandrill `X-MC-*` headers, DKIM through `DkimSigner`).
- `SmtpException` thrown on a transport failure; a rejected Mandrill recipient is a `MailchimpException`.
- The senders, PHPMailer, the Mailchimp API client and the hand-rolled MIME are gone. See [UPGRADE.md](UPGRADE.md).

## 1.0.11 — 2026-10-10

- SoundasleepAltBody needs soundasleep/html2text 2.x (in fact 2.1, see 2.1.0).
- A Mailchimp API error throws a `MailchimpException`; a nameless Reply-To is the bare address.
- Native mails: the mailer's subject (MIME-encoded), a closed multipart body, 8bit, a Date header, priority only when important, named base64 attachments.
- With `useFallback`, a failed config check drops its transport; the DKIM identity defaults to the sender address.
- Tests for the senders, `check()` and `set()`.

## 1.0.10 — 2026-07-17

- Native mail: the Reply-To header and the quoting of attachment file names.

## 1.0.9 — 2026-04-09

- README, examples and unit tests.

## 1.0.8 — 2025-07-09

- Mailchimp attachments.

## 1.0.7 — 2025-05-21

- Mailchimp tags.

## 1.0.6 — 2025-05-21

- Tags.

## 1.0.5 — 2025-05-16

- Mailchimp support (also tagged 1.0.3).

## 1.0.4 — 2025-03-06

- The email content was not set properly.

## 1.0.2 — 2025-01-06

- Template handling.

## 1.0.1 — 2025-01-02

- Fixes.

## 1.0.0 — 2024-12-13

- First release.
