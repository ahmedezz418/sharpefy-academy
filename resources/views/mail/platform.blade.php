<!doctype html><html lang="{{ $record->locale }}" dir="{{ $record->locale === 'ar' ? 'rtl' : 'ltr' }}"><body><h1>{{ __('communication.'.$record->event, [], $record->locale) }}</h1><p>{{ __('communication.account_message', [], $record->locale) }}</p>
@if($record->event==='session_reminder')<p>{{ __('communication.session_reminder_hint', [], $record->locale) }}</p>@endif
<a href="{{ url($record->url) }}">{{ __('communication.open', [], $record->locale) }}</a></body></html>
