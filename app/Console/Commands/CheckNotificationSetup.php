<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckNotificationSetup extends Command
{
    protected $signature = 'notifications:check-setup';
    protected $description = 'Check local notification settings without contacting providers';

    public function handle(): int
    {
        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport");
        $checks = [
            'Philippine calendar' => config('app.timezone') === 'Asia/Manila',
            'IPROG HTTPS endpoint and token present' => str_starts_with((string) config('services.iprog_sms.base_url'), 'https://')
                && filled(config('services.iprog_sms.api_token')),
            'Mail transport can send externally' => filled($transport) && !in_array($transport, ['log', 'array'], true),
            'Mail sender configured' => (bool) filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL),
        ];
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? 'OK  ' : 'CHECK  ').$label);
        }
        $this->info('These checks do not authenticate to providers or confirm cron execution or delivery.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
