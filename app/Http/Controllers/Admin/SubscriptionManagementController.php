<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubscriptionManagementController extends Controller
{
    private function master(): void
    {
        abort_unless(auth('admin')->check() && (int) auth('admin')->user()->role_id === 1, 403);
    }

    public function index()
    {
        $this->master();
        $plans = DB::table('aleefshop_subscription_plan_catalog')->orderBy('sort_order')->orderBy('name')->paginate(25, ['*'], 'plans_page');
        $components = DB::table('aleefshop_subscription_component_catalog')->orderBy('component_type')->orderBy('sort_order')->paginate(50, ['*'], 'components_page');
        $subscriptions = DB::table('aleefshop_subscriptions')->orderByDesc('id')->paginate(40, ['*'], 'subscriptions_page');
        return view('admin-views.subscription-engine.index', compact('plans', 'components', 'subscriptions'));
    }

    public function storePlan(Request $request)
    {
        $this->master();
        $d = $request->validate([
            'plan_code'=>['required','string','max:80','regex:/^[a-zA-Z0-9._-]+$/','unique:aleefshop_subscription_plan_catalog,plan_code'],
            'name'=>['required','string','max:150'],'description'=>['nullable','string','max:2000'],
            'currency_code'=>['required','string','size:3'],'base_price'=>['required','numeric','min:0'],
            'billing_interval_count'=>['required','integer','min:1','max:120'],
            'billing_interval_unit'=>['required',Rule::in(['day','week','month','year'])],
            'trial_duration_value'=>['nullable','integer','min:0','max:3650'],
            'trial_duration_unit'=>['nullable',Rule::in(['day','week','month','year'])],
            'grace_period_days'=>['nullable','integer','min:0','max:365'],
        ]);
        DB::table('aleefshop_subscription_plan_catalog')->insert([
            'plan_code'=>strtolower($d['plan_code']),'name'=>$d['name'],'description'=>$d['description']??null,
            'currency_code'=>strtoupper($d['currency_code']),'base_price'=>$d['base_price'],
            'billing_interval_count'=>$d['billing_interval_count'],'billing_interval_unit'=>$d['billing_interval_unit'],
            'trial_duration_value'=>$d['trial_duration_value']??0,'trial_duration_unit'=>$d['trial_duration_unit']??'day',
            'grace_period_days'=>$d['grace_period_days']??0,'is_active'=>0,'sort_order'=>100,
            'created_by'=>auth('admin')->id(),'created_at'=>now(),'updated_at'=>now(),
        ]);
        return back()->with('success','Plan created as inactive. Review the contract and price before enabling.');
    }

    public function storeComponent(Request $request)
    {
        $this->master();
        $d = $request->validate([
            'component_key'=>['required','string','max:120','regex:/^[a-zA-Z0-9._-]+$/','unique:aleefshop_subscription_component_catalog,component_key'],
            'label'=>['required','string','max:160'],
            'component_type'=>['required',Rule::in(['module_addon','feature_pack','capacity_upgrade','service_mode','other'])],
            'charge_model'=>['required',Rule::in(['flat','percentage','credits'])],
            'default_price'=>['required','numeric','min:0'],'currency_code'=>['nullable','string','size:3'],
            'billing_unit'=>['required',Rule::in(['per_period','per_month','per_year','one_time','per_day','per_order'])],
            'reference_key'=>['nullable','string','max:120'],
        ]);
        DB::table('aleefshop_subscription_component_catalog')->insert([
            'component_key'=>strtolower($d['component_key']),'label'=>$d['label'],'component_type'=>$d['component_type'],
            'charge_model'=>$d['charge_model'],'default_price'=>$d['default_price'],
            'currency_code'=>isset($d['currency_code'])?strtoupper($d['currency_code']):null,
            'billing_unit'=>$d['billing_unit'],'reference_key'=>$d['reference_key']??null,
            'is_active'=>0,'sort_order'=>100,'configuration'=>json_encode(['created_via'=>'master_admin']),
            'created_by'=>auth('admin')->id(),'created_at'=>now(),'updated_at'=>now(),
        ]);
        return back()->with('success','Component saved as inactive. Set price/reference and enable it after review.');
    }

    public function updatePlan(Request $request, int $id)
    {
        $this->master();
        $existingPlan = DB::table('aleefshop_subscription_plan_catalog')->where('id', $id)->first();
        abort_unless($existingPlan, 404);
        $d = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'currency_code' => ['required', 'string', 'size:3'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'billing_interval_count' => ['required', 'integer', 'min:1', 'max:120'],
            'billing_interval_unit' => ['required', Rule::in(['day','week','month','year'])],
            'trial_duration_value' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'trial_duration_unit' => ['nullable', Rule::in(['day','week','month','year'])],
            'grace_period_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        DB::table('aleefshop_subscription_plan_catalog')->where('id', $id)->update([
            'name' => $d['name'],
            'description' => array_key_exists('description', $d) ? $d['description'] : $existingPlan->description,
            'currency_code' => strtoupper($d['currency_code']),
            'base_price' => $d['base_price'],
            'billing_interval_count' => $d['billing_interval_count'],
            'billing_interval_unit' => $d['billing_interval_unit'],
            'trial_duration_value' => $d['trial_duration_value'] ?? 0,
            'trial_duration_unit' => $d['trial_duration_unit'] ?? 'day',
            'grace_period_days' => $d['grace_period_days'] ?? 0,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Plan catalogue updated. Existing contracts keep their immutable terms snapshot.');
    }

    public function updateComponent(Request $request, int $id)
    {
        $this->master();
        abort_unless(DB::table('aleefshop_subscription_component_catalog')->where('id', $id)->exists(), 404);
        $d = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'default_price' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'billing_unit' => ['required', Rule::in(['per_period','per_month','per_year','one_time','per_day','per_order'])],
            'reference_key' => ['nullable', 'string', 'max:120'],
        ]);

        DB::table('aleefshop_subscription_component_catalog')->where('id', $id)->update([
            'label' => $d['label'],
            'default_price' => $d['default_price'],
            'currency_code' => isset($d['currency_code']) ? strtoupper($d['currency_code']) : null,
            'billing_unit' => $d['billing_unit'],
            'reference_key' => $d['reference_key'] ?? null,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Component catalogue updated. Existing contracts keep their immutable terms snapshot.');
    }

    public function togglePlan(int $id)
    {
        $this->master();
        $row=DB::table('aleefshop_subscription_plan_catalog')->where('id',$id)->first();
        abort_unless($row,404);
        DB::table('aleefshop_subscription_plan_catalog')->where('id',$id)->update(['is_active'=>!$row->is_active,'updated_at'=>now()]);
        return back()->with('success','Plan status updated.');
    }

    public function toggleComponent(int $id)
    {
        $this->master();
        $row=DB::table('aleefshop_subscription_component_catalog')->where('id',$id)->first();
        abort_unless($row,404);
        DB::table('aleefshop_subscription_component_catalog')->where('id',$id)->update(['is_active'=>!$row->is_active,'updated_at'=>now()]);
        return back()->with('success','Component status updated.');
    }

    public function assign(Request $request, SubscriptionManagementService $engine)
    {
        $this->master();
        $d=$request->validate([
            'subject_type'=>['required',Rule::in(['vendor','store','provider','organization'])],
            'subject_id'=>['required','integer','min:1'],'vendor_id'=>['nullable','integer','min:1'],
            'store_id'=>['nullable','integer','min:1'],'plan_id'=>['required','integer','exists:aleefshop_subscription_plan_catalog,id'],
            'currency_code'=>['required','string','size:3'],'trial_duration_value'=>['nullable','integer','min:0','max:3650'],
            'trial_duration_unit'=>['nullable',Rule::in(['day','week','month','year'])],
            'components_json'=>['nullable','string','max:30000'],'entitlements_json'=>['nullable','string','max:30000'],
            'auto_renew'=>['nullable','boolean'],
        ]);
        $jsonArray=function($raw,$field){
            if(trim((string)$raw)==='') return [];
            $value=json_decode($raw,true);
            if(!is_array($value)||json_last_error()!==JSON_ERROR_NONE) abort(422,$field.' must be a valid JSON array.');
            return $value;
        };
        $subscription=$engine->create([
            'subject_type'=>$d['subject_type'],'subject_id'=>(int)$d['subject_id'],
            'vendor_id'=>$d['vendor_id']??null,'store_id'=>$d['store_id']??null,
            'plan_id'=>(int)$d['plan_id'],'currency_code'=>strtoupper($d['currency_code']),
            'trial_duration_value'=>$d['trial_duration_value']??null,'trial_duration_unit'=>$d['trial_duration_unit']??null,
            'auto_renew'=>(bool)($d['auto_renew']??false),
            'components'=>$jsonArray($d['components_json']??'','components_json'),
            'entitlements'=>$jsonArray($d['entitlements_json']??'','entitlements_json'),
            'created_by'=>auth('admin')->id(),
        ]);
        return back()->with('success','Subscription created: '.$subscription->subscription_code.' ('.$subscription->status.').');
    }
}