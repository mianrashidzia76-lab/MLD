@extends('layout')
@section('title','Unallocated cases')
@section('content')
<div class="crumb">Case Management / Unallocated Cases</div><div class="titlebar"><h1 class="title">UNALLOCATED CASES</h1></div>
<p>Website instructions awaiting review and conversion into formal medical cases.</p>
<div style="overflow:auto"><table><thead><tr><th>RECEIVED</th><th>SENDER TYPE</th><th>INSTRUCTING PARTY</th><th>CLIENT</th><th>IP REFERENCE</th><th>REPORT REQUIRED</th><th>DOCUMENTS</th><th>STATUS</th><th>ASSIGNED TO</th><th>ACTION</th></tr></thead><tbody>
@forelse($items as $item)
@php($p=json_decode($item->payload,true))
<tr><td>{{ \Illuminate\Support\Carbon::parse($item->created_at)->timezone('Europe/London')->format('d/m/Y H:i') }}</td><td>{{ $p['sender_type']==='ip'?'IP':'Direct client' }}</td><td>{{ $p['firm']??$p['sender_name'] }}</td><td>{{ $p['client_name'] }}</td><td>{{ $p['ip_reference']??'—' }}</td><td>{{ $p['report_type'] }}</td><td>{{ $item->document_count }}</td><td>{{ $item->status }}</td><td>{{ $item->assigned_name??'Unassigned' }}</td><td><a class="btn" href="/unallocated-cases/{{ $item->id }}">REVIEW INSTRUCTION</a></td></tr>
@empty<tr><td colspan="10">No instructions awaiting review.</td></tr>@endforelse
</tbody></table></div>{{ $items->links() }}
@endsection
