# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.1`: 2.1.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.1` branch.

### Requirements

- PHP 8.5 or higher.
- `symfony/mailer` and `symfony/mime` `^7.4.27 || ^8.0`.
- PHPUnit 13 for the test suite.

### Strict types

Every file declares `strict_types=1`. Values set through `set()`, `setProperties()` and the configs are no longer converted: `'port' => '587'` (a string), `'auth' => '1'` or a `localMode` read from the environment as a string are a `ConfigException`. Cast config values read from `.env` or a config store before setting them.

### Removed

- `Mailer::$language`, `SmtpConfig::$debug`, `DkimConfig::$identity`, `ContentConfig::$style`, `Attachment::$encoding`: they were not used. Setting one of these keys is a `ConfigException` (unknown key): drop it from your config.
- `MailchimpConfig::$tags` and `setTags()`: use `Mailer::addTag()` / `addTags()` or the `tags` key of the mailer.
- The `$encoding` argument of `addAttachment()` and the `encoding` key of an attachment: `addAttachment(string $path, string $name = '', string $type = '', string $disposition = '')`. A call that passes the type by position drops the `''` before it.

### Changed

- The fluent methods (`set()`, `setProperties()`, the `set*()`, `add*()` and `setAsImportant()`) declare `: static`, and `send()` declares `: void`. A subclass that overrides one must declare the same return type.
- Every method declares its parameter and return types.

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
