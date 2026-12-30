@props(['key'])
@php $value = config("legal.{$key}"); @endphp
@if (str_starts_with((string) $value, '['))<x-tbc>{{ $value }}</x-tbc>@else{{ $value }}@endif
