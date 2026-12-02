@php($locale = app()->getLocale())
@if($embedded ?? false)<h2>{{ $form->titles[$locale] ?? $form->titles['ar'] }}</h2>@else<h1>{{ $form->titles[$locale] ?? $form->titles['ar'] }}</h1>@endif
@if($preview)<p>{{ __('forms.preview') }}</p>@endif
@if($form->kind==='support')<p>{{ __('forms.support_copy') }}</p>@endif
@if($form->kind==='placement')<p>{{ __('forms.placement_hint') }}</p>@endif
@if(session('form_received'))<p role="status">{{ __('forms.received') }}</p>@endif
@if($errors->any())<div class="error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
</div>@endif
<form method="post" action="{{ $formAction ?? ('/forms/'.$form->slug) }}" enctype="multipart/form-data" id="public-form">
@csrf<input type="hidden" name="revision" value="{{ $form->revision }}">
<div class="trap" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
@foreach($form->fields as $f)
@php($key=$f['key'])
<fieldset data-condition='@json($f["condition"] ?? null)' data-key="{{ $key }}">
<legend>{{ $f['labels'][$locale] ?? $f['labels']['ar'] }} @if($f['required']??false)*@endif
</legend>
@if(!empty($f['help'][$locale]))<small id="help-{{ $key }}">{{ $f['help'][$locale] }}</small>@endif
@if(in_array($f['type'],['checkbox','consent']))
<label><input type="checkbox" name="answers[{{ $key }}]" value="1" @checked(old('answers.'.$key)) aria-describedby="help-{{ $key }}">{{ $f['labels'][$locale] ?? $f['labels']['ar'] }}</label>
@elseif($f['type']==='radio')
@foreach($f['options'] as $o)<label><input type="radio" name="answers[{{ $key }}]" value="{{ $o['value'] }}" @checked(old('answers.'.$key)===$o['value'])>{{ $o['labels'][$locale] ?? $o['labels']['ar'] }}</label>@endforeach
@elseif($f['type']==='select')
<select name="answers[{{ $key }}]" aria-label="{{ $f['labels'][$locale] ?? $f['labels']['ar'] }}"><option value="">—</option>@foreach($f['options'] as $o)<option value="{{ $o['value'] }}" @selected(old('answers.'.$key)===$o['value'])>{{ $o['labels'][$locale] ?? $o['labels']['ar'] }}</option>@endforeach
</select>
@elseif($f['type']==='long_text')
<textarea name="answers[{{ $key }}]" rows="4" maxlength="5000" aria-label="{{ $f['labels'][$locale] ?? $f['labels']['ar'] }}">{{ is_scalar(old('answers.'.$key)) ? old('answers.'.$key) : '' }}</textarea>
@else
<input name="answers[{{ $key }}]" type="{{ ['phone'=>'tel','file'=>'file','number'=>'number','date'=>'date','email'=>'email'][$f['type']] ?? 'text' }}" @if($f['type']!=='file') value="{{ is_scalar(old('answers.'.$key)) ? old('answers.'.$key) : '' }}" @else accept=".pdf,.png,.jpg,.jpeg" @endif aria-label="{{ $f['labels'][$locale] ?? $f['labels']['ar'] }}">
@endif
@error('answers.'.$key)<p class="error" role="alert">{{ $message }}</p>@enderror
</fieldset>
@endforeach
<button type="submit" @disabled($preview)>{{ __('forms.submit') }}</button>
</form>

@push('scripts')
<script src="/form-fields.js" defer></script>
@endpush
