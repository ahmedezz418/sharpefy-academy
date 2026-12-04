<?php
namespace App\Http\Controllers;
use App\Models\{OrganizationRequest,Program,Specialty,Invoice};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class HostProgramController extends Controller {
    private function owned(Request $r,OrganizationRequest $organization): void {
        abort_unless($organization->user_id===$r->user()->id&&$organization->kind==='host'&&$organization->status==='approved'&&!$r->user()->isChild(),403);
        abort_unless($organization->monthly_cents===0||($organization->access_until&&$organization->access_until->isFuture()),403);
    }
    public function index(Request $r,OrganizationRequest $organization) {
        $this->owned($r,$organization);
        $programs=Program::where('host_request_id',$organization->id)->with('lessons')->get();
        $sales=Invoice::where('snapshot->host_request_id',$organization->id)->where('status','paid')->with('payments.refunds')->latest()->limit(100)->get();
        return response()->view('academy.host',['title'=>'Host','description'=>'Host','publicPath'=>'spaces','noindex'=>true,'organization'=>$organization,'programs'=>$programs,'specialties'=>Specialty::with('department')->get(),'sales'=>$sales])->header('Cache-Control','private,no-store');
    }
    public function create(Request $r,OrganizationRequest $organization) {
        $this->owned($r,$organization);$d=$r->validate(['fr'=>'required|string|max:255','en'=>'required|string|max:255','specialty_id'=>'required|integer|exists:specialties,id','type'=>'required|in:Insight,Skill','level'=>'required|in:F,P,E,X','price_cents'=>'required|integer|min:100|max:10000000','weeks'=>'required|integer|min:1|max:52']);
        DB::transaction(function()use($r,$organization,$d){
            \App\Services\SettingLock::lock();$specialty=Specialty::with('department')->findOrFail($d['specialty_id']);
            $prefix=strtoupper($specialty->department->slug).'-'.$specialty->code.'-'.($d['type']==='Insight'?'I':'S').'-'.$d['level'];
            $number=1+Program::where('code','like',$prefix.'%')->pluck('code')->map(fn($c)=>(int)substr($c,strlen($prefix)))->max();abort_if($number>9999,409);$code=$prefix.str_pad($number,4,'0',STR_PAD_LEFT);
            $p=new Program(['code'=>$code,'slug'=>strtolower($code),'department_id'=>$specialty->department_id,'title'=>['fr'=>$d['fr'],'en'=>$d['en']],'level'=>$d['level'],'weeks'=>$d['weeks'],'sessions_count'=>1,'minutes_per_session'=>30]);
            $p->host_request_id=$organization->id;$p->created_by=$r->user()->id;$p->specialty_id=$specialty->id;$p->programme_type=$d['type'];$p->price_cents=$d['price_cents'];$p->save();
        });return back()->with('status',__('academy.save'));
    }
    public function content(\App\Http\Requests\LessonRequest $r,OrganizationRequest $organization,Program $program) {
        $this->owned($r,$organization);abort_unless((int)$program->host_request_id===$organization->id,403);
        $r->validate(['titles.fr'=>'required|string|max:255','titles.en'=>'required|string|max:255']);
        app(\App\Services\ContentService::class)->save($program,$r->validated(),upload:$r->file('upload'));return back()->with('status',__('academy.save'));
    }
    public function show(Request $r,string $locale,string $code) {
        $program=Program::where('code',$code)->whereNotNull('host_request_id')->firstOrFail();
        abort_unless(app(\App\Services\AcademyLaunch::class)->programmeOpen($program),404);
        return view('academy.host-program',['title'=>$program->title,'description'=>$program->title,'program'=>$program,'publicPath'=>'host/'.$code]);
    }
}
