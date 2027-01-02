<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\{CustomerMerge, User};
use App\Services\CustomerMergeService;
use Illuminate\Http\Request;

class CustomerMergeController extends Controller
{
    public function store(Request $request, User $customer, CustomerMergeService $merges)
    {
        $data = $request->validate(['target_email' => ['required', 'email', 'max:255']]);
        $merge = $merges->stage($customer, strtolower(trim($data['target_email'])), $request->user());

        return redirect()->route('owner.customer-merges.show', $merge);
    }

    public function show(Request $request, CustomerMerge $merge)
    {
        abort_unless($merge->requested_by === $request->user()->id, 404);
        $remainingMilliseconds = max(0, $merge->run_at->getTimestampMs() - now()->getTimestampMs());

        return view('owner.customers.merge', compact('merge', 'remainingMilliseconds'));
    }

    public function cancel(Request $request, CustomerMerge $merge, CustomerMergeService $merges)
    {
        abort_unless($merge->requested_by === $request->user()->id, 404);
        if (!$merges->cancel($merge)) {
            return back()->with('info', 'Waktu untuk mengurungkan penggabungan sudah berakhir.');
        }

        return redirect()->route('owner.customers.show', $merge->source_id)
            ->with('success', 'Penggabungan diurungkan. Data tidak dipindahkan.');
    }

    public function complete(Request $request, CustomerMerge $merge, CustomerMergeService $merges)
    {
        abort_unless($merge->requested_by === $request->user()->id, 404);
        $merges->complete($merge->id);
        $merge->refresh();
        if ($merge->status === 'completed') {
            return redirect()->route('owner.customers.show', $merge->target_id)
                ->with('success', 'Data customer lama berhasil digabungkan.');
        }

        return redirect()->route('owner.customer-merges.show', $merge);
    }
}
