@extends('website-public-layout')
@section('title','Your case history')
@section('content')
<h1>YOUR CASE HISTORY</h1><form method="post" action="/view-your-case/logout">@csrf<button class="secondary">SIGN OUT</button></form>
@if($selected)<h2>{{ $selected->reference }}</h2><ol class="timeline">@forelse($events as $event)<li><strong>{{ $event->stage }}</strong><small>{{ \Illuminate\Support\Carbon::parse($event->occurred_at)->timezone('Europe/London')->format('d M Y, H:i') }}</small></li>@empty<li>No published case events yet.</li>@endforelse</ol><a class="button" href="/view-your-case/cases">ALL MY CASES</a>
@else<p>Select an authorised case to see its timeline.</p>@forelse($cases as $case)<p><a class="button" href="/view-your-case/cases/{{ $case->id }}">{{ $case->reference }}</a></p>@empty<p>No cases are available.</p>@endforelse @endif
@endsection
