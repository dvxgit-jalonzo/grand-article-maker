<?php

namespace App\Http\Controllers;

use App\Models\Download;
use Illuminate\Http\Request;

class DownloadController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'kind' => 'required|in:download,share',
            'number' => 'nullable|string|max:12',
            'headline' => 'nullable|string|max:90',
        ]);
        $member = $request->attributes->get('member');
        Download::create([...$data, 'member_id' => $member->id, 'name' => $member->name]);

        return response()->noContent();
    }
}
