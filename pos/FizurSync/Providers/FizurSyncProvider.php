<?php

namespace Modules\FizurSync\Providers;

use App\Classes\Hook;
use App\Crud\CustomerCrud;
use App\Events\BeforeSignInEvent;
use App\Events\CustomerAfterCreatedEvent;
use App\Events\RenderFooterEvent;
use App\Exceptions\NotAllowedException;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/** Small changes that make the POS easier and safer for a shop owner. */
class FizurSyncProvider extends ServiceProvider
{
    const TRIES = 5; // wrong passwords allowed per minute

    public function boot(): void
    {
        // New customers start in the default (Walk-in) group. It can still be changed on the form.
        Hook::addFilter( CustomerCrud::class . '@getForm', function ( $form ) {
            foreach ( $form[ 'tabs' ][ 'general' ][ 'fields' ] ?? [] as $i => $field ) {
                if ( ( $field[ 'name' ] ?? '' ) === 'group_id' && empty( $field[ 'value' ] ) ) {
                    $form[ 'tabs' ][ 'general' ][ 'fields' ][ $i ][ 'value' ] = (int) ns()->option->get( 'ns_customers_default_group' ) ?: '';
                }
            }

            return $form;
        } );

        // "Customer saved": kept in the session and shown on the page that opens after saving.
        Event::listen( CustomerAfterCreatedEvent::class, function ( $event ) {
            if ( ! app()->runningInConsole() && request()->hasSession() ) {
                request()->session()->put( 'fizursync_saved', trim( $event->customer->first_name . ' ' . $event->customer->last_name ) );
            }
        } );
        Event::listen( RenderFooterEvent::class, function ( $event ) {
            $name = request()->hasSession() ? request()->session()->pull( 'fizursync_saved' ) : null;
            if ( $name ) {
                $event->output->addOutput( '<div role="status" id="fz-saved" style="position:fixed;top:20px;left:50%;transform:translateX(-50%);z-index:9999;padding:14px 24px;border-radius:8px;background:#15803d;color:#fff;font-size:17px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,.3)">&#10003; Customer saved: ' . e( $name ) . '</div><script>setTimeout(function(){var e=document.getElementById("fz-saved");if(e)e.remove();},8000);</script>' );
            }
        } );

        // At most five wrong passwords a minute for one username from one connection.
        $key = fn( $username ) => 'fizursync-login|' . Str::lower( (string) $username ) . '|' . request()->ip();
        Event::listen( BeforeSignInEvent::class, function ( $event ) use ( $key ) {
            $k = $key( $event->request->input( 'username' ) );
            if ( RateLimiter::tooManyAttempts( $k, self::TRIES ) ) {
                throw new NotAllowedException( 'Too many wrong passwords. Please wait ' . RateLimiter::availableIn( $k ) . ' seconds and try again.' );
            }
        } );
        Event::listen( Failed::class, fn( $event ) => RateLimiter::hit( $key( $event->credentials[ 'username' ] ?? '' ), 60 ) );
        Event::listen( Login::class, fn( $event ) => RateLimiter::clear( $key( $event->user->username ?? '' ) ) );
    }
}
