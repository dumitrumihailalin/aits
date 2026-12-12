<?php

use CodeIgniter\Email\Email;

if (! function_exists('mail_log')) {
    /**
     * One line per email event in writable/logs/mail-YYYY-MM-DD.log. Kept apart
     * from the main log because production only records errors there, so a
     * successful send (or one never attempted) would otherwise leave no trace.
     */
    function mail_log(string $line): void
    {
        @file_put_contents(
            WRITEPATH . 'logs/mail-' . date('Y-m-d') . '.log',
            date('Y-m-d H:i:s') . ' ' . $line . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}

if (! function_exists('send_mail')) {
    /**
     * Sends the message and records the outcome. CodeIgniter's send() returns
     * false instead of throwing, so without this a refused password or a
     * suspended mailbox leaves no trace.
     */
    function send_mail(Email $email, string $context): bool
    {
        $to = implode(',', (array) (fn () => $this->recipients)->call($email));

        if ($email->send(false)) {
            mail_log("OK   [{$context}] to={$to}");
            $email->clear();

            return true;
        }

        $debug = preg_replace('/\s+/', ' ', trim(strip_tags($email->printDebugger([]))));
        preg_match_all('/\b[45]\d\d [^:]{0,160}/', $debug, $codes);
        mail_log("FAIL [{$context}] to={$to} " . implode(' | ', array_unique($codes[0])));
        log_message('error', 'Email failed [' . $context . '] to ' . $to . ': ' . $debug);
        $email->clear();

        return false;
    }
}
