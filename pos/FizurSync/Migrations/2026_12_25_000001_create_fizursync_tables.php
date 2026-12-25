<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if ( ! Schema::hasTable( 'fizursync_outbox' ) ) {
            Schema::create( 'fizursync_outbox', function ( Blueprint $table ) {
                $table->id();
                $table->string( 'event_id', 80 )->unique();
                $table->string( 'path', 40 );
                $table->text( 'payload' );
                $table->unsignedInteger( 'attempts' )->default( 0 );
                $table->string( 'last_error', 250 )->nullable();
                $table->dateTime( 'sent_at' )->nullable()->index();
                $table->timestamps();
            } );
        }
        if ( ! Schema::hasTable( 'fizursync_inbox' ) ) {
            Schema::create( 'fizursync_inbox', function ( Blueprint $table ) {
                $table->id();
                $table->string( 'event_id', 80 )->unique();
                $table->timestamps();
            } );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists( 'fizursync_outbox' );
        Schema::dropIfExists( 'fizursync_inbox' );
    }
};
