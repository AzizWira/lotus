<?php

namespace App\Http\Controllers;

use App\Models\LotusEvent;

class HomeController extends Controller
{
    public function __invoke()
    {
        $events = LotusEvent::where('active', true)->whereHas('products', function ($query) {
            $query->where('active', true)->where(function ($available) {
                $available->where('type', 'ready')->orWhere(function ($product) {
                    $product->where('type', 'po')->whereHas('preorder', function ($po) {
                        $po->where('status', 'open')
                            ->where(fn ($q) => $q->whereNull('open_at')->orWhere('open_at', '<=', now()))
                            ->where(fn ($q) => $q->whereNull('close_at')->orWhere('close_at', '>', now()));
                    });
                });
            });
        })->latest()->take(12)->get();
        return view('home', compact('events'));
    }
}
