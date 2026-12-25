<?php

namespace Modules\FizurSync\Console\Commands;

use Illuminate\Console\Command;
use Modules\FizurSync\Services\SyncService;

class RetryCommand extends Command
{
    protected $signature = 'fizursync:retry';

    protected $description = 'Send stock changes and customers that could not be delivered earlier.';

    public function handle( SyncService $sync ): int
    {
        $done = $sync->flush( 100 );
        $this->line( "Sent {$done[ 'sent' ]}, failed {$done[ 'failed' ]}" );

        return $done[ 'failed' ] ? self::FAILURE : self::SUCCESS;
    }
}
