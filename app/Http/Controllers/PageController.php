<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PageController extends Controller
{
    public function index(Request $request)
    {
        return Page::where('name', $this->name($request))->latest('updated_at')->latest('id')->get()
            ->map(fn (Page $page) => [
                'id' => $page->id,
                'number' => $page->number,
                'headline' => $page->headline,
                'caption' => $page->caption,
                'fileName' => $page->file_name,
                'savedAt' => $page->updated_at->toIso8601String(),
                'image' => route('pages.image', $page).'?v='.$page->updated_at->timestamp,
                'thumb' => route('pages.thumb', $page).'?v='.$page->updated_at->timestamp,
            ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'image' => 'required|file|mimetypes:image/png|max:20480',
            'thumb' => 'required|file|mimetypes:image/jpeg|max:1024',
            'number' => 'nullable|string|max:12',
            'date' => 'nullable|string|max:10',
            'headline' => 'nullable|string|max:90',
            'caption' => 'nullable|string|max:10000',
            'file_name' => 'required|string|max:120',
        ]);
        $fields = [
            'name' => $this->name($request),
            'number' => (string) ($data['number'] ?? ''),
            'date' => (string) ($data['date'] ?? ''),
            'headline' => (string) ($data['headline'] ?? ''),
        ];

        // The same article saved again replaces its older copy instead of adding a second one.
        $page = DB::transaction(function () use ($fields, $data, $request) {
            $page = Page::firstOrNew($fields);
            $page->fill(['caption' => (string) ($data['caption'] ?? ''), 'file_name' => $data['file_name'], 'size' => $request->file('image')->getSize()]);
            $page->updated_at = now();
            $page->save();

            return $page;
        });
        Storage::disk('pages')->putFileAs('', $request->file('image'), $page->imagePath());
        Storage::disk('pages')->putFileAs('', $request->file('thumb'), $page->thumbPath());

        // Only the newest ones stay.
        Page::where('name', $fields['name'])->latest('updated_at')->latest('id')->skip(Page::KEEP)->take(PHP_INT_MAX)->get()->each->delete();

        return response()->json(['id' => $page->id], 201);
    }

    public function image(Request $request, Page $page)
    {
        $this->owns($request, $page);

        return Storage::disk('pages')->download($page->imagePath(), $page->file_name, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=31536000']);
    }

    public function thumb(Request $request, Page $page)
    {
        $this->owns($request, $page);

        return Storage::disk('pages')->response($page->thumbPath(), null, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=31536000']);
    }

    public function destroy(Request $request, Page $page)
    {
        $this->owns($request, $page);
        $page->delete();

        return response()->noContent();
    }

    private function name(Request $request): string
    {
        return $request->attributes->get('member')->name;
    }

    private function owns(Request $request, Page $page): void
    {
        abort_unless($page->name === $this->name($request), 404);
    }
}
