<?php

namespace Tests\Feature;

use App\Models\{Company, Lead, LeadGroup, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentGroupListTest extends TestCase
{
    use RefreshDatabase;

    private Company $c; private User $a; private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->c = Company::create(['name' => 'C']);
        $this->a = $this->agent();
    }

    private function agent(): User
    {
        return User::create(['company_id' => $this->c->id, 'name' => 'A', 'email' => 'a' . ++$this->n . '@t.test', 'password' => 'x', 'role' => 'agent', 'active' => true]);
    }

    private function group(string $name): LeadGroup { return LeadGroup::create(['company_id' => $this->c->id, 'name' => $name]); }

    private function lead(LeadGroup $g, string $status, array $x = []): Lead
    {
        return Lead::create($x + ['company_id' => $this->c->id, 'lead_group_id' => $g->id, 'assigned_to' => $this->a->id, 'status' => $status,
            'phone' => '017' . str_pad((string) ++$this->n, 8, '0', STR_PAD_LEFT)]);
    }

    public function test_agent_lands_on_list_and_sees_own_groups_with_counts(): void
    {
        $g = $this->group('GARMENTS'); $done = $this->group('FINISHED'); $other = $this->group('NOT MINE');
        $this->lead($g, 'new'); $this->lead($g, 'new');
        $this->lead($g, 'busy', ['attempts' => 1]);
        $this->lead($g, 'busy', ['attempts' => 3]);
        $this->lead($g, 'busy', ['attempts' => 4, 'attempts_before' => 3]);
        $this->lead($g, 'call_back', ['callback_at' => now()->subMinute()]);
        $this->lead($g, 'call_back', ['callback_at' => now()->addDay()]);
        $this->lead($g, 'not_interested');
        $this->lead($done, 'not_interested');
        $this->lead($other, 'new', ['assigned_to' => $this->agent()->id]);

        $this->actingAs($this->a)->get('/dashboard')->assertRedirect('/dialer/lists');
        $this->get('/dialer/lists')->assertOk()->assertSee('কল বাকি ৫ · মোট ৮')->assertSee('কল বাকি ০ · মোট ১')
            ->assertSeeInOrder(['GARMENTS', 'FINISHED'])->assertDontSee('NOT MINE');
    }

    public function test_tapping_a_group_opens_the_call_page_with_its_number(): void
    {
        $g1 = $this->group('ONE'); $g2 = $this->group('TWO');
        $this->lead($g1, 'new'); $l2 = $this->lead($g2, 'new');
        $this->actingAs($this->a)->get("/dialer/lists/{$g2->id}/call")->assertRedirect('/dialer');
        $this->assertSame($l2->id, $this->get('/dialer')->assertOk()->viewData('lead')->id);
        $this->get('/dialer/lists/' . $this->group('X')->id . '/call')->assertNotFound();
    }
}
