@extends('website-public-layout')
@section('title','View your case')
@section('content')
<h1>VIEW YOUR CASE</h1><p>Enter the email address authorised by ML Doctors and your MLD reference to request a secure sign-in link. No staff CRM login is required.</p>
@if(isset($message))<p class="notice" role="status">{{ $message }}</p>@endif
@if($errors->any())<p class="notice error" role="alert">Please check your details.</p>@endif
<form method="post" action="/view-your-case/link">@csrf
<div class="form-grid"><label>Email address<input name="email" type="email" required autocomplete="email"></label><label>MLD reference<input name="reference" required maxlength="50" autocomplete="off"></label></div><div class="actions"><button>EMAIL SECURE LINK</button></div></form>
@endsection
