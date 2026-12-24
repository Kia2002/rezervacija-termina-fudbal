<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Console\Command;

class FinishPastReservations extends Command
{
    protected $signature = 'reservations:finish';

    protected $description = 'Oznacava prosle aktivne rezervacije kao zavrsene';

    public function handle(): int
    {
        $count = Reservation::active()
            ->where('ends_at', '<=', now())
            ->update(['status' => ReservationStatus::Finished]);

        $this->info("Zavrseno rezervacija: {$count}");

        return self::SUCCESS;
    }
}
