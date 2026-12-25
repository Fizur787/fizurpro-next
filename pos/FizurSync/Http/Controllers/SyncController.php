<?php

namespace Modules\FizurSync\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductHistory;
use App\Models\ProductUnitQuantity;
use App\Models\Role;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\FizurSync\Services\SyncService;

class SyncController extends Controller
{
    /** A stock change made in the shop: { event_id, sku, change, reason }. */
    public function stock( Request $request, SyncService $sync, ProductService $products )
    {
        if ( ! $sync->valid( $request->header( 'X-FZ-Time' ), $request->header( 'X-FZ-Signature' ), $request->getContent() ) ) {
            return response()->json( [ 'ok' => false, 'error' => 'Not allowed' ], 403 );
        }
        $eventId = (string) $request->json( 'event_id' );
        $sku = (string) $request->json( 'sku' );
        $change = $request->json( 'change' );
        if ( $eventId === '' || strlen( $eventId ) > 80 || $sku === '' || ! is_numeric( $change ) || abs( $change ) > 100000 ) {
            return response()->json( [ 'ok' => false, 'error' => 'Bad request' ], 422 );
        }
        $product = Product::where( 'sku', $sku )->first();
        $unit = $product ? ProductUnitQuantity::where( 'product_id', $product->id )->first() : null;
        if ( ! $unit ) {
            return response()->json( [ 'ok' => false, 'error' => 'Unknown SKU' ], 404 );
        }

        SyncService::$muted = true;
        try {
            $result = DB::transaction( function () use ( $eventId, $change, $product, $unit, $products ) {
                $new = DB::table( 'fizursync_inbox' )->insertOrIgnore( [ 'event_id' => $eventId, 'created_at' => now(), 'updated_at' => now() ] );
                if ( ! $new ) {
                    return [ 'duplicate' => true ];
                }
                $have = (float) ProductUnitQuantity::where( 'id', $unit->id )->lockForUpdate()->value( 'quantity' );
                $change = (float) $change;
                $short = $change < 0 ? max( 0, abs( $change ) - $have ) : 0; // the POS cannot go below zero
                $quantity = abs( $change ) - $short;
                if ( $quantity > 0 ) {
                    $products->stockAdjustment( $change < 0 ? ProductHistory::ACTION_REMOVED : ProductHistory::ACTION_ADDED, [
                        'product_id' => $product->id, 'unit_id' => $unit->unit_id, 'unit_price' => $unit->sale_price, 'quantity' => $quantity,
                        'author' => Role::namespace( 'admin' )->users()->first()->id, 'description' => 'Online shop',
                    ] );
                }

                return [ 'short' => $short ];
            } );
        } finally {
            SyncService::$muted = false;
        }

        return response()->json( [ 'ok' => true, 'quantity' => (float) ProductUnitQuantity::where( 'id', $unit->id )->value( 'quantity' ) ] + $result );
    }
}
