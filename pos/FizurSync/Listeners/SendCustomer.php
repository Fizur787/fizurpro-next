<?php

namespace Modules\FizurSync\Listeners;

use App\Events\CustomerAfterCreatedEvent;
use Modules\FizurSync\Services\SyncService;

class SendCustomer
{
    public function handle( CustomerAfterCreatedEvent $event ): void
    {
        $c = $event->customer;
        if ( SyncService::$muted || ( ! $c->email && ! $c->phone ) ) {
            return;
        }
        app( SyncService::class )->queue( 'pos-customer-' . $c->id, 'customer', [
            'name' => trim( $c->first_name . ' ' . $c->last_name ) ?: 'POS customer', 'email' => (string) $c->email, 'phone' => (string) $c->phone,
        ] );
    }
}
