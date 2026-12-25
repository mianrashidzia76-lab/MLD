<?php

namespace App\Providers;

use App\Models\CrmRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        URL::forceScheme('https');

        if (config('public_intake.enabled')) {
            CrmRecord::saved(function (CrmRecord $case) {
                if ($case->wasChanged(['data','status']) || $case->wasRecentlyCreated) {
                    \App\Services\PublicIntake::recordStage($case);
                }
            });
        }

        View::composer('layout', function ($view) {
            $company = DB::table('company_settings')->first();
            $user = Auth::user();
            $headerTasks = [];
            $latestCaseId = null;
            $unallocatedCount = 0;

            if ($user && $user->active) {
                $today = now()->toDateString();

                if ($user->role !== 'client') {
                    if ($user->canAccess('cases')) {
                        if (config('public_intake.enabled')) {
                            $pending = DB::table('web_instructions')->whereIn('status',['Unallocated','Allocated','Awaiting information']);
                            $unallocatedCount = (clone $pending)->count();
                            foreach ((clone $pending)->latest('created_at')->limit(10)->get(['id','status']) as $instruction) {
                                $headerTasks[] = ['kind'=>'intake','title'=>'Online instruction — '.$instruction->status,'detail'=>'Review and process website instruction','url'=>'/unallocated-cases/'.$instruction->id];
                            }
                            if ($unallocatedCount > 10) $headerTasks[] = ['kind'=>'intake','title'=>'View all unallocated cases','detail'=>$unallocatedCount.' instructions awaiting processing','url'=>'/unallocated-cases'];
                        }
                        $latestCaseId = CrmRecord::where('module', 'cases')
                            ->latest('updated_at')
                            ->value('id');
                        $awaitingAppt = CrmRecord::where('module', 'cases')
                            ->whereIn('status', ['New', 'Active'])
                            ->tap(\App\Support\CaseStage::withoutAppointment(...))
                            ->count();
                        if ($awaitingAppt > 0) {
                            $headerTasks[] = [
                                'kind' => 'appt',
                                'title' => 'Cases waiting for appointment',
                                'detail' => $awaitingAppt.' case'.($awaitingAppt === 1 ? '' : 's').' active or new',
                                'url' => '/mi-reports?tab=appointment',
                            ];
                        }
                    }

                    if ($user->canAccess('reports')) {
                        $dueReports = CrmRecord::where('module', 'reports')
                            ->whereNotIn('status', ['Approved', 'Sent'])
                            ->where(function ($q) use ($today) {
                                $q->whereNull('due_date')->orWhere('due_date', '<=', $today);
                            })
                            ->count();
                        if ($dueReports > 0) {
                            $headerTasks[] = [
                                'kind' => 'report',
                                'title' => 'Reports due or awaited',
                                'detail' => $dueReports.' expert report'.($dueReports === 1 ? '' : 's').' outstanding',
                                'url' => '/mi-reports?tab=report',
                            ];
                        }
                    }

                    if ($user->canAccess('invoices')) {
                        $dueInvoices = CrmRecord::where('module', 'invoices')
                            ->whereNotIn('status', ['Paid', 'Void'])
                            ->whereNotNull('due_date')
                            ->where('due_date', '<=', $today)
                            ->count();
                        if ($dueInvoices > 0) {
                            $headerTasks[] = [
                                'kind' => 'payment',
                                'title' => 'Payments due',
                                'detail' => $dueInvoices.' invoice'.($dueInvoices === 1 ? '' : 's').' reached due date',
                                'url' => '/mi-reports?tab=payment',
                            ];
                        }
                    }
                }
            }

            // Portal logins (clients and IP partners) waiting for a Super Admin to approve them.
            // IP file handlers are approved by their firm's partner, so they aren't counted.
            $portalApprovalCount = $user && $user->active && $user->role === 'admin'
                ? \App\Models\User::where('role', 'client')->where('active', false)->whereNull('portal_refused_at')
                    ->where(fn ($q) => $q->whereIn('portal_type', ['client', 'ip_partner'])->orWhereNull('portal_type'))->count()
                : 0;

            $view->with([
                'portalApprovalCount' => $portalApprovalCount,
                'company' => $company,
                'headerTasks' => $headerTasks,
                'headerTaskCount' => count(array_filter($headerTasks, fn($t)=>$t['kind']!=='intake')) + $unallocatedCount,
                'unallocatedCount' => $unallocatedCount,
                'latestCaseId' => $latestCaseId,
            ]);
        });
    }
}
