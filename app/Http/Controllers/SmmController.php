<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\LeadGroup;
use App\Models\SmmClick;
use App\Models\User;
use Illuminate\Http\Request;

/** SMM: one-click WhatsApp chat on uploaded numbers, own agent assignment, click history */
class SmmController extends Controller
{
    protected function cid() { return auth()->user()->company_id; }

    protected function agents()
    {
        $u = auth()->user();
        return $u->isTL() ? $u->agents()->where('active', true)->get()
            : User::where('company_id', $this->cid())->where('role', 'agent')->where('active', true)->get();
    }

    protected function templates(): array
    {
        $t = auth()->user()->company->setting('smm_templates', []);
        return $t ?: ['আসসালামু আলাইকুম {name}, {product} সম্পর্কে জানতে চাইলে এখানে মেসেজ দিন। - {company}'];
    }

    /** staff page: numbers + assign + templates */
    public function index(Request $r)
    {
        $u = auth()->user();
        $agents = $this->agents();
        $q = $this->filtered($r, Lead::where('company_id', $this->cid()))->with('group.product', 'smmAgent');
        if ($u->isTL()) $q->where(fn ($w) => $w->whereNull('smm_agent_id')->orWhereIn('smm_agent_id', $agents->pluck('id')));
        $leads = $q->latest('id')->paginate(50)->withQueryString();
        $groups = LeadGroup::where('company_id', $this->cid())->with('product')->latest()->get();
        $summary = Lead::where('company_id', $this->cid())->whereIn('smm_agent_id', $agents->pluck('id'))
            ->selectRaw('smm_agent_id, count(*) c, sum(case when wa_clicks > 0 then 1 else 0 end) done')->groupBy('smm_agent_id')->get()->keyBy(fn ($x) => (int) $x->smm_agent_id);
        return view('smm.index', ['leads' => $leads, 'groups' => $groups, 'agents' => $agents, 'summary' => $summary,
            'templates' => $this->templates(), 'staff' => true]);
    }

    /** agent page: only numbers given to me for SMM */
    public function mine(Request $r)
    {
        $me = auth()->user();
        $leads = $this->filtered($r, Lead::where('smm_agent_id', $me->id))->with('group.product')->orderBy('wa_clicks')->orderBy('id')->paginate(50)->withQueryString();
        $groups = LeadGroup::whereIn('id', Lead::where('smm_agent_id', $me->id)->select('lead_group_id'))->with('product')->get();
        return view('smm.index', ['leads' => $leads, 'groups' => $groups, 'agents' => collect(), 'summary' => collect(),
            'templates' => $this->templates(), 'staff' => false]);
    }

    protected function filtered(Request $r, $q)
    {
        if ($r->group) $q->where('lead_group_id', $r->group);
        if ($r->agent) $q->where('smm_agent_id', $r->agent === 'none' ? null : $r->agent);
        if ($r->done === 'yes') $q->where('wa_clicks', '>', 0);
        if ($r->done === 'no') $q->where('wa_clicks', 0);
        if ($r->phone) $q->where(fn ($w) => $w->where('phone', 'like', '%' . $r->phone . '%')->orWhere('name', 'like', '%' . $r->phone . '%'));
        return $q;
    }

    /** split numbers evenly among the chosen agents (100 → 34/33/33) */
    public function assign(Request $r)
    {
        $r->validate(['agents' => 'required|array|min:1']);
        $agents = $this->agents()->whereIn('id', array_map('intval', $r->agents))->pluck('id')->values();
        abort_if($agents->isEmpty(), 422);
        $q = Lead::where('company_id', $this->cid());
        if ($r->ids) $q->whereIn('id', $r->ids);
        elseif ($r->group_id) { $q->where('lead_group_id', $r->group_id); if (!$r->boolean('include_assigned')) $q->whereNull('smm_agent_id'); }
        else return back()->with('err', 'Select numbers or a list');
        if (auth()->user()->isTL()) $q->where(fn ($w) => $w->whereNull('smm_agent_id')->orWhereIn('smm_agent_id', $this->agents()->pluck('id')));
        $ids = $q->orderBy('id')->pluck('id');
        foreach ($ids->values() as $i => $id) Lead::where('id', $id)->update(['smm_agent_id' => $agents[$i % $agents->count()]]);
        return back()->with('ok', $ids->count() . ' numbers given to ' . $agents->count() . ' agent(s) for SMM');
    }

    public function unassign(Request $r)
    {
        $q = Lead::where('company_id', $this->cid())->whereNotNull('smm_agent_id');
        if ($r->ids) $q->whereIn('id', $r->ids);
        elseif ($r->from_agent) { $q->where('smm_agent_id', $r->from_agent)->where('wa_clicks', 0); if ($r->group) $q->where('lead_group_id', $r->group); }
        else return back()->with('err', 'Select numbers or an agent');
        if (auth()->user()->isTL()) $q->whereIn('smm_agent_id', $this->agents()->pluck('id'));
        $n = $q->update(['smm_agent_id' => null]);
        return back()->with('ok', "$n numbers taken back");
    }

    public function templatesSave(Request $r)
    {
        $c = auth()->user()->company;
        $t = array_values(array_filter(array_map('trim', (array) $r->input('templates', [])), fn ($x) => $x !== ''));
        $s = $c->settings ?? [];
        $s['smm_templates'] = array_slice($t, 0, 10);
        $c->update(['settings' => $s]);
        return back()->with('ok', 'Messages saved');
    }

    /** one click: log it, then open WhatsApp (phone app / desktop app / web) with the message */
    public function go(Request $r, Lead $lead)
    {
        $u = auth()->user();
        abort_if((int) $lead->company_id !== (int) $u->company_id, 404);
        if ($u->isAgent()) abort_unless((int) $lead->smm_agent_id === (int) $u->id, 403);
        $lead->load('group.product');
        $tpls = $this->templates();
        $tpl = $tpls[(int) $r->t] ?? $tpls[0];
        $msg = strtr($tpl, ['{name}' => $lead->name ?: '', '{product}' => $lead->group->product->name ?? '', '{company}' => $u->company->name, '{phone}' => $lead->phone]);
        $num = '88' . $lead->phone;
        $device = in_array($r->d, ['app', 'web']) ? $r->d : 'mobile';
        SmmClick::create(['company_id' => $lead->company_id, 'lead_id' => $lead->id, 'user_id' => $u->id, 'phone' => $lead->phone, 'device' => $device, 'message' => $msg]);
        $lead->forceFill(['wa_clicks' => $lead->wa_clicks + 1, 'wa_last_at' => now()])->save();
        $url = match ($device) {
            'app' => 'whatsapp://send?phone=' . $num . '&text=' . rawurlencode($msg),
            'web' => 'https://web.whatsapp.com/send?phone=' . $num . '&text=' . rawurlencode($msg),
            default => 'https://wa.me/' . $num . '?text=' . rawurlencode($msg),
        };
        return redirect()->away($url);
    }

    public function history(Request $r)
    {
        $u = auth()->user();
        $q = SmmClick::where('company_id', $u->company_id)->with('user', 'lead.group');
        if ($u->isAgent()) $q->where('user_id', $u->id);
        elseif ($u->isTL()) $q->whereIn('user_id', $this->agents()->pluck('id')->push($u->id));
        if ($r->user) $q->where('user_id', $r->user);
        if ($r->date) $q->whereDate('created_at', $r->date);
        $rows = $q->latest()->paginate(50)->withQueryString();
        $today = SmmClick::where('company_id', $u->company_id)->whereDate('created_at', today())
            ->when($u->isAgent(), fn ($w) => $w->where('user_id', $u->id))
            ->selectRaw('user_id, count(*) c')->groupBy('user_id')->with('user')->get();
        return view('smm.history', ['rows' => $rows, 'today' => $today, 'agents' => $u->isAgent() ? collect() : $this->agents()]);
    }
}
