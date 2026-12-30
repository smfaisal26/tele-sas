<?php

namespace Tests\Feature;

use App\Models\{CallLog, Company, Lead, LeadGroup, Order, Product, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupsAndCallHistoryTest extends TestCase
{
    use RefreshDatabase;

    private Company $c; private User $admin; private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = Company::create(['name' => 'C']);
        $this->admin = $this->user('admin');
    }

    private function user(string $role, array $x = []): User
    {
        $i = ++$this->n;
        return User::create($x + ['company_id' => $this->c->id, 'name' => "User$i.", 'email' => "u$i@t.test", 'password' => 'x', 'role' => $role, 'active' => true]);
    }

    private function group(array $x = []): LeadGroup { return LeadGroup::create($x + ['company_id' => $this->c->id, 'name' => 'Grp' . ++$this->n]); }

    private function leads(LeadGroup $g, int $n, ?User $a = null, string $status = 'new'): void
    {
        for ($i = 0; $i < $n; $i++) Lead::create(['company_id' => $g->company_id, 'lead_group_id' => $g->id,
            'phone' => '017' . str_pad((string) ++$this->n, 8, '0', STR_PAD_LEFT), 'assigned_to' => $a?->id, 'status' => $status]);
    }

    private function has(User $a): int { return Lead::where('assigned_to', $a->id)->count(); }

    private function logCall(User $a, Lead $l, string $status, int $dur, $at = null): CallLog
    {
        $c = CallLog::create(['company_id' => $l->company_id, 'lead_id' => $l->id, 'agent_id' => $a->id, 'status' => $status, 'duration' => $dur, 'note' => '=1+1']);
        if ($at) $c->forceFill(['created_at' => $at])->save();
        return $c;
    }

    public function test_group_page_counts(): void
    {
        $tl = $this->user('team_leader', ['name' => 'Tipu Leader']);
        $a = $this->user('agent', ['team_leader_id' => $tl->id]);
        $g = $this->group();
        $this->leads($g, 5); $this->leads($g, 3, $a, 'busy'); $this->leads($g, 2, $a, 'order_confirmed'); $this->leads($g, 1, $a, 'not_interested');
        $res = $this->actingAs($this->admin)->get('/groups')->assertOk()->assertSee('Tipu Leader');
        $x = $res->viewData('counts')[$g->id];
        $this->assertSame([11, 6, 8, 2], [(int) $x->c, (int) $x->given, (int) $x->todo, (int) $x->orders]);
        $this->assertSame(3, $res->viewData('work')->firstWhere(fn ($w) => $w->agent->id === $a->id)->left);
    }

    public function test_create_group_and_add_more_numbers(): void
    {
        $this->actingAs($this->admin)->post('/leads/upload', ['to' => 'groups', 'group_name' => 'Banasree', 'numbers' => "01711000000\n01811000000, রহিম\n01911000000, করিম, মিরপুর\n123"]);
        $g = LeadGroup::firstOrFail();
        $this->assertSame(3, $g->leads()->count());
        $this->assertSame(['করিম', 'মিরপুর'], array_values(Lead::where('phone', '01911000000')->first()->only('name', 'address')));
        $this->post('/leads/upload', ['to' => 'groups', 'group_id' => $g->id, 'numbers' => "01711000000\n01611000000"])->assertRedirect("/groups/{$g->id}");
        $this->assertSame(4, $g->leads()->count());
        // nothing usable: no empty group stays behind
        $this->post('/leads/upload', ['to' => 'groups', 'group_name' => 'Empty', 'numbers' => 'abc'])->assertSessionHas('err');
        $this->post('/leads/upload', ['to' => 'groups', 'group_name' => 'Empty'])->assertSessionHas('err');
        $this->assertSame(1, LeadGroup::count());
        $this->delete("/lead-groups/{$g->id}", ['to' => 'groups'])->assertRedirect('/groups');
    }

    public function test_distribute_equally_per_agent_and_by_result(): void
    {
        [$a, $b, $c] = [$this->user('agent'), $this->user('agent'), $this->user('agent')];
        $g = $this->group(); $this->leads($g, 100); $this->leads($this->group(), 7);
        $url = "/groups/{$g->id}/distribute";
        $this->actingAs($this->admin)->post($url, ['which' => 'unassigned', 'agents' => [$a->id, $b->id], 'per_agent' => 10])->assertSessionHas('ok');
        $this->assertSame([10, 10], [$this->has($a), $this->has($b)]);
        $this->post($url, ['which' => 'unassigned', 'agents' => [$a->id, $b->id, $c->id]]);
        $this->assertSame([37, 37, 26], collect([$a, $b, $c])->map(fn ($u) => $this->has($u))->sortDesc()->values()->all());
        Lead::where('assigned_to', $a->id)->limit(4)->get()->each->update(['status' => 'busy']);
        $this->post($url, ['which' => 'retry', 'agents' => [$c->id]]);
        $this->assertSame(30, $this->has($c));
        $this->assertSame(7, Lead::whereNull('assigned_to')->count());
    }

    public function test_group_detail_filters_and_company_isolation(): void
    {
        $a = $this->user('agent');
        $g = $this->group(); $this->leads($g, 2, $a, 'busy'); $this->leads($g, 3);
        $r = $this->actingAs($this->admin)->get("/groups/{$g->id}?status=busy&agent={$a->id}")->assertOk();
        $this->assertSame(2, $r->viewData('leads')->total());
        $this->assertSame(1, $this->get("/groups/{$g->id}?q=" . Lead::first()->phone)->viewData('leads')->total());
        $this->assertSame(3, $this->get("/groups/{$g->id}?agent=none")->viewData('leads')->total());
        $other = Company::create(['name' => 'O']);
        $og = LeadGroup::create(['company_id' => $other->id, 'name' => 'Secret']);
        $this->get("/groups/{$og->id}")->assertNotFound();
        $this->post("/groups/{$og->id}/distribute", ['which' => 'new', 'agents' => [$a->id]])->assertNotFound();
        $this->get('/groups')->assertDontSee('Secret');
    }

    public function test_team_leader_scope(): void
    {
        $tl = $this->user('team_leader', ['permissions' => ['assign', 'monitor']]);
        [$mine, $foreign] = [$this->user('agent', ['team_leader_id' => $tl->id]), $this->user('agent')];
        $g = $this->group(); $this->leads($g, 2, $mine); $this->leads($g, 5, $foreign); $this->leads($g, 1);
        $this->logCall($foreign, Lead::where('assigned_to', $foreign->id)->first(), 'busy', 5);
        $this->actingAs($tl)->get('/groups')->assertOk()->assertDontSee('Create group')->assertDontSee($foreign->name);
        $this->assertSame(2, $this->get("/groups/{$g->id}")->assertOk()->viewData('leads')->total());
        $this->assertSame(0, $this->get('/team/calls')->viewData('calls')->total());
        $this->get('/team/calls?export=1')->assertForbidden();
        $this->post("/groups/{$g->id}/distribute", ['which' => 'new', 'agents' => [$mine->id]]);
        $this->assertSame([3, 5], [$this->has($mine), $this->has($foreign)]);
        $this->flushSession();
        $this->actingAs($this->user('team_leader'))->get('/groups')->assertForbidden();
    }

    public function test_call_history_range_summary_and_csv(): void
    {
        [$a, $b] = [$this->user('agent'), $this->user('agent')];
        $this->leads($this->group(), 2, $a); [$l1, $l2] = Lead::all();
        $this->logCall($a, $l1, 'busy', 0); $this->logCall($a, $l1, 'interested', 60); $this->logCall($a, $l2, 'order_confirmed', 90); $this->logCall($b, $l2, 'busy', 10, now()->subDay());
        Order::create(['company_id' => $this->c->id, 'agent_id' => $a->id, 'customer_name' => 'X', 'phone' => $l2->phone, 'address' => 'D']);
        $r = $this->actingAs($this->admin)->get('/team/calls')->assertOk();
        $this->assertSame(3, $r->viewData('calls')->total());
        $x = $r->viewData('summary')->sole();
        $this->assertSame([3, 150, 75, 1], [$x->calls, $x->talk, $x->avg, $x->orders]);
        $week = 'from=' . now()->subDays(6)->toDateString() . '&to=' . now()->toDateString();
        $this->assertSame(4, $this->get("/team/calls?$week")->viewData('calls')->total());
        $this->assertSame(2, $this->get("/team/calls?$week&status=busy")->viewData('calls')->total());
        $this->assertSame(2, $this->get("/team/calls?$week&phone={$l2->phone}")->viewData('calls')->total());
        $csv = $this->get("/team/calls?$week&export=1")->assertOk()->streamedContent();
        $this->assertSame(5, substr_count($csv, "\n"));
        $this->assertStringContainsString("'=1+1", $csv);
    }
}
