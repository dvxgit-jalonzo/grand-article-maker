<?php

namespace Tests\Feature;

use Tests\TestCase;

class JournalPageTest extends TestCase
{
    public function test_the_journal_page_opens(): void
    {
        $this->withoutVite();

        $this->get('/')->assertOk()->assertSee('Publication number')->assertSee('Copy prompt');
    }

    public function test_links_use_https_behind_the_tunnel(): void
    {
        $this->get('/', ['X-Forwarded-Proto' => 'https'])->assertOk()->assertSeeInOrder(['"https://', '/build/assets/'], false)->assertDontSee('"http://localhost', false);
    }
}
