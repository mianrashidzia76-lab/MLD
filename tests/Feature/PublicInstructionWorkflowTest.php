<?php

namespace Tests\Feature;

use App\Models\CrmRecord;
use App\Models\User;
use App\Services\PublicIntake;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicInstructionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['public_intake.enabled'=>true,'public_intake.sample_only'=>true,'public_intake.send_mail'=>false,
            'public_intake.origin'=>'https://example.invalid']);
    }

    private function sample(): array
    {
        return ['receipt'=>(string)Str::uuid(),'sender_type'=>'client','sender_name'=>'Sample Sender',
            'sender_email'=>'sender@example.invalid','client_name'=>'Sample Claimant','client_dob'=>'1990-01-01',
            'client_postcode'=>'ZZ1 1ZZ','claim_type'=>'Sample claim','report_type'=>'Sample report',
            'signature'=>'Sample Sender','agree_terms'=>'yes','agree_privacy'=>'yes'];
    }

    public function test_guest_intake_and_duplicate_receipt_does_not_create_case(): void
    {
        $data=$this->sample();
        $this->postJson('/instruct-online',$data)->assertCreated();
        $this->postJson('/instruct-online',$data)->assertOk();
        $this->assertDatabaseCount('web_instructions',1);
        $this->assertDatabaseCount('web_mail_outbox',1);
        $this->assertDatabaseMissing('crm_records',['module'=>'cases','title'=>'Sample Claimant']);
        $this->get('/unallocated-cases')->assertRedirect('/login');
    }

    public function test_staff_process_and_single_use_tracking_access(): void
    {
        $data=$this->sample();
        $this->postJson('/instruct-online',$data)->assertCreated();
        $id=DB::table('web_instructions')->value('id');
        $admin=User::factory()->create(['role'=>'admin','active'=>true]);
        $this->actingAs($admin)->get('/unallocated-cases')->assertOk()->assertSee('Sample Claimant');
        $this->post('/unallocated-cases/'.$id,$data+['action'=>'process'])->assertSessionHasErrors(['reviewed','authorized']);
        $this->post('/unallocated-cases/'.$id,$data+['action'=>'process','reviewed'=>'yes','authorized'=>'yes'])->assertRedirect();
        $case=CrmRecord::where('module','cases')->where('title','Sample Claimant')->firstOrFail();
        $this->assertStringStartsWith('MLD',$case->reference);
        $this->assertDatabaseHas('web_instructions',['id'=>$id,'status'=>'Processed','case_id'=>$case->id]);
        $this->post('/unallocated-cases/'.$id,$data+['action'=>'process','reviewed'=>'yes','authorized'=>'yes'])->assertRedirect();
        $this->assertDatabaseCount('web_case_grants',1);
        $this->assertDatabaseCount('web_mail_outbox',2);
        $other=CrmRecord::create(['module'=>'cases','title'=>'Other private case','reference'=>'MLD-OTHER','status'=>'New','created_by'=>$admin->id,'data'=>[]]);
        $viewer=DB::table('web_case_viewers')->value('id'); $token=PublicIntake::token($viewer);
        $this->post('/logout');
        $this->get('/view-your-case/activate/'.$token)->assertOk();
        $this->post('/view-your-case/activate/'.$token)->assertRedirect('/view-your-case/cases');
        $this->post('/view-your-case/activate/'.$token)->assertStatus(410);
        $this->get('/view-your-case/cases/'.$case->id)->assertOk()->assertSee('Instruction reviewed and processed')->assertDontSee('Sample Claimant');
        $this->get('/view-your-case/cases/'.$other->id)->assertNotFound();
        $this->get('/unallocated-cases')->assertRedirect('/login');
    }

    public function test_scanner_unavailable_rejects_upload(): void
    {
        config(['online_intake.scanner'=>'/nonexistent/clam']);
        $data=$this->sample()+['documents'=>[UploadedFile::fake()->create('sample.pdf',2,'application/pdf')],'categories'=>['Other']];
        $this->post('/instruct-online',$data,['Accept'=>'application/json'])->assertStatus(503);
        $this->assertDatabaseCount('web_instructions',0);
    }
}
