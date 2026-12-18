<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class JournalPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $member = Member::create(['name' => 'Test Reporter']);
        $this->withSession(['member_id' => $member->id, 'member_since' => now()->timestamp]);
    }

    public function test_the_journal_page_opens(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk()->assertSee('Publication number')->assertSee('Copy prompt');
    }

    public function test_songs_come_from_the_folder(): void
    {
        $folder = sys_get_temp_dir().'/rp-journal-'.uniqid();
        $this->app->usePublicPath($folder);
        $this->get('/songs')->assertOk()->assertExactJson([]);

        mkdir("$folder/music", recursive: true);
        touch("$folder/music/B - Two #1 (Official Audio) extra.mp3", 1000);
        touch("$folder/music/A - One.mp3", 1000);
        file_put_contents("$folder/music/youtube.txt", "# note https://youtu.be/aaaaaaaaaaa\nhttps://www.youtube.com/watch?v=VxIYEUvDldM&t=3 | Song: One\r\nnot a link\nhttps://youtu.be/yvWVfYwpMD0?si=x\n\nhttps://youtu.be/VxIYEUvDldM\n");
        $this->get('/songs')->assertExactJson([
            ['title' => 'A - One', 'url' => '/music/A%20-%20One.mp3?v=1000'],
            ['title' => 'B - Two #1', 'url' => '/music/B%20-%20Two%20%231%20%28Official%20Audio%29%20extra.mp3?v=1000'],
            ['title' => 'Song: One', 'youtube' => 'VxIYEUvDldM'],
            ['title' => '', 'youtube' => 'yvWVfYwpMD0'],
        ]);
        File::deleteDirectory($folder);
    }

    public function test_links_use_https_behind_the_tunnel(): void
    {
        $this->get('/', ['X-Forwarded-Proto' => 'https'])->assertOk()->assertSeeInOrder(['"https://', '/build/assets/'], false)->assertDontSee('"http://localhost', false);
    }
}
