<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark mail:test you@example.com
 * Sends one message through the configured SMTP and prints the SMTP dialogue.
 * php spark mail:test you@example.com --presentation ro   sends the client presentation email instead
 * php spark mail:test - --presentation ro --dry > out.html  only prints its HTML
 */
class MailTest extends BaseCommand
{
    protected $group       = 'AITS';
    protected $name        = 'mail:test';
    protected $description = 'Send a test email through the configured SMTP server and show the debug output.';
    protected $usage       = 'mail:test <to> [--presentation <locale>] [--dry]';

    public function run(array $params)
    {
        $to = $params[0] ?? config('Email')->fromEmail;

        $locale = CLI::getOption('presentation');
        $email  = \Config\Services::email();
        $email->setTo($to);
        if (is_string($locale)) {
            $html = view('emails/aits_modules', ['locale' => $locale, 'name' => null]);
            if (CLI::getOption('dry') !== null) {
                echo $html;

                return;
            }
            $email->setSubject(lang('Campaign.subject', [], $locale));
            $email->setMessage($html);
        } else {
            $email->setSubject('AITS SMTP test ' . date('Y-m-d H:i:s'));
            $email->setMessage('<p>SMTP test from <strong>php spark mail:test</strong>.</p>');
        }

        if ($email->send(false)) {
            CLI::write('Sent to ' . $to, 'green');
        } else {
            CLI::error('Send FAILED');
        }
        CLI::write($email->printDebugger(['headers']));
    }
}
