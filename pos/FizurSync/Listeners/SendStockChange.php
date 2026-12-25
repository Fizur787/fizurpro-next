<?php

namespace Modules\FizurSync\Listeners;

use App\Events\ProductAfterStockAdjustmentEvent;
use App\Models\Product;
use Modules\FizurSync\Services\SyncService;

class SendStockChange
{
    public function handle( ProductAfterStockAdjustmentEvent $event ): void
    {
        if ( SyncService::$muted ) {
            return;
        }
        $history = $event->history;
        $change = (float) $history->after_quantity - (float) $history->before_quantity;
        $sku = Product::where( 'id', $history->product_id )->value( 'sku' );
        if ( $change != 0 && $sku ) {
            app( SyncService::class )->queue( 'pos-stock-' . $history->id, 'stock', [ 'sku' => $sku, 'change' => $change, 'reason' => $history->operation_type ] );
        }
    }
}
