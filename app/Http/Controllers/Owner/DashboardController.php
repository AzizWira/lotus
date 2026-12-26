<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\{Batch, Invoice, Order, Payment, Preorder, User};
use App\Services\LotusStorage;

class DashboardController extends Controller
{
    public function __invoke(LotusStorage $storage)
    {
        $todayEnd = now()->endOfDay();
        $todayStart = now()->startOfDay();

        $stats = [
            'customers' => User::where('role', 'customer')->count(),
            'orders' => Order::count(),
            'unpaid' => Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->count(),
            'pendingPayments' => Payment::where('status', 'pending')->count(),
            'activeBatches' => Batch::whereNotIn('status', ['completed'])->count(),
            'openPo' => Preorder::where('status', 'open')->where(fn ($q) => $q->whereNull('close_at')->orWhere('close_at', '>', now()))->count(),
            'unclaimed' => Order::where('status', 'unclaimed')->count(),
            'overdue' => Invoice::where('status', 'overdue')->count(),
            'missingTracking' => Batch::whereNull('tracking_number')->whereNotIn('status', ['completed'])->count(),
            'arrivedIndo' => Batch::where('status', 'arrived_indo')->count(),
            'poClosingToday' => Preorder::where('status', 'open')->whereBetween('close_at', [$todayStart, $todayEnd])->count(),
        ];

        $analysis = null;
        if (auth()->user()->isOwner()) {
            $start = $todayStart->copy()->subDays(6);
            $users = User::where(fn ($query) => $query->whereNotNull('password')->orWhereNotNull('google_id'));
            $registrations = (clone $users)->whereBetween('created_at', [$start, $todayEnd])
                ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
            $orders = Order::whereBetween('created_at', [$start, $todayEnd])
                ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
            $analysis = [
                'storage' => $storage->usage(),
                'users' => (clone $users)->count(),
                'active_users' => (clone $users)->where('active', true)->count(),
                'days' => collect(range(0, 6))->map(function ($offset) use ($start, $registrations, $orders) {
                    $date = $start->copy()->addDays($offset);

                    return ['label' => $date->translatedFormat('d M'), 'users' => (int) ($registrations[$date->toDateString()] ?? 0), 'orders' => (int) ($orders[$date->toDateString()] ?? 0)];
                }),
            ];
        }

        return view('owner.dashboard', [
            'stats' => $stats,
            'analysis' => $analysis,
            'payments' => Payment::with('customer')->where('status', 'pending')->latest()->take(8)->get(),
            'orders' => Order::with('customer')->latest()->take(8)->get(),
        ]);
    }
}
