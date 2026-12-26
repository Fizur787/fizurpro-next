<?php

namespace Modules\FizurSync\Console\Commands;

use App\Models\Customer;
use App\Models\Role;
use App\Services\CustomerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\FizurSync\Services\SyncService;

class PrepareCommand extends Command
{
    protected $signature = 'fizursync:prepare';

    protected $description = 'First settings for a shop in Bangladesh: taka, Dhaka time, take-away sales and a walk-in customer.';

    public function handle( CustomerService $customers ): int
    {
        Auth::loginUsingId( Role::namespace( 'admin' )->users()->first()->id );
        foreach ( [
            'ns_currency_symbol' => '৳', 'ns_currency_iso' => 'BDT', 'ns_currency_position' => 'before', 'ns_currency_precision' => '0',
            'ns_currency_prefered' => 'symbol', 'ns_currency_thousand_separator' => ',', 'ns_currency_decimal_separator' => '.',
            'ns_datetime_timezone' => 'Asia/Dhaka', 'ns_pos_order_types' => [ 'takeaway' ], 'ns_pos_show_quantity' => 'yes',
            'ns_pos_hide_empty_categories' => 'no', // a category that only holds folders counts as empty
            'ns_pos_force_autofocus' => 'yes', // scanned barcodes go straight into the sale
            'ns_telemetry_last_sent' => '2099-01-01 00:00:00', // no usage reports to the NexoPOS makers
        ] as $key => $value ) {
            ns()->option->set( $key, $value );
        }
        if ( ! ns()->option->get( 'ns_customers_default' ) ) {
            $group = $customers->createGroup( [ 'name' => 'Walk-in' ] )[ 'data' ][ 'group' ];
            SyncService::$muted = true;
            $customers->create( [ 'first_name' => 'Walk-in', 'last_name' => 'Customer', 'username' => 'walk-in', 'email' => 'walk-in@example.com', 'password' => Hash::make( Str::random( 40 ) ), 'active' => false, 'group_id' => $group->id, 'address' => [] ] );
            SyncService::$muted = false;
            ns()->option->set( 'ns_customers_default', Customer::where( 'email', 'walk-in@example.com' )->value( 'id' ) );
            ns()->option->set( 'ns_customers_default_group', $group->id );
        }
        $this->info( 'Ready' );

        return self::SUCCESS;
    }
}
