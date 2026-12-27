<?php

declare(strict_types=1);

require_once realpath(__DIR__ . '/../vendor/autoload.php');

use Symfony\Component\Dotenv\Dotenv;
use JDZ\Mailer\Mailer as jMailer;

(new Dotenv())->loadEnv(__DIR__ . '/../.env');

try {
    $mail = new jMailer();

    $mail->setProperties([
        'localMode' => true,
        'useFallback' => false,
        'domain' => $_ENV['MAIL_DOMAIN'] ?? 'localhost',
        'timestamp' => (new \DateTime())->format(\DATE_RFC3339),
        'charset' => 'utf-8',
    ]);

    $mail->content->setProperties([
        'isHtml' => true,
        'maxMailContentWidth' => 600,
        'template' => \file_get_contents(__DIR__ . '/template.html'),
        'content' => \file_get_contents(__DIR__ . '/mail.html'),
        'altBodyFormatter' => new \JDZ\Mailer\AltBody\BasicAltBody(),
    ]);

    $mail->setSMTP([
        'port' => (int) ($_ENV['SMTP_PORT'] ?? 587),
        'auth' => filter_var($_ENV['SMTP_AUTH'] ?? true, FILTER_VALIDATE_BOOLEAN),
        'host' => $_ENV['SMTP_HOST'] ?? '',
        'user' => $_ENV['SMTP_USER'] ?? '',
        'pass' => $_ENV['SMTP_PASS'] ?? '',
        'secure' => $_ENV['SMTP_SECURE'] ?? 'tls',
    ]);

    // $mail->setDKIM([
    //     'selector' => 'mail',
    //     'private' => 'file:///path/to/dkim-private.pem',
    //     'passphrase' => '',
    // ]);

    $mail->setFrom('johndoe@test.com', 'John Doe');

    $mail->addRecipient('joe@test.com', 'Joe');
    $mail->addRecipient('jen@test.com', 'Jen');

    $mail->addCc('joe2@test.com', 'Joe CC');
    $mail->addBcc('joe3@test.com', 'Joe BCC');

    $mail->addRecipients([
        ['email' => 'jack@test.com', 'name' => 'Joe'],
        ['email' => 'cindy@test.com', 'name' => 'Cindy'],
    ]);

    //$mail->setNoReply('no-reply@test.com', 'No Reply');
    $mail->addReplyTo('johndoe@test.com', 'John Doe');
    $mail->addReplyTo('janedoe@test.com', 'Jane Doe');

    //$mail->addReplyTos([
    //    ['email' => 'johndoe@test.com', 'name' => 'John Doe'],
    //    ['email' => 'janedoe@test.com', 'name' => 'Jane Doe'],
    //]);

    //$mail->addAttachments([]);

    /**
     * OR
     */
    /* $mail->setProperties([
        'localMode' => true,
        'useFallback' => false,
        'domain' => '',
        'timestamp' => (new \DateTime())->format(\DATE_RFC3339),
        'charset' => 'utf-8',
        'content' => [
            'isHtml' => true,
            'maxMailContentWidth' => 600,
            'template' => '',
            'content' => '',
            //'Body' => '',
            //'AltBody' => '',
        ],
        'smtp' => [],
        'dkim' => [],
        'from' => ['email' => 'johndoe@test.com', 'name' => 'John Doe'],
        'noReply' => ['email' => '', 'name' => ''],
        //'recipient' => ['email' => '', 'name' => ''],
        //'replyTo' => ['email' => '', 'name' => ''],
        'cc' => ['email' => '', 'name' => ''],
        'bcc' => ['email' => '', 'name' => ''],
        'recipients' => [
            ['email' => 'jack@test.com', 'name' => 'Joe'],
            ['email' => 'cindy@test.com', 'name' => 'Cindy'],
        ],
        'replyTos' => [
            ['email' => 'johndoe@test.com', 'name' => 'John Doe'],
            ['email' => 'janedoe@test.com', 'name' => 'Jane Doe'],
        ],
        'ccs' => [
            ['email' => 'joe2@test.com', 'name' => 'Joe CC'],
            ['email' => '', 'name' => ''],
        ],
        'bccs' => [
            ['email' => 'joe3@test.com', 'name' => 'Joe BCC'],
        ],
        'attachments' => [],
    ]);*/

    $mail->send();

    echo 'Email sent. ';
} catch (\JDZ\Mailer\Exception\ConfigException $e) {
    echo 'Mail could not be sent. ';
    echo 'Bad configuration. ';
    echo $e->getMessage();
} catch (\JDZ\Mailer\Exception\SmtpException $e) {
    echo 'Mail could not be sent. ';
    echo 'SMTP error. ';
    echo $e->getMessage();
} catch (\JDZ\Mailer\Exception\Exception $e) {
    echo 'Mail could not be sent. ';
    echo 'Mailer error. ';
    echo $e->getMessage();
}
