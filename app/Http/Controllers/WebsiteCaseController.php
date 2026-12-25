<?php

namespace App\Http\Controllers;

use App\Models\CrmRecord;
use App\Services\PublicIntake as Intake;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebsiteCaseController extends Controller
{
    private function page(string $view,array $data=[])
    {
        return response()->view($view,$data)->header('Cache-Control','private, no-store, max-age=0')
            ->header('Referrer-Policy','no-referrer')->header('X-Robots-Tag','noindex, nofollow');
    }
    public function login(Request $r)
    {
        Intake::enabled();
        if ($this->viewer($r)) return redirect('/view-your-case/cases');
        return $this->page('website-case-login');
    }
    public function send(Request $r)
    {
        Intake::enabled(); Intake::origin(); Intake::deliveryReady();
        $d=$r->validate(['email'=>'required|email:rfc|max:254','reference'=>'required|string|max:50']);
        $email=strtolower(trim($d['email'])); Intake::sampleGuard($email);
        $viewer=DB::table('web_case_viewers')->where('email',$email)->where('active',true)->first();
        if ($viewer && CrmRecord::where('module','cases')->where('reference',strtoupper(trim($d['reference'])))
            ->whereIn('id',DB::table('web_case_grants')->select('case_id')->where('viewer_id',$viewer->id))->exists()) {
            DB::transaction(function() use($viewer,$email){
                $token=Intake::token($viewer->id);
                Intake::mail($email,'ML Doctors — secure case access',"Use this single-use sign-in link within 30 minutes: ".Intake::origin().'/view-your-case/activate/'.$token);
            });
        }
        return $this->page('website-case-login',['message'=>'If the details match an authorised case, a secure email link will be sent.']);
    }
    public function activation(string $token)
    {
        Intake::enabled();
        // GET does not consume token; automated email-link scanners cannot activate an account.
        return $this->page('website-case-activate',['token'=>$token]);
    }
    public function activate(Request $r,string $token)
    {
        Intake::enabled();
        $user=DB::transaction(function() use($token){
            $row=DB::table('web_viewer_tokens')->where('digest',hash('sha256',$token))->whereNull('used_at')->where('expires_at','>',now())->lockForUpdate()->first();
            abort_unless($row,410,'This link is invalid or expired. Request a fresh link.');
            $viewer=DB::table('web_case_viewers')->where('id',$row->viewer_id)->where('active',true)->lockForUpdate()->first();
            abort_unless($viewer,410);
            DB::table('web_viewer_tokens')->where('id',$row->id)->update(['used_at'=>now(),'updated_at'=>now()]);
            DB::table('web_case_viewers')->where('id',$viewer->id)->update(['verified_at'=>$viewer->verified_at??now(),'updated_at'=>now()]);
            return $viewer;
        });
        $r->session()->regenerate(); $r->session()->put(['website_viewer_id'=>$user->id,'website_viewer_expires'=>now()->addMinutes(30)->timestamp]);
        return redirect('/view-your-case/cases');
    }
    private function viewer(Request $r)
    {
        if (!$r->session()->has('website_viewer_id') || $r->session()->get('website_viewer_expires',0)<=now()->timestamp) return null;
        return DB::table('web_case_viewers')->where('id',$r->session()->get('website_viewer_id'))->whereNotNull('verified_at')->where('active',true)->first();
    }
    public function cases(Request $r,?int $case=null)
    {
        Intake::enabled(); $viewer=$this->viewer($r);
        if (!$viewer) return redirect('/view-your-case');
        $query=CrmRecord::where('module','cases')->whereIn('id',DB::table('web_case_grants')->select('case_id')->where('viewer_id',$viewer->id));
        if ($case !== null) {
            $selected=(clone $query)->whereKey($case)->firstOrFail();
            $events=DB::table('web_public_events')->where('case_id',$selected->id)->orderBy('occurred_at')->orderBy('id')->get(['stage','occurred_at']);
        } else {$selected=null;$events=collect();}
        // Query returns only references; no internal notes, clinical details, filenames, financials or claimant data in rendered portal.
        $cases=$query->orderByDesc('id')->get(['id','reference']);
        return $this->page('website-case-history',compact('cases','selected','events'));
    }
    public function logout(Request $r)
    {
        Intake::enabled();
        $r->session()->forget(['website_viewer_id','website_viewer_expires']); $r->session()->regenerate();
        return redirect('/view-your-case');
    }
}
