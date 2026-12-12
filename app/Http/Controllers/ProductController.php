<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function home()
    {
        // Alle producten tonen (ook zonder voorraad), producten op voorraad eerst.
        $featuredProducts = Product::withExists(['variants as in_stock' => fn ($q) => $q->where('stock', '>', 0)])
            ->orderByDesc('in_stock')
            ->orderBy('id')
            ->take(4)
            ->get();
        $categories = Product::select('category')->distinct()->pluck('category');

        return view('pages.home', compact('featuredProducts', 'categories'));
    }

    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->filled('category') && $request->category !== 'Alle') {
            $query->where('category', $request->category);
        }

        if ($request->filled('q')) {
            $searchTerm = $request->q;
            $query->where(function ($q) use ($searchTerm) {
                $q->whereLike('name_nl', "%{$searchTerm}%")
                  ->orWhereLike('description', "%{$searchTerm}%")
                  ->orWhereLike('category', "%{$searchTerm}%");
            });
        }

        // Producten op voorraad eerst, daarna de uitverkochte; binnen elke groep de nieuwste eerst
        $products = $query
            ->withExists(['variants as in_stock' => fn ($q) => $q->where('stock', '>', 0)])
            ->orderByDesc('in_stock')
            ->latest()
            ->get();
        $categories = Product::select('category')->distinct()->pluck('category');
        $selectedCategory = $request->get('category', 'Alle');

        return view('products.index', compact('products', 'categories', 'selectedCategory'));
    }

    public function show($id)
    {
        $product = Product::findOrFail($id);
        $relatedProducts = Product::where('category', $product->category)
            ->where('id', '!=', $product->id)
            ->withExists(['variants as in_stock' => fn ($q) => $q->where('stock', '>', 0)])
            ->orderByDesc('in_stock')
            ->take(3)
            ->get();

        return view('products.show', compact('product', 'relatedProducts'));
    }
}
