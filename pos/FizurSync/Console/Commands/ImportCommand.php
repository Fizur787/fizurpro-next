<?php

namespace Modules\FizurSync\Console\Commands;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductHistory;
use App\Models\ProductUnitQuantity;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Services\ProductCategoryService;
use App\Services\ProductService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Modules\FizurSync\Services\SyncService;

class ImportCommand extends Command
{
    protected $signature = 'fizursync:import';

    protected $description = 'Copy the linked shop products into the POS. Products that already exist are skipped.';

    public function handle( SyncService $sync, ProductService $products ): int
    {
        $author = Role::namespace( 'admin' )->users()->first()->id;
        Auth::loginUsingId( $author );
        $response = $sync->call( 'GET', 'products' );
        if ( ! $response->successful() ) {
            $this->error( 'The shop answered HTTP ' . $response->status() );

            return self::FAILURE;
        }
        $group = UnitGroup::first();
        if ( ! $group ) {
            $group = new UnitGroup;
            $group->name = 'Countable';
            $group->author_id = $author;
            $group->save();
        }
        $unit = Unit::where( 'identifier', 'piece' )->first();
        if ( ! $unit ) {
            $unit = new Unit;
            foreach ( [ 'name' => 'Piece', 'identifier' => 'piece', 'description' => '', 'author_id' => $author, 'group_id' => $group->id, 'base_unit' => true, 'value' => 1 ] as $k => $v ) {
                $unit->$k = $v;
            }
            $unit->save();
        }
        SyncService::$muted = true;
        foreach ( $response->json( 'products', [] ) as $p ) {
            if ( Product::where( 'sku', $p[ 'sku' ] )->exists() ) {
                $this->line( "Skipped {$p[ 'sku' ]}, already in the POS" );
                continue;
            }
            $category = $this->category( $p[ 'category' ], null, $p[ 'image' ], $author );
            if ( ! empty( $p[ 'group' ] ) ) {
                // Sizes and colours of one product share a folder on the sale screen.
                $category = $this->category( $p[ 'group' ], $category->id, $p[ 'image' ], $author );
            }
            $products->create( [
                'name' => $p[ 'name' ], 'product_type' => 'product', 'type' => 'materialized', 'sku' => $p[ 'sku' ],
                'barcode' => ( $p[ 'barcode' ] ?? '' ) ?: $p[ 'sku' ], 'barcode_type' => 'code128', 'status' => 'available', 'stock_management' => 'enabled',
                'category_id' => $category->id, 'description' => '', 'tax_type' => 'inclusive', 'tax_group_id' => null,
                'images' => $p[ 'image' ] ? [ [ 'featured' => true, 'url' => $p[ 'image' ] ] ] : [],
                'units' => [ 'unit_group' => $group->id, 'selling_group' => [ [
                    'unit_id' => $unit->id, 'sale_price_edit' => $p[ 'price' ], 'wholesale_price_edit' => $p[ 'price' ], 'preview_url' => $p[ 'image' ], 'barcode' => ( $p[ 'barcode' ] ?? '' ) ?: $p[ 'sku' ],
                ] ] ],
            ] );
            $id = Product::where( 'sku', $p[ 'sku' ] )->value( 'id' );
            if ( $p[ 'quantity' ] > 0 ) {
                $products->stockAdjustment( ProductHistory::ACTION_ADDED, [ 'product_id' => $id, 'unit_id' => $unit->id, 'unit_price' => $p[ 'price' ], 'quantity' => $p[ 'quantity' ], 'author' => $author, 'description' => 'First import' ] );
            }
            $this->info( "Added {$p[ 'sku' ]} with stock " . ProductUnitQuantity::where( 'product_id', $id )->value( 'quantity' ) );
        }
        SyncService::$muted = false;
        $this->tidyFolders( $author );

        return self::SUCCESS;
    }

    /** The sale screen shows folders or products, never both, so loose products beside folders move into "One size". */
    private function tidyFolders( int $author ): void
    {
        foreach ( ProductCategory::whereIn( 'id', ProductCategory::where( 'parent_id', '>', 0 )->pluck( 'parent_id' ) )->get() as $folder ) {
            $loose = Product::where( 'category_id', $folder->id )->orderBy( 'id' )->get();
            if ( $loose->isEmpty() ) {
                continue;
            }
            $image = (string) optional( $loose->first()->galleries()->first() )->url;
            $target = $this->category( 'One size', $folder->id, $image, $author );
            Product::where( 'category_id', $folder->id )->update( [ 'category_id' => $target->id ] );
            $this->info( 'Moved ' . $loose->count() . " products into {$folder->name} > One size" );
        }
        foreach ( ProductCategory::all() as $category ) {
            app( ProductCategoryService::class )->computeProducts( $category );
        }
    }

    private function category( string $name, ?int $parent, string $image, int $author ): ProductCategory
    {
        $category = ProductCategory::where( 'name', $name )
            ->when( $parent, fn( $q ) => $q->where( 'parent_id', $parent ), fn( $q ) => $q->where( fn( $q ) => $q->whereNull( 'parent_id' )->orWhere( 'parent_id', 0 ) ) ) // the POS stores "no parent" as 0
            ->first();
        if ( ! $category ) {
            $category = new ProductCategory;
            $category->name = $name;
            if ( $parent ) {
                $category->parent_id = $parent;
            }
            $category->displays_on_pos = true;
            $category->author_id = $author;
        }
        if ( ! $category->preview_url && $image ) {
            $category->preview_url = $image;
        }
        $category->save();

        return $category;
    }
}
