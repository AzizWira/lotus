<?php

namespace App\Http\Controllers;

use App\Support\Lotus;
use Illuminate\Support\Facades\DB;

class LotusPublicController extends Controller
{
    public function proof()
    {
        $stage = request()->query('stage', 'co');
        abort_unless(is_string($stage) && isset(Lotus::PROOF_STAGES[$stage]), 404);
        $proofs = DB::table('lotus_proofs')->where('published', true)->where('stage', $stage)
            ->latest('id')->paginate(18)->withQueryString();
        return view('lotus.proof', compact('stage', 'proofs'));
    }

    public function policy(string $kind)
    {
        $title = ['terms' => 'Syarat dan Ketentuan', 'refund' => 'Kebijakan Refund', 'faq' => 'Pertanyaan Umum'][$kind];
        $body = Lotus::setting($kind) ?: config('lotus.policies.'.$kind);
        return view('lotus.policy', compact('title', 'body'));
    }
}
