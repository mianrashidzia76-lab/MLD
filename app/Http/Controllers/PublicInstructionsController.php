<?php

namespace App\Http\Controllers;

use App\Models\CrmRecord;
use App\Models\User;
use App\Services\PublicIntake as Intake;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicInstructionsController extends Controller
{
    public function show()
    {
        Intake::enabled();
        return response()->view('public-instruction', ['receipt'=>(string)Str::uuid()])->header('Cache-Control','private, no-store');
    }

    public static function detailsRules(): array
    {
        return [
            'sender_type'=>'required|in:ip,client', 'sender_name'=>'required|string|max:255',
            'sender_email'=>'required|email:rfc|max:254', 'sender_phone'=>'nullable|string|max:40',
            'firm'=>'required_if:sender_type,ip|nullable|string|max:255',
            'ip_reference'=>'nullable|string|max:255', 'client_name'=>'required|string|max:255',
            'client_dob'=>'required|date_format:Y-m-d|before_or_equal:today', 'client_postcode'=>'required|string|max:16',
            'client_phone'=>'nullable|string|max:40', 'claim_type'=>'required|string|max:255',
            'report_type'=>'required|string|max:255', 'interpreter'=>'nullable|string|max:100',
            'access_needs'=>'nullable|string|max:255', 'further_information'=>'nullable|string|max:10000',
        ];
    }

    public function store(Request $r, Intake $intake)
    {
        Intake::enabled(); Intake::origin(); Intake::deliveryReady();
        $data = $r->validate(self::detailsRules()+[
            'receipt'=>'required|uuid', 'signature'=>'required|string|max:255',
            'agree_terms'=>'accepted', 'agree_privacy'=>'accepted', 'website'=>'nullable|max:0',
            'documents'=>'nullable|array|list|max:5', 'documents.*'=>'required|file|mimes:pdf|extensions:pdf|min:1|max:10240',
            'categories'=>'nullable|array|list|max:5','categories.*'=>'required|in:Letter of Instruction,Medical Records,Other',
        ]);
        $email = strtolower(trim($data['sender_email']));
        Intake::sampleGuard($email);
        $files = $r->file('documents',[]);
        $categories = $data['categories'] ?? [];
        if (count($files)!==count($categories) || array_sum(array_map(fn($f)=>$f->getSize(),$files))>20*1024*1024)
            throw ValidationException::withMessages(['documents'=>'Select a category for each PDF; combined size cannot exceed 20 MB.']);
        $receipt = $data['receipt'];
        $existing=DB::table('web_instructions')->where('receipt',$receipt)->first();
        if ($existing) {
            abort_unless(hash_equals($existing->sender_email,$email),409);
            return $this->receipt($receipt,200);
        }
        $intake->scan(array_map(fn($f)=>$f->getPathname(),$files));
        $disk=Storage::disk('local'); $written=[];
        try {
            DB::transaction(function() use($data,$receipt,$email,$files,$categories,$disk,&$written) {
                $payload=collect($data)->except(['receipt','documents','categories','website'])->all();
                $payload['sender_email']=$email; $payload['declarations_at']=now()->toIso8601String();
                $id=DB::table('web_instructions')->insertGetId(['receipt'=>$receipt,'status'=>'Unallocated','sender_email'=>$email,
                    'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
                foreach ($files as $i=>$f) {
                    $path='web-instruction-documents/'.Str::uuid().'.pdf';
                    $written[]=$path;
                    if (!$disk->putFileAs('web-instruction-documents',$f,basename($path))) throw new \RuntimeException('Private storage unavailable');
                    DB::table('web_instruction_files')->insert(['instruction_id'=>$id,'name'=>Str::limit(basename($f->getClientOriginalName()),150,''),
                        'path'=>$path,'category'=>$categories[$i],'sha256'=>hash_file('sha256',$f->getPathname()),'created_at'=>now(),'updated_at'=>now()]);
                }
                Intake::mail($email,'ML Doctors — instruction received',"Thank you. Your online instruction has been received for review.\nSubmission receipt: ".$receipt."\nThis is not a formal MLD case reference. We will contact you once processing is complete.");
                DB::table('audit_events')->insert(['action'=>'Website instruction received (receipt '.$receipt.')','created_at'=>now()]);
            });
        } catch (UniqueConstraintViolationException $e) {
            $disk->delete($written);
            $existing=DB::table('web_instructions')->where('receipt',$receipt)->first();
            if ($existing && hash_equals($existing->sender_email,$email)) return $this->receipt($receipt,200);
            throw $e;
        } catch (\Throwable $e) {
            $disk->delete($written); throw $e;
        }
        return $this->receipt($receipt,201);
    }

    private function receipt(string $receipt,int $status)
    {
        return response()->json(['receipt'=>$receipt,'message'=>'Instruction received for review. A formal MLD reference will follow after processing.'],$status)->header('Cache-Control','private, no-store');
    }

    private function staff(Request $r, bool $edit=false): void
    {
        Intake::enabled();
        abort_unless($r->user() && ($edit ? $r->user()->canEdit('cases') : $r->user()->canAccess('cases')),403);
    }
    public function index(Request $r)
    {
        $this->staff($r);
        $items=DB::table('web_instructions')->select('web_instructions.*')->selectSub(DB::table('web_instruction_files')->selectRaw('count(*)')->whereColumn('instruction_id','web_instructions.id'),'document_count')->selectSub(DB::table('users')->select('name')->whereColumn('users.id','web_instructions.assigned_to'),'assigned_name')->whereIn('status',['Unallocated','Allocated','Awaiting information'])
            ->latest('created_at')->paginate(25);
        return response()->view('unallocated-instructions',compact('items'))->header('Cache-Control','private, no-store');
    }
    public function review(Request $r,int $id)
    {
        $this->staff($r);
        $item=DB::table('web_instructions')->find($id); abort_unless($item,404);
        $payload=json_decode($item->payload,true,512,JSON_THROW_ON_ERROR);
        $documents=DB::table('web_instruction_files')->where('instruction_id',$id)->get();
        $staff=User::where('active',true)->whereIn('role',['admin','staff'])->get()->filter(fn($u)=>$u->canEdit('cases'));
        return response()->view('unallocated-review',compact('item','payload','documents','staff'))->header('Cache-Control','private, no-store');
    }
    public function document(Request $r,int $id,int $document)
    {
        $this->staff($r);
        $file=DB::table('web_instruction_files')->where('instruction_id',$id)->where('id',$document)->first();
        abort_unless($file && Storage::disk('local')->exists($file->path),404);
        return Storage::disk('local')->download($file->path,'instruction-'.$document.'.pdf',['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
    public function action(Request $r,int $id)
    {
        $this->staff($r,true);
        $action=$r->validate(['action'=>'required|in:allocate,request_info,reject,archive,process','assigned_to'=>'nullable|integer','reviewed'=>'nullable|accepted','authorized'=>'nullable|accepted'])['action'];
        if ($action==='process') {
            $r->validate(['reviewed'=>'accepted','authorized'=>'accepted']);
            $details=$r->validate(self::detailsRules());
            // Sender email is immutable; a changed address would require a separate verified process.
            $reference=$this->process($r,$id,$details);
            return redirect('/records/cases/'.$reference)->with('success','Online instruction processed. Confirmation and activation email queued.');
        }
        DB::transaction(function() use($r,$id,$action){
            $item=DB::table('web_instructions')->where('id',$id)->lockForUpdate()->first(); abort_unless($item,404);
            abort_unless(in_array($item->status,['Unallocated','Allocated','Awaiting information'],true),409);
            $changes=['updated_at'=>now()];
            if ($action==='allocate') {
                $staff=User::find($r->integer('assigned_to')); abort_unless($staff && $staff->active && $staff->canEdit('cases'),422);
                $changes+=['status'=>'Allocated','assigned_to'=>$staff->id];
            } elseif ($action==='request_info') {
                $changes['status']='Awaiting information';
                Intake::mail($item->sender_email,'ML Doctors — further information required','Your instruction is being reviewed. Please contact ML Doctors quoting your submission receipt: '.$item->receipt.'. Do not send medical records by ordinary email.');
            } elseif ($action==='reject') {
                $changes['status']='Rejected';
                Intake::mail($item->sender_email,'ML Doctors — instruction update','We are unable to proceed with your online instruction. Please contact ML Doctors quoting '.$item->receipt.' for further information.');
            } else $changes['status']='Archived';
            DB::table('web_instructions')->where('id',$id)->update($changes);
            DB::table('audit_events')->insert(['user_id'=>$r->user()->id,'action'=>'Website instruction '.$action.' (receipt '.$item->receipt.')','created_at'=>now()]);
        });
        return back()->with('success','Instruction updated.');
    }
    private function process(Request $r,int $id,array $details): int
    {
        Intake::origin(); Intake::deliveryReady();
        // The unique CRM reference index also protects against concurrent manual case creation.
        for ($attempt=0;$attempt<5;$attempt++) {
            try {
                return DB::transaction(function() use($r,$id,$details){
                    $item=DB::table('web_instructions')->where('id',$id)->lockForUpdate()->first(); abort_unless($item,404);
                    if ($item->case_id) return (int)$item->case_id; // idempotent conversion
                    abort_unless(in_array($item->status,['Unallocated','Allocated','Awaiting information'],true),409);
                    abort_unless(hash_equals($item->sender_email,strtolower(trim($details['sender_email']))),422);
                    $email=$item->sender_email; Intake::sampleGuard($email);
                    $reference=CrmRecord::nextCaseReference('MLD');
                    $original=json_decode($item->payload,true,512,JSON_THROW_ON_ERROR);
                    $case=CrmRecord::create(['module'=>'cases','reference'=>$reference,'title'=>$details['client_name'],'status'=>'New','created_by'=>$r->user()->id,
                        'data'=>['reference'=>$reference,'status'=>'New','stage'=>'New','client_name'=>$details['client_name'],
                            'date_of_birth'=>$details['client_dob'],'postcode'=>$details['client_postcode'],'phone'=>$details['client_phone']??null,
                            'client_email'=>$details['sender_type']==='client'?$email:null,'ip_reference'=>$details['ip_reference']??null,
                            'instructing_party'=>$details['sender_type']==='ip'?$details['firm']:'Direct client',
                            'file_handler'=>$details['sender_name'],'file_handler_email'=>$email,
                            'accident_type'=>'Other','accident_type_other'=>$details['claim_type'],'report_type'=>'Other','report_type_other'=>$details['report_type'],
                            'expertise_required'=>$details['report_type'],'notes'=>$details['further_information']??null,
                            'instructions_received'=>substr($item->created_at,0,10),'online_instruction'=>['receipt'=>$item->receipt,'submitted'=>$original,'reviewed'=>$details]]]);
                    foreach (DB::table('web_instruction_files')->where('instruction_id',$id)->get() as $file) {
                        $disk=Storage::disk('local');
                        abort_unless($disk->exists($file->path)&&hash_equals($file->sha256,hash_file('sha256',$disk->path($file->path))),503,'Document integrity check failed.');
                        DB::table('documents')->insert(['case_id'=>$case->id,'user_id'=>$r->user()->id,'name'=>$file->name,'path'=>$file->path,
                            'category'=>match($file->category){'Letter of Instruction'=>'Instruction Letter from IP','Medical Records'=>'Medical Records',default=>'Other'},'created_at'=>now(),'updated_at'=>now()]);
                    }
                    DB::table('web_case_viewers')->insertOrIgnore(['email'=>$email,'active'=>true,'created_at'=>now(),'updated_at'=>now()]);
                    $viewer=DB::table('web_case_viewers')->where('email',$email)->lockForUpdate()->first();
                    abort_unless($viewer && $viewer->active,409,'Viewer access is disabled; contact an administrator.');
                    DB::table('web_case_grants')->insert(['viewer_id'=>$viewer->id,'case_id'=>$case->id,'created_at'=>now(),'updated_at'=>now()]);
                    Intake::event($case->id,'Instruction received',$item->created_at);
                    Intake::event($case->id,'Instruction reviewed and processed');
                    Intake::recordStage($case);
                    $token=Intake::token($viewer->id,10080);
                    Intake::mail($email,'ML Doctors — case processed: '.$reference,"Your instruction has been received and processed.\nMLD reference: ".$reference."\nActivate your website-only case tracking access using this single-use link (valid for 7 days): ".Intake::origin().'/view-your-case/activate/'.$token."\nFor future access, visit ".Intake::origin()."/view-your-case and request a fresh email sign-in link.");
                    DB::table('web_instructions')->where('id',$id)->update(['case_id'=>$case->id,'status'=>'Processed','updated_at'=>now()]);
                    DB::table('audit_events')->insert(['user_id'=>$r->user()->id,'record_id'=>$case->id,'action'=>'Processed website instruction','created_at'=>now()]);
                    return (int)$case->id;
                });
            } catch (UniqueConstraintViolationException $e) { if ($attempt===4) throw $e; }
        }
        throw new \RuntimeException('Reference allocation failed.');
    }
}
