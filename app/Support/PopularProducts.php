<?php

namespace App\Support;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class PopularProducts
{
    public static function ranked(Builder $products, int $limit): Collection
    {
        $sales = DB::table('sales')
            ->where('sales.status', 'completed')
            ->whereNull('sales.deleted_at')
            ->where('sales.created_at', '>=', now()->subDays(30));

        $sold = (clone $sales)->join('sale_items', 'sale_items.sale_id', '=', 'sales.id')
            ->selectRaw('sale_items.product_id, sale_items.quantity as units');
        $returned = (clone $sales)->join('refunds', function (JoinClause $join) {
            $join->on('refunds.refundable_id', '=', 'sales.id')->where('refunds.refundable_type', Sale::class);
        })->join('refund_items', 'refund_items.refund_id', '=', 'refunds.id')
            ->selectRaw('refund_items.product_id, -refund_items.quantity as units');

        $volume = DB::query()->fromSub($sold->unionAll($returned), 'sales_volume')
            ->selectRaw('product_id, SUM(units) as units')
            ->groupBy('product_id')->havingRaw('SUM(units) > 0');

        return $products->where('products.is_active', true)->where('products.current_stock', '>', 0)
            ->joinSub($volume, 'popular', 'popular.product_id', '=', 'products.id')
            ->select('products.*')->orderByDesc('popular.units')->orderBy('products.name')->orderBy('products.id')
            ->limit($limit)->get();
    }
}
