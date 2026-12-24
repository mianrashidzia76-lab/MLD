@extends('layout')

@section('content')
<div class="crumb">Case Management / User Guide</div>
<div class="section-kicker">HELP &amp; SUPPORT</div>
<div class="titlebar user-guide-titlebar">
    <div>
        <h1 class="title">MLD CMS USER GUIDE</h1>
        <div class="subtitle">Understand the workspace, find the right menu and follow the main case workflows.</div>
    </div>
</div>

<main class="user-guide-page">
    <section class="guide-hero">
        <div class="guide-hero-copy">
            <span class="guide-hero-pill">MLD CMS USER GUIDE</span>
            <p>Choose a menu item to see what it does, what you can do there and how to open it.</p>
        </div>
        <div class="guide-brand-mark" aria-hidden="true"><span>ML</span></div>
    </section>

    <section class="guide-explore" aria-labelledby="guideExploreTitle">
        <h2 id="guideExploreTitle">EXPLORE THE WORKSPACE</h2>
        <p class="guide-section-intro">Your menu is based on your account and permissions. Select a card to open that area.</p>
        @php($guideCards = [
            ['title' => 'Dashboard', 'description' => 'See case activity, outstanding work and shortcuts.', 'href' => '/', 'permission' => null, 'icon' => '▦', 'tone' => 'green'],
            ['title' => 'Case overview', 'description' => 'Open a case workspace and review its timeline.', 'href' => '/records/cases', 'permission' => 'cases', 'icon' => '◎', 'tone' => 'blue'],
            ['title' => 'New instructions', 'description' => 'Enter a referral manually or upload one for AI extraction.', 'href' => '/records/cases/create', 'permission' => 'cases', 'icon' => '＋', 'tone' => 'green'],
            ['title' => 'Medical cases', 'description' => 'Search the register, check status and update case records.', 'href' => '/records/cases', 'permission' => 'cases', 'icon' => '▤', 'tone' => 'blue'],
            ['title' => 'Appointments', 'description' => 'Review scheduled examinations and linked case activity.', 'href' => '/records/appointments', 'permission' => 'appointments', 'icon' => '▦', 'tone' => 'green'],
            ['title' => 'Reports', 'description' => 'Review report records and outstanding expert actions.', 'href' => '/records/reports', 'permission' => 'reports', 'icon' => '▧', 'tone' => 'coral'],
            ['title' => 'Financials', 'description' => 'Follow invoice and payment status for permitted records.', 'href' => '/financials', 'permission' => 'invoices', 'icon' => '£', 'tone' => 'green'],
            ['title' => 'Master directories', 'description' => 'Maintain expert, instructing party and service provider records.', 'href' => '/records/contacts', 'permission' => 'contacts', 'icon' => '▣', 'tone' => 'blue'],
            ['title' => 'Medical experts', 'description' => 'Find expert profiles, specialisms and contact details.', 'href' => '/records/contacts?type=Expert', 'permission' => 'expert', 'icon' => '✚', 'tone' => 'green'],
            ['title' => 'Clients &amp; IPs', 'description' => 'Open instructing party and client directory records.', 'href' => '/records/contacts?type=Solicitor', 'permission' => 'solicitor', 'icon' => '♙', 'tone' => 'coral'],
            ['title' => 'Diagnostics', 'description' => 'Manage diagnostic services and related case records.', 'href' => '/records/diagnostics', 'permission' => 'diagnostics', 'icon' => '⌕', 'tone' => 'blue'],
            ['title' => 'Rehabilitation', 'description' => 'Review rehabilitation providers and case services.', 'href' => '/records/rehab', 'permission' => 'rehab', 'icon' => '♡', 'tone' => 'coral'],
            ['title' => 'MI reports', 'description' => 'Review management information by date, stage and party.', 'href' => '/mi-reports', 'permission' => 'mi_reports', 'icon' => '▥', 'tone' => 'green'],
            ['title' => 'Calendar', 'description' => 'See appointments and scheduled case work by date.', 'href' => '/calendar', 'permission' => 'calendar', 'icon' => '▦', 'tone' => 'blue'],
            ['title' => 'System settings', 'description' => 'Manage company details and CRM configuration.', 'href' => '/settings', 'permission' => 'admin', 'icon' => '⚙', 'tone' => 'green'],
            ['title' => 'Access &amp; users', 'description' => 'Create, approve and manage team logins and permissions.', 'href' => '/settings/access', 'permission' => 'admin', 'icon' => '♙', 'tone' => 'coral'],
        ])
        <div class="guide-explore-grid">
            @foreach($guideCards as $card)
                @php($showGuideCard = match($card['permission']) {
                    null => true,
                    'admin' => auth()->user()->role === 'admin',
                    'expert' => auth()->user()->canContact('Expert'),
                    'solicitor' => auth()->user()->canContact('Solicitor'),
                    default => auth()->user()->canAccess($card['permission']),
                })
                @if($showGuideCard)
                    <a class="guide-explore-card" href="{{ $card['href'] }}">
                        <span class="guide-card-icon tone-{{ $card['tone'] }}" aria-hidden="true">{{ $card['icon'] }}</span>
                        <span class="guide-card-copy"><strong>{{ $card['title'] }}</strong><span>{{ $card['description'] }}</span></span>
                        <span class="guide-card-arrow" aria-hidden="true">↗</span>
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    <section class="guide-workflows" aria-labelledby="guideWorkflowTitle">
        <h2 id="guideWorkflowTitle">COMMON WORKFLOWS</h2>
        <div class="guide-workflow-grid">
            <article class="guide-workflow-card">
                <span class="guide-workflow-number">01</span>
                <div><h3>Receive an instruction</h3><p>Open New Instructions, upload or enter the referral, verify extracted details, assign the IP and expert, then create the case.</p></div>
            </article>
            <article class="guide-workflow-card">
                <span class="guide-workflow-number">02</span>
                <div><h3>Keep a case up to date</h3><p>Open Medical Cases, select a case, then use its tabs to update details, timeline, documents, appointments and notes.</p></div>
            </article>
            <article class="guide-workflow-card">
                <span class="guide-workflow-number">03</span>
                <div><h3>Add a missing directory record</h3><p>Use ADD IP or ADD ME from instruction entry, or open Master Directories to add the record there.</p></div>
            </article>
            <article class="guide-workflow-card">
                <span class="guide-workflow-number">04</span>
                <div><h3>Manage team access</h3><p>Super Admins create and approve logins in Access &amp; Users, and assign each Standard User the menu areas and actions they need.</p></div>
            </article>
        </div>
    </section>

    <aside class="guide-help-note"><span aria-hidden="true">i</span><p><strong>Need help?</strong> If a menu item is missing, ask a Super Admin to review your permissions. For a case issue, include the case reference and the action you were completing.</p></aside>
</main>
@endsection
