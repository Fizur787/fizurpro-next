<?php

namespace Modules\FizurSync\Listeners;

use App\Events\CustomerAfterCreatedEvent;
use Modules\FizurSync\Services\SyncService;

class SendCustomer
{
    public function handle( CustomerAfterCreatedEvent $event ): void
    {
        $c = $event->customer;
        // Without an email the POS makes one up (customer-12@this-site): never send that to the CRM.
        $host = preg_quote( (string) parse_url( (string) config( 'app.url' ), PHP_URL_HOST ), '/' );
        $email = preg_match( '/^customer-\d+@(' . $host . '|nexopos\.com)$/i', (string) $c->email ) ? '' : (string) $c->email;
        if ( SyncService::$muted || ( ! $email && ! $c->phone ) ) {
            return;
        }
        app( SyncService::class )->queue( 'pos-customer-' . $c->id, 'customer', [
            'name' => trim( $c->first_name . ' ' . $c->last_name ) ?: 'POS customer', 'email' => $email, 'phone' => (string) $c->phone,
        ] );
    }
}
