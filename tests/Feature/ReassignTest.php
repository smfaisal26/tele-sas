<?php

namespace Tests\Feature;

use App\Models\{Company, Lead, LeadGroup, Product, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReassignTest extends TestCase
{
    use RefreshDatabase;

    private Company $c; private User $admin; private LeadGroup $g; private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = Company::create(['name' => 'C']);
        $this->admin = $this->user('admin');
        $this->g = $this->list();
    }

    private function user(string $role, array $x = []): User
    {
        $i = ++$this->n;
        return User::create($x + ['company_id' => $this->c->id, 'name' => "U$i", 'email' => "u$i@t.test", 'password' => 'x', 'role' => $role, 'active' => true]);
    }

    private function list(): LeadGroup
    {
        $p = Product::create(['company_id' => $this->c->id, 'name' => 'P' . ++$this->n, 'price' => 10]);
        return LeadGroup::create(['company_id' => $this->c->id, 'name' => 'G', 'product_id' => $p->id]);
    }

    private function leads(int $n, ?User $a, string $status, array $x = []): void
    {
        for ($i = 0; $i < $n; $i++) Lead::create($x + ['company_id' => $this->c->id, 'lead_group_id' => $this->g->id,
            'phone' => '017' . str_pad((string) ++$this->n, 8, '0', STR_PAD_LEFT), 'assigned_to' => $a?->id, 'status' => $status]);
    }

    private function has(User $a, ?string $status = null): int
    {
        return Lead::where('assigned_to', $a->id)->when($status, fn ($q) => $q->where('status', $status))->count();
    }

    public function test_moves_only_chosen_statuses_and_splits_evenly(): void
    {
        [$a, $b, $c, $d] = [$this->user('agent'), $this->user('agent'), $this->user('agent'), $this->user('agent')];
        $this->leads(60, $a, 'busy'); $this->leads(40, $a, 'no_answer'); $this->leads(5, $a, 'new'); $this->leads(2, $a, 'order_confirmed');
        $this->actingAs($this->admin)->post('/leads/reassign', ['statuses' => ['busy', 'no_answer'], 'from' => $a->id, 'agents' => [$b->id, $c->id, $d->id]])->assertSessionHas('ok');
        $this->assertSame([7, 34, 33, 33], [$this->has($a), $this->has($b), $this->has($c), $this->has($d)]);
    }

    public function test_moves_only_chosen_groups(): void
    {
        [$a, $b] = [$this->user('agent'), $this->user('agent')];
        $ids = [];
        foreach ([2, 3, 4] as $n) { $this->g = $this->list(); $ids[] = $this->g->id; $this->leads($n, $a, 'busy'); }
        $post = ['statuses' => ['busy'], 'from' => $a->id, 'agents' => [$b->id]];
        $this->actingAs($this->admin)->post('/leads/reassign', $post + ['groups' => [$ids[0], $ids[2]]]);
        $this->assertSame([3, 6], [$this->has($a), $this->has($b)]);
        $this->post('/leads/reassign', $post); // no group = all groups
        $this->assertSame([0, 9], [$this->has($a), $this->has($b)]);
    }

    public function test_all_agents_keeps_targets_own_numbers_and_respects_limit(): void
    {
        [$a, $b] = [$this->user('agent', ['active' => false]), $this->user('agent')];
        $this->leads(10, $a, 'new'); $this->leads(3, $b, 'new'); $this->leads(4, null, 'new');
        $this->actingAs($this->admin)->post('/leads/reassign', ['statuses' => ['new'], 'from' => 'all', 'agents' => [$b->id], 'limit' => 6]);
        $this->assertSame([4, 9, 4], [$this->has($a), $this->has($b), Lead::whereNull('assigned_to')->count()]);
    }

    public function test_new_agent_can_call_number_that_used_up_its_tries(): void
    {
        [$a, $b] = [$this->user('agent'), $this->user('agent')];
        $this->leads(1, $a, 'busy', ['attempts' => 3, 'last_called_at' => now()]);
        $l = Lead::first();
        $this->actingAs($a)->get('/dialer')->assertDontSee("/dialer/{$l->id}/", false);
        $this->actingAs($this->admin)->post('/leads/reassign', ['statuses' => ['busy'], 'from' => $a->id, 'agents' => [$b->id]]);
        $this->flushSession();
        $this->actingAs($b)->get('/dialer')->assertOk()->assertSee("/dialer/{$l->id}/", false);
        $this->post("/dialer/{$l->id}/status", ['status' => 'busy']);
        $this->assertSame([4, 3], [(int) $l->fresh()->attempts, (int) $l->fresh()->attempts_before]);
        $this->get('/dialer')->assertDontSee("/dialer/{$l->id}/", false); // 1 hour gap again
        $this->travel(61)->minutes();
        $this->get('/dialer')->assertSee("/dialer/{$l->id}/", false);
    }

    public function test_product_limited_agent_does_not_get_other_products(): void
    {
        $other = $this->list();
        [$a, $b] = [$this->user('agent'), $this->user('agent', ['product_ids' => [$other->product_id]])];
        $this->leads(3, $a, 'new');
        $this->actingAs($this->admin)->post('/leads/reassign', ['statuses' => ['new'], 'from' => $a->id, 'agents' => [$b->id]])->assertSessionHas('err');
        $this->assertSame(3, $this->has($a));
    }

    public function test_team_leader_cannot_take_other_teams_numbers(): void
    {
        $tl = $this->user('team_leader', ['permissions' => ['assign']]);
        [$mine, $mine2, $foreign] = [$this->user('agent', ['team_leader_id' => $tl->id]), $this->user('agent', ['team_leader_id' => $tl->id]), $this->user('agent')];
        $this->leads(2, $mine2, 'busy'); $this->leads(3, $foreign, 'busy');
        $this->actingAs($tl)->post('/leads/reassign', ['statuses' => ['busy'], 'from' => 'all', 'agents' => [$mine->id]]);
        $this->assertSame([2, 3], [$this->has($mine), $this->has($foreign)]);
        $this->post('/leads/reassign', ['statuses' => ['busy'], 'from' => $mine->id, 'agents' => [$foreign->id]])->assertStatus(422);
    }

    public function test_old_assign_paths_still_work_and_page_loads(): void
    {
        [$a, $b] = [$this->user('agent'), $this->user('agent')];
        $this->leads(5, null, 'new');
        $this->actingAs($this->admin)->post('/leads/assign', ['group_id' => $this->g->id, 'agents' => [$a->id, $b->id]]);
        $this->assertSame([3, 2], [$this->has($a), $this->has($b)]);
        $this->post('/leads/assign', ['ids' => Lead::where('assigned_to', $a->id)->pluck('id')->all(), 'agents' => [$b->id]]);
        $this->assertSame(5, $this->has($b));
        $this->get('/leads')->assertOk()->assertDontSee('id="ra"', false);
        $this->get('/groups?group=' . $this->g->id)->assertOk()->assertSee('id="ra"', false)->assertSee('Agent-wise numbers')->assertDontSee('👥 Leads');
    }
}
