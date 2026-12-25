@extends('layout')
@section('title','Review instruction')
@section('content')
<div class="crumb">Case Management / Unallocated Cases / Review</div><div class="titlebar"><h1 class="title">REVIEW ONLINE INSTRUCTION</h1><a href="/unallocated-cases" class="btn">BACK</a></div>
<p>Submission receipt: {{ $item->receipt }} · {{ $item->status }}</p>
@if($item->case_id)<p><a href="/records/cases/{{ $item->case_id }}">Open processed case</a></p>@endif
@if($errors->any())<div role="alert">{{ $errors->first() }}</div>@endif
<h2>SUPPORTING DOCUMENTS</h2><ul>@forelse($documents as $doc)<li><a href="/unallocated-cases/{{ $item->id }}/documents/{{ $doc->id }}">{{ $doc->category }} — {{ $doc->name }}</a></li>@empty<li>No documents supplied.</li>@endforelse</ul>
@if(auth()->user()->canEdit('cases') && in_array($item->status,['Unallocated','Allocated','Awaiting information']))
<form method="post" action="/unallocated-cases/{{ $item->id }}">@csrf
<fieldset><legend>Review and verify submitted information</legend>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
@foreach(['sender_type'=>'Sender type','sender_name'=>'Sender name','sender_email'=>'Sender email (verified during review)','sender_phone'=>'Sender phone','firm'=>'Organisation','ip_reference'=>'IP reference','client_name'=>'Client name','client_dob'=>'Date of birth','client_postcode'=>'Postcode','client_phone'=>'Client telephone','claim_type'=>'Claim type','report_type'=>'Report required','interpreter'=>'Interpreter','access_needs'=>'Access needs','further_information'=>'Further information'] as $key=>$label)
<label style="display:grid;gap:4px">{{ $label }} @if($key==='further_information')<textarea name="{{ $key }}" rows="4">{{ old($key,$payload[$key]??'') }}</textarea>@else<input type="{{ $key==='client_dob'?'date':($key==='sender_email'?'email':'text') }}" name="{{ $key }}" value="{{ old($key,$payload[$key]??'') }}" @readonly($key==='sender_email')>@endif</label>
@endforeach</div></fieldset>
<p><label><input type="checkbox" name="reviewed" value="1"> All required information and supporting documents have been reviewed and are sufficient.</label></p>
<p><label><input type="checkbox" name="authorized" value="1"> I have independently verified the sender's identity, authority and email address for case access.</label></p>
<button class="btn" name="action" value="process">CREATE NEW CASE</button>
</form><hr><form method="post" action="/unallocated-cases/{{ $item->id }}">@csrf
<label>Allocate to team member<select name="assigned_to"><option value="">Choose staff member</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select></label>
<button class="btn" name="action" value="allocate">ALLOCATE</button><button class="btn" name="action" value="request_info">REQUEST FURTHER INFORMATION</button><button class="btn" name="action" value="reject">REJECT</button><button class="btn" name="action" value="archive">ARCHIVE</button></form>
@else
<dl>@foreach($payload as $key=>$value) @if(is_scalar($value))<dt>{{ str_replace('_',' ',ucfirst($key)) }}</dt><dd>{{ $value }}</dd>@endif @endforeach</dl>
@endif
@endsection
