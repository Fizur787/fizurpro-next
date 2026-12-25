<?php

namespace Modules\FizurSync\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Settings come from .env: FIZURSYNC_URL (…/wp-json/fizurpro-pos/v1) and FIZURSYNC_SECRET.
 * Do not run config:cache on this installation, or env() will read nothing.
 */
class SyncService
{
    /** True while a change from the shop is being applied, so it is not sent straight back. */
    public static bool $muted = false;

    private static bool $flushRegistered = false;

    public function sign( string $time, string $body ): string
    {
        return hash_hmac( 'sha256', $time . '.' . $body, (string) env( 'FIZURSYNC_SECRET' ) );
    }

    public function valid( ?string $time, ?string $signature, string $body ): bool
    {
        return strlen( (string) env( 'FIZURSYNC_SECRET' ) ) >= 32
            && ctype_digit( (string) $time )
            && abs( time() - (int) $time ) <= 300
            && hash_equals( $this->sign( (string) $time, $body ), (string) $signature );
    }

    public function call( string $method, string $path, string $body = '' ): \Illuminate\Http\Client\Response
    {
        $time = (string) time();
        $request = Http::timeout( 12 )->withHeaders( [ 'X-FZ-Time' => $time, 'X-FZ-Signature' => $this->sign( $time, $body ) ] );
        $url = rtrim( (string) env( 'FIZURSYNC_URL' ), '/' ) . '/' . $path;

        return $method === 'GET' ? $request->get( $url ) : $request->withBody( $body, 'application/json' )->post( $url );
    }

    /** Saved with the sale itself, sent once the request is finished: a cancelled sale is never sent. */
    public function queue( string $eventId, string $path, array $payload ): void
    {
        DB::table( 'fizursync_outbox' )->insertOrIgnore( [
            'event_id' => $eventId, 'path' => $path, 'payload' => json_encode( $payload + [ 'event_id' => $eventId ] ),
            'created_at' => now(), 'updated_at' => now(),
        ] );
        if ( ! self::$flushRegistered ) {
            self::$flushRegistered = true;
            app()->terminating( function () {
                self::$flushRegistered = false;
                $this->flush();
            } );
        }
    }

    /** Sends waiting messages, oldest first. The shop ignores an event it has already applied. */
    public function flush( int $limit = 25 ): array
    {
        $done = [ 'sent' => 0, 'failed' => 0 ];
        foreach ( DB::table( 'fizursync_outbox' )->whereNull( 'sent_at' )->orderBy( 'id' )->limit( $limit )->get() as $row ) {
            try {
                $response = $this->call( 'POST', $row->path, $row->payload );
                $error = $response->successful() && $response->json( 'ok' ) ? null : 'HTTP ' . $response->status() . ' ' . $response->json( 'error', '' );
            } catch ( \Throwable $e ) {
                $error = $e->getMessage();
            }
            DB::table( 'fizursync_outbox' )->where( 'id', $row->id )->update( [
                'attempts' => $row->attempts + 1, 'last_error' => $error === null ? null : mb_substr( $error, 0, 250 ),
                'sent_at' => $error === null ? now() : null, 'updated_at' => now(),
            ] );
            $done[ $error === null ? 'sent' : 'failed' ]++;
            if ( $error !== null ) {
                break; // keep the order; the scheduled retry picks it up
            }
        }

        return $done;
    }
}
