<?php

namespace App\Http\Controllers;

use App\Models\Band;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BandController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $member = $request->attributes->get('member');

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('bands', 'name')->where('management_id', $member->management_id),
            ],
        ], [
            'name.required' => 'Nama band wajib diisi.',
            'name.unique' => 'Band dengan nama itu sudah ada di manajemen Anda.',
        ]);

        Band::create([
            'management_id' => $member->management_id,
            'name' => trim($data['name']),
        ]);

        return back()->with('status', "Band {$data['name']} berhasil ditambahkan.");
    }
}
