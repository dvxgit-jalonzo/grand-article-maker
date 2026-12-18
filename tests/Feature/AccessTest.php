<?php

namespace Tests\Feature;

use App\Models\Download;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_names_on_the_whitelist_get_in_with_the_exact_spelling(): void
    {
        $this->withoutVite();
        Member::create(['name' => 'Juan Dela Cruz']);

        $this->get('/')->assertRedirect('/login');
        $this->get('/songs', ['Accept' => 'application/json'])->assertUnauthorized();

        $this->post('/login', ['name' => 'juan dela cruz'])->assertSessionHasErrors('name');
        $this->get('/')->assertRedirect('/login');

        $this->post('/login', ['name' => '  Juan Dela Cruz '])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Juan Dela Cruz');

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_a_login_ends_at_the_next_4_am(): void
    {
        $this->withoutVite();
        Member::create(['name' => 'Juan']);

        $this->travelTo(now()->setDate(2026, 12, 18)->setTime(23, 0));
        $this->post('/login', ['name' => 'Juan']);
        $this->travelTo(now()->setTime(3, 59)->addDay());
        $this->get('/')->assertOk();
        $this->travelTo(now()->setTime(4, 0));
        $this->get('/')->assertRedirect('/login');

        // Signed in at 4:30 AM: good the whole day, until 4:00 AM the next day.
        $this->post('/login', ['name' => 'Juan']);
        $this->travelTo(now()->setTime(23, 59));
        $this->get('/')->assertOk();
    }

    public function test_a_removed_member_is_out_at_once_and_downloads_are_logged(): void
    {
        $member = Member::create(['name' => 'Juan']);
        $this->post('/login', ['name' => 'Juan']);

        $this->postJson('/downloads', ['kind' => 'download', 'number' => '206', 'headline' => 'Big news'])->assertNoContent();
        $this->assertDatabaseHas('downloads', ['member_id' => $member->id, 'name' => 'Juan', 'kind' => 'download', 'number' => '206']);
        $this->postJson('/downloads', ['kind' => 'hack'])->assertUnprocessable();

        $member->delete();
        $this->postJson('/downloads', ['kind' => 'download'])->assertUnauthorized();
        $this->assertDatabaseHas('downloads', ['member_id' => null, 'name' => 'Juan']);
    }

    public function test_admin_needs_the_password_and_can_manage_the_list(): void
    {
        $this->withoutVite();
        $this->get('/admin/report')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/admin/login', ['password' => 'test-password'])->assertRedirect('/admin/report');

        Member::create(['name' => 'Juan Dela Cruz']);
        $this->post('/admin/members', ['names' => "Juan Dela Cruz\n\n  Maria  \nMaria\njuan dela cruz"])->assertSessionHas('added', ['Maria', 'juan dela cruz'])->assertSessionHas('existing', ['Juan Dela Cruz']);
        $this->assertSame(['Juan Dela Cruz', 'Maria', 'juan dela cruz'], Member::orderBy('id')->pluck('name')->all());
        $this->get('/admin/members')->assertOk()->assertSee('Maria');

        $this->delete('/admin/members/'.Member::where('name', 'Maria')->value('id'))->assertRedirect();
        $this->assertSame(2, Member::count());
    }

    public function test_the_report_counts_downloads_in_the_chosen_period(): void
    {
        $this->withoutVite();
        $this->withSession(['admin' => true]);
        $this->travelTo(now()->setDate(2026, 12, 18)->setTime(10, 0));
        $juan = Member::create(['name' => 'Juan']);
        Member::create(['name' => 'Idle Ian']);
        $log = fn ($when, $kind = 'download') => Download::create(['member_id' => $juan->id, 'name' => 'Juan', 'kind' => $kind])->forceFill(['created_at' => $when])->save();
        $log('2026-12-18 08:00:00');
        $log('2026-12-18 09:00:00', 'share');
        $log('2026-12-02 09:00:00');
        $log('2026-03-02 09:00:00');

        $total = fn ($query) => $this->get('/admin/report?'.$query)->assertOk()->viewData('counts')->firstWhere('name', 'Juan')?->total;
        $this->assertSame(2, $total('period=today'));
        $this->assertSame(3, $total('period=month'));
        $this->assertSame(4, $total('period=year'));
        $this->assertSame(1, $total('period=custom&from=2026-03-01&to=2026-03-31'));
        $this->assertNull($total('period=custom&from=2026-01-01&to=2026-01-31'));
        $this->get('/admin/report?period=today')->assertSee('Idle Ian');

        Download::create(['name' => 'Gone Gina', 'kind' => 'download']);
        $only = $this->get('/admin/report?period=year&name=Juan')->assertOk();
        $this->assertSame(['Juan'], $only->viewData('counts')->pluck('name')->all());
        $this->assertSame(4, $only->viewData('logs')->total());
        $this->assertContains('Gone Gina', $only->viewData('names'));
        $this->assertSame([], $this->get('/admin/report?period=year&name=juan')->viewData('counts')->all());
    }
}
