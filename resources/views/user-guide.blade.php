@extends('layout')

@section('content')
<div class="crumb">Case Management / User Guide</div>
<div class="section-kicker">HELP &amp; WORKFLOWS</div>
<div class="titlebar">
    <div>
        <h1 class="title">CRM USER GUIDE</h1>
        <div class="subtitle">A practical walkthrough for managing instructions, cases and day-to-day work in the ML Doctors CRM.</div>
    </div>
    <a class="btn" href="/">BACK TO DASHBOARD</a>
</div>

<main class="user-guide-page">
    <section class="user-guide-welcome">
        <div class="user-guide-book" aria-hidden="true">📘</div>
        <div>
            <span class="user-guide-eyebrow">START HERE</span>
            <h2>Find your way around the workspace</h2>
            <p>Your menus and actions depend on the access assigned to your account. Use the guide below to follow each workflow, then open the relevant CRM section using its shortcut.</p>
        </div>
    </section>

    <nav class="user-guide-index" aria-label="Guide contents">
        <a href="#getting-started">Getting started</a>
        <a href="#instructions">New instructions</a>
        <a href="#cases">Managing cases</a>
        <a href="#directories">Directories &amp; appointments</a>
        <a href="#reports">Reports &amp; finance</a>
        <a href="#access">Users &amp; permissions</a>
    </nav>

    <div class="user-guide-grid">
        <section class="user-guide-card" id="getting-started">
            <span class="guide-step">01</span><div><h2>Getting started</h2><p>Sign in with your approved work email and password. Check the role shown in the header before you begin. If you cannot sign in, ask a Super Admin to confirm that your account is active.</p>
            <ul><li><strong>Case View</strong> opens the client-facing view for a preview.</li><li>The calendar and notification controls are in the header.</li><li>Use the account menu to open your profile or sign out.</li></ul></div>
        </section>
        <section class="user-guide-card" id="instructions">
            <span class="guide-step">02</span><div><h2>Record a new instruction</h2><p>Open <strong>New Instructions</strong> to enter a referral manually or upload an instruction for AI-assisted extraction.</p>
            <ol><li>Upload or drop the instruction file into the intake area.</li><li>Check every extracted field against the source document and correct anything that is wrong.</li><li>Select the instructing party and medical expert. Use <strong>ADD IP</strong> or <strong>ADD ME</strong> if the directory entry is missing.</li><li>Complete the required case details and review the form.</li><li>Create the case only after the information is accurate.</li></ol>
            @if(auth()->user()->canAccess('cases'))<a class="guide-action" href="/records/cases/create">OPEN NEW INSTRUCTIONS <span aria-hidden="true">→</span></a>@endif</div>
        </section>
        <section class="user-guide-card" id="cases">
            <span class="guide-step">03</span><div><h2>Manage a case</h2><p>Open <strong>Medical Cases</strong> to search and filter the register. Select a case row or its view action to open the record; choose edit to update it.</p>
            <ul><li>Use the case timeline to check the current stage and key milestones.</li><li>Add dated notes to keep the case history clear.</li><li>Upload and review documents from the case record.</li><li>Use the case timer when you need to record work time.</li></ul>
            @if(auth()->user()->canAccess('cases'))<a class="guide-action" href="/records/cases">OPEN MEDICAL CASES <span aria-hidden="true">→</span></a>@endif</div>
        </section>
        <section class="user-guide-card" id="directories">
            <span class="guide-step">04</span><div><h2>Directories &amp; appointments</h2><p>Keep instructing parties and medical experts current in the directory. Add accurate contact and professional details, and check that each entry is active before assigning it to a case.</p>
            <p>Use the calendar to move between dates and review scheduled appointments, reports and other case events. Open an event to go to its linked record.</p>
            @if(auth()->user()->canAccess('calendar'))<a class="guide-action" href="/calendar">OPEN CALENDAR <span aria-hidden="true">→</span></a>@endif</div>
        </section>
        <section class="user-guide-card" id="reports">
            <span class="guide-step">05</span><div><h2>Reports &amp; finance</h2><p>Use MI Reports to review operational information and export permitted data. Financial records and company financials are available only to users whose role and permissions allow access.</p>
            <ul><li>Check case and report details before relying on a summary.</li><li>Review invoice status and payment information in the financial area.</li><li>Contact a Super Admin if a required menu is not available.</li></ul></div>
        </section>
        <section class="user-guide-card" id="access">
            <span class="guide-step">06</span><div><h2>Users &amp; permissions</h2><p>Only a Super Admin can create and approve team logins. Standard User access is assigned by section and action, and can be adjusted later from Access &amp; Users.</p>
            <ol><li>Open System Settings, then Access &amp; Users.</li><li>Enter the team member’s details and choose their login type.</li><li>For a Standard User, assign only the sections and actions they need.</li><li>Create the login for approval, review it, then approve it.</li></ol>
            @if(auth()->user()->role === 'admin')<a class="guide-action" href="/settings/access">OPEN ACCESS &amp; USERS <span aria-hidden="true">→</span></a>@endif</div>
        </section>
    </div>

    <aside class="user-guide-help"><span aria-hidden="true">✦</span><div><h2>Need help?</h2><p>If a menu or action is missing, ask your Super Admin to check your permissions. For an unexpected error, note the case reference and the step you were completing.</p></div></aside>
</main>
@endsection
