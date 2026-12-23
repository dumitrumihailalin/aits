<?php

namespace App\Commands;

use App\Libraries\Company;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Sends one outreach email built from app/Views/emails/templates/<template>.php
 *
 *   php spark outreach:send factory_offline_en support@alinitservices.com
 *   php spark outreach:send factory_offline_en someone@firm.com --name Anna --company "Firm GmbH"
 *   php spark outreach:send factory_offline_en - --dry > preview.html   only prints the HTML
 *
 * A template sets $subject and prints the HTML body; see the templates folder.
 */
class OutreachSend extends BaseCommand
{
    protected $group       = 'AITS';
    protected $name        = 'outreach:send';
    protected $description = 'Send one outreach email from an email template (app/Views/emails/templates).';
    protected $usage       = 'outreach:send <template> <to> [--name <first name>] [--company <company>] [--dry]';

    public function run(array $params)
    {
        $template = $params[0] ?? '';
        $to       = $params[1] ?? Company::EMAIL;
        $file     = APPPATH . 'Views/emails/templates/' . basename($template) . '.php';

        if ($template === '' || ! is_file($file)) {
            CLI::error('Template not found. Available:');
            foreach (glob(APPPATH . 'Views/emails/templates/*.php') as $f) {
                CLI::write('  ' . basename($f, '.php'));
            }

            return EXIT_ERROR;
        }

        $unsubscribe = 'mailto:' . Company::EMAIL . '?subject=Unsubscribe';
        $vars = [
            'firstName'      => CLI::getOption('name') ?: 'Alin',
            'company'        => CLI::getOption('company') ?: 'Example Manufacturing Ltd',
            'senderName'     => 'Alin Dumitru',
            'senderTitle'    => 'Founder',
            'senderPhone'    => Company::phoneDisplay(Company::PHONE_E164, 'en'),
            'siteUrl'        => 'https://alinitservices.com/en',
            'contactUrl'     => 'https://alinitservices.com/en/contact',
            'unsubscribeUrl' => $unsubscribe,
        ];

        [$subject, $html] = $this->render($file, $vars);

        if (CLI::getOption('dry') !== null) {
            echo $html;

            return EXIT_SUCCESS;
        }

        $email = \Config\Services::email();
        $email->setTo($to);
        $email->setReplyTo(Company::EMAIL, $vars['senderName']);
        $email->setSubject($subject);
        $email->setMessage($html);
        $email->setAltMessage($this->plainText($html));
        $email->setHeader('List-Unsubscribe', '<' . $unsubscribe . '>');

        if (! $email->send(false)) {
            CLI::error('Send FAILED');
            CLI::write($email->printDebugger(['headers']));

            return EXIT_ERROR;
        }

        CLI::write("Sent \"{$subject}\" to {$to}", 'green');

        return EXIT_SUCCESS;
    }

    /** @return array{0: string, 1: string} subject and HTML */
    private function render(string $file, array $vars): array
    {
        $subject = '';
        extract($vars);
        ob_start();
        include $file;
        $html = (string) ob_get_clean();

        return [$subject, $html];
    }

    /** Plain-text part: keeps link targets so the text version stays clickable. */
    private function plainText(string $html): string
    {
        $html = preg_replace('/<a\s[^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/is', '$2 ($1)', $html);
        $html = preg_replace('/<(br|\/p|\/div)\b[^>]*>/i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text);

        return trim(preg_replace("/\n\s*\n+/", "\n\n", $text));
    }
}
