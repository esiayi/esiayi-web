{{-- Something the owners or their solicitor still have to confirm. Highlighted while the legal pages are drafts. --}}
@if (config('legal.draft'))<mark class="rounded-sm bg-amber-100 text-amber-900 ring-2 ring-amber-100" title="To confirm before launch">{{ $slot }}</mark>@else{{ $slot }}@endif
