<?php

namespace App\Console\Commands;

use App\Services\EventStatusService;
use Illuminate\Console\Command;

class CloseRegistrations extends Command
{
    protected $signature = 'events:close-registrations';

    protected $description = 'Закрывает регистрацию на мероприятиях, у которых истёк период регистрации';

    public function handle(EventStatusService $statuses): int
    {
        $count = $statuses->closeExpired();
        $this->info("Обработано мероприятий: {$count}");

        return self::SUCCESS;
    }
}