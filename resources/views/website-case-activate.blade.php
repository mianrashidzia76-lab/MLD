@extends('website-public-layout')
@section('title','Secure case access')
@section('content')
<h1>SECURE CASE ACCESS</h1><p>Continue to activate or sign in to your website-only case tracking account.</p><form method="post" action="/view-your-case/activate/{{ $token }}">@csrf<button>CONTINUE SECURELY</button></form>
@endsection
