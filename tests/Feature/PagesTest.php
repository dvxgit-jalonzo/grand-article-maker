<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(string $name): void
    {
        $member = Member::firstOrCreate(['name' => $name]);
        $this->withSession(['member_id' => $member->id, 'member_since' => now()->timestamp]);
    }

    private function upload(array $fields = [])
    {
        return $this->post('/pages', [
            'image' => UploadedFile::fake()->createWithContent('page.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')),
            'thumb' => UploadedFile::fake()->createWithContent('thumb.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9"),
            'number' => '206', 'date' => '2026-12-18', 'headline' => 'BIG NEWS', 'caption' => 'Caption', 'file_name' => 'rp-journal-206.png',
            ...$fields,
        ], ['Accept' => 'application/json']);
    }

    public function test_pages_are_kept_per_rp_name_and_follow_them_anywhere(): void
    {
        Storage::fake('pages');
        $this->signIn('Ann');
        $id = $this->upload()->assertCreated()->json('id');
        $this->upload()->assertCreated(); // same article again: still one page
        $this->upload(['number' => '207'])->assertCreated();

        $list = $this->getJson('/pages')->assertOk()->json();
        $this->assertCount(2, $list);
        $this->assertSame(['207', '206'], array_column($list, 'number'));
        Storage::disk('pages')->assertExists(["$id.png", "$id-thumb.jpg"]);
        $this->get("/pages/$id/image")->assertOk()->assertDownload('rp-journal-206.png');
        $this->get("/pages/$id/thumb")->assertOk();

        // Another name sees none of them and cannot open or delete them.
        $this->signIn('Ben');
        $this->getJson('/pages')->assertExactJson([]);
        $this->get("/pages/$id/image")->assertNotFound();
        $this->deleteJson("/pages/$id")->assertNotFound();

        $this->signIn('Ann');
        $this->deleteJson("/pages/$id")->assertNoContent();
        Storage::disk('pages')->assertMissing(["$id.png", "$id-thumb.jpg"]);
        $this->assertCount(1, $this->getJson('/pages')->json());
    }

    public function test_only_the_newest_pages_stay_and_only_pictures_are_taken(): void
    {
        Storage::fake('pages');
        $this->signIn('Ann');
        foreach (range(1, Page::KEEP + 2) as $n) {
            $this->travel(1)->minutes();
            $this->upload(['number' => (string) $n])->assertCreated();
        }
        $numbers = array_column($this->getJson('/pages')->json(), 'number');
        $this->assertCount(Page::KEEP, $numbers);
        $this->assertNotContains('1', $numbers);
        $this->assertNotContains('2', $numbers);
        $this->assertCount(Page::KEEP * 2, Storage::disk('pages')->allFiles());

        $this->upload(['image' => UploadedFile::fake()->create('page.png', 10, 'text/html')])->assertUnprocessable();
    }

    public function test_pages_need_a_sign_in(): void
    {
        $this->getJson('/pages')->assertUnauthorized();
    }
}
