<?php

namespace App\Services;

use App\Models\CrmRecord;
use App\Support\CaseStage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class PublicIntake
{
    public const STAGES = [
        'New' => 'Case opened', 'Instructions' => 'Instructions processed',
        'Appointment scheduled' => 'Appointment arranged', 'Appointment completed' => 'Appointment attended',
        'Report received' => 'Report received', 'Report sent' => 'Report released', 'Completed' => 'Case completed',
        'Cancelled' => 'Case cancelled',
    ];
    public static function enabled(): void { abort_unless(config('public_intake.enabled'), 404); }
    public static function origin(): string
    {
        $origin = rtrim((string) config('public_intake.origin'), '/');
        abort_unless(preg_match('~^https://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D', $origin), 503, 'Public website origin is not configured.');
        return $origin;
    }
    public static function deliveryReady(): void
    {
        abort_unless(config('public_intake.sample_only') || config('public_intake.send_mail'), 503, 'Email delivery is not configured.');
    }
    public static function sampleGuard(string $email): void
    {
        abort_if(config('public_intake.sample_only') && ! str_ends_with(strtolower($email), '@example.invalid'), 403);
    }
    public function scan(array $paths): void
    {
        if (!$paths) return;
        $scanner = config('online_intake.scanner');
        $db = config('online_intake.signatures');
        abort_unless(is_string($scanner) && is_executable($scanner), 503, 'Document scanning temporarily unavailable.');
        $daily = array_filter([is_file($db.'/daily.cvd') ? filemtime($db.'/daily.cvd') : false, is_file($db.'/daily.cld') ? filemtime($db.'/daily.cld') : false]);
        abort_unless($daily && max($daily) > now()->subDays(7)->timestamp, 503, 'Document scanning temporarily unavailable.');
        try {
            $p = new Process([$scanner, '--database='.$db, '--no-summary', '--', ...$paths], timeout: 60);
            $p->run();
        } catch (\Throwable $e) { abort(503, 'Document scanning temporarily unavailable.'); }
        if ($p->getExitCode() === 1) throw ValidationException::withMessages(['documents'=>'A document did not pass the safety check.']);
        abort_unless($p->isSuccessful(), 503, 'Document scanning temporarily unavailable.');
    }
    public static function mail(string $email,string $subject,string $body): void
    {
        self::sampleGuard($email);
        DB::table('web_mail_outbox')->insert(['recipient'=>$email,'subject'=>$subject,'encrypted_body'=>Crypt::encryptString($body),
            'available_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
    }
    public static function token(int $viewer, int $minutes = 30): string
    {
        $token = Str::random(64);
        DB::table('web_viewer_tokens')->insert(['viewer_id'=>$viewer,'digest'=>hash('sha256',$token),'expires_at'=>now()->addMinutes($minutes),'created_at'=>now(),'updated_at'=>now()]);
        return $token;
    }
    public static function recordStage(CrmRecord $case): void
    {
        if ($case->module !== 'cases' || !DB::table('web_case_grants')->where('case_id',$case->id)->exists()) return;
        $stage = CaseStage::of($case);
        if (!isset(self::STAGES[$stage])) return;
        $last = DB::table('web_public_events')->where('case_id',$case->id)->latest('id')->value('stage');
        if ($last !== self::STAGES[$stage]) self::event($case->id,self::STAGES[$stage]);
    }
    public static function event(int $case,string $label, $at = null): void
    {
        DB::table('web_public_events')->insert(['case_id'=>$case,'stage'=>$label,'occurred_at'=>$at ?? now(),'created_at'=>now(),'updated_at'=>now()]);
    }
}
