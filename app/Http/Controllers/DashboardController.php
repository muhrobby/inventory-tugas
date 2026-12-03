<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $totalProducts = DB::table('products')->count();
        $totalCategories = DB::table('categories')->count();
        $totalSuppliers = DB::table('suppliers')->count();
        $emptyStockCount = DB::table('products')->where('stock', 0)->count();
        $thinStockCount = DB::table('products')->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock')->count();
        $safeStockCount = $totalProducts - $thinStockCount - $emptyStockCount;
        $attentionProducts = DB::table('products')->select('sku', 'name', 'stock', 'minimum_stock')
            ->whereColumn('stock', '<=', 'minimum_stock')->orderBy('stock')->orderBy('sku')->limit(5)->get();

        return view('dashboard', compact(
            'totalProducts', 'totalCategories', 'totalSuppliers',
            'safeStockCount', 'thinStockCount', 'emptyStockCount', 'attentionProducts',
        ));
    }
}
