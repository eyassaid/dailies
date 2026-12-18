<x-mail::message>
{{ $intro }}

<x-mail::panel>
<div style="font-size: 28px; font-weight: bold; letter-spacing: 8px; text-align: center;">{{ $code }}</div>
</x-mail::panel>

{{ __('The code expires in :minutes minutes and can be used once.', ['minutes' => $minutes]) }}

{{ __('Requested at :time', ['time' => $requestedAt]) }}@if ($ip) · {{ __('from IP :ip', ['ip' => $ip]) }}@endif


{{ __("If this wasn't you, someone knows your password: change it now.") }}

{{ config('app.name') }}
</x-mail::message>
