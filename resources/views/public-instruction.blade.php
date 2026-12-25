@extends('website-public-layout')
@section('title','Instruct online')
@section('content')
<h1>ONLINE INSTRUCTIONS PORTAL</h1><p>Submit your instruction in five steps. No CRM account is required.</p>
<p class="notice">Once our team has reviewed and processed your instruction, you will receive a formal MLD reference and secure website case-tracking access.</p>
<ol class="steps" aria-label="Instruction steps"><li aria-current="step"><b>1</b>YOUR DETAILS</li><li><b>2</b>CLIENT &amp; CASE</li><li><b>3</b>REPORT REQUIRED</li><li><b>4</b>DOCUMENTS</li><li><b>5</b>DECLARATIONS</li></ol>
<form id="intake" method="post" action="/instruct-online" enctype="multipart/form-data">@csrf
<input type="hidden" name="receipt" value="{{ $receipt }}"><div hidden><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<section data-step><h2>YOUR DETAILS</h2><div class="form-grid">
<label>Instructing as<select name="sender_type" required id="sender-type"><option value="ip">Instructing Party</option><option value="client">Direct client</option></select></label>
<label id="firm-field">Organisation<input name="firm" required maxlength="255" autocomplete="organization"></label>
<label>Full name<input name="sender_name" required maxlength="255" autocomplete="name"></label><label>Email address<input name="sender_email" required type="email" autocomplete="email" maxlength="254"></label>
<label>Telephone<input name="sender_phone" type="tel" autocomplete="tel" maxlength="40"></label><label>Your reference (if applicable)<input name="ip_reference" maxlength="255"></label></div></section>
<section data-step hidden><h2>CLIENT &amp; CASE</h2><div class="form-grid">
<label>Client full name<input name="client_name" required maxlength="255"></label><label>Date of birth<input name="client_dob" required type="date" max="{{ now()->toDateString() }}"></label>
<label>Postcode<input name="client_postcode" required maxlength="16"></label><label>Contact number<input name="client_phone" type="tel" maxlength="40"></label>
<label>Claim type<select required name="claim_type"><option value="">Please select</option>@foreach(['Road Traffic Accident (RTA)','Accident at work','Public liability','Clinical negligence','Other'] as $v)<option>{{ $v }}</option>@endforeach</select></label>
<label>Interpreter required<input name="interpreter" maxlength="100"></label><label class="full">Accessibility requirements<input name="access_needs" maxlength="255"></label></div></section>
<section data-step hidden><h2>REPORT REQUIRED</h2><div class="form-grid">
<label class="full">Report or service required<select name="report_type" required><option value="">Please select</option>@foreach(['General Practitioner','Orthopaedic','Neurological','Psychiatric','Psychological','ENT','Clinical negligence','Diagnostic imaging','Rehabilitation','Other'] as $v)<option>{{ $v }}</option>@endforeach</select></label>
<label class="full">Further information and instructions<textarea name="further_information" rows="5" maxlength="10000"></textarea></label></div></section>
<section data-step hidden><h2>DOCUMENTS</h2><p>Attach up to five PDFs, 10 MB each and 20 MB combined. All files must pass the safety check before they are accepted.</p><div id="document-list"></div><button type="button" class="secondary" id="add-doc">ADD DOCUMENT</button></section>
<section data-step hidden><h2>DECLARATIONS</h2><p>Please check your instruction before sending it.</p><div class="form-grid">
<label class="check full"><input type="checkbox" name="agree_terms" value="1" required>I confirm that I am authorised to instruct ML Doctors and provide the information and documents submitted.</label>
<label class="check full"><input type="checkbox" name="agree_privacy" value="1" required>I have read the privacy notice and understand how my information will be processed.</label>
<label class="full">Electronic signature<input name="signature" required maxlength="255"></label></div>
<p>Review the <a href="https://ml-doctors-website-replica.mldoctors-9418.chatgpt.site/about.html#terms" target="_blank" rel="noopener noreferrer">terms of instruction</a> and <a href="https://ml-doctors-website-replica.mldoctors-9418.chatgpt.site/about.html#privacy" target="_blank" rel="noopener noreferrer">privacy notice</a>.</p></section>
<div class="actions"><button type="button" class="secondary" id="back" hidden>BACK</button><button type="button" id="next">CONTINUE</button><button type="submit" id="send" hidden>SUBMIT INSTRUCTION</button></div>
</form><div id="status" class="notice" role="status" tabindex="-1" hidden></div>
@endsection
@section('scripts')
<script>
(()=>{
const form=document.querySelector('#intake'),steps=[...form.querySelectorAll('[data-step]')],marks=[...document.querySelectorAll('.steps li')],back=document.querySelector('#back'),next=document.querySelector('#next'),send=document.querySelector('#send'),status=document.querySelector('#status'),rows=document.querySelector('#document-list'),add=document.querySelector('#add-doc');
let current=0,sending=false,completed=false;
function show(i){current=i;steps.forEach((s,n)=>s.hidden=n!==i);marks.forEach((m,n)=>{if(n===i)m.setAttribute('aria-current','step');else m.removeAttribute('aria-current')});back.hidden=i===0;next.hidden=i===4;send.hidden=i!==4;}
function message(v,error=false){status.hidden=false;status.textContent=v;status.classList.toggle('error',error);status.focus();}
function valid(i){return [...steps[i].querySelectorAll('input,select,textarea')].every(e=>{if(!e.checkValidity()){e.reportValidity();return false}return true})}
function firm(){const ip=form.sender_type.value==='ip';document.querySelector('#firm-field').hidden=!ip;form.firm.required=ip;if(!ip)form.firm.value=''}
form.sender_type.addEventListener('change',firm);firm();
add.addEventListener('click',()=>{if(rows.children.length>=5)return;const row=document.createElement('div');row.className='document';row.innerHTML='<label>Category<select name="categories[]" required><option value="">Select</option><option>Letter of Instruction</option><option>Medical Records</option><option>Other</option></select></label><label>PDF file<input type="file" name="documents[]" accept=".pdf,application/pdf" required></label><button type="button" class="secondary">REMOVE</button>';row.querySelector('button').addEventListener('click',()=>row.remove());rows.append(row)});
function filesValid(){let total=0;for(const f of rows.querySelectorAll('input[type=file]')){const file=f.files[0];if(!file||!file.name.toLowerCase().endsWith('.pdf')||file.size<1024||file.size>10485760)return false;total+=file.size}return total<=20971520}
back.addEventListener('click',()=>show(current-1));next.addEventListener('click',()=>{if(!valid(current))return;if(current===3&&!filesValid()){message('Check PDF type and size limits.',true);return}status.hidden=true;show(current+1)});
form.noValidate=true;form.addEventListener('submit',async e=>{e.preventDefault();if(sending||completed)return;if(current!==4){next.click();return}for(let i=0;i<5;i++){show(i);if(!valid(i))return}show(4);if(!filesValid()){show(3);message('Check PDF type and size limits.',true);return}
sending=true;send.disabled=true;back.disabled=true;message('Submitting your instruction securely…');try{const res=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'},credentials:'same-origin',redirect:'error'});const result=await res.json();if(res.ok&&result.receipt){completed=true;form.reset();form.hidden=true;message(result.message+' Submission receipt: '+result.receipt)}else{const fields=result.errors?Object.values(result.errors).flat().join(' '):'';message(fields||'Submission was not confirmed. Please check and try again.',true)}}catch{message('Submission was not confirmed. Please try again.',true)}finally{sending=false;send.disabled=false;back.disabled=false}});
show(0);
})();
</script>
@endsection
