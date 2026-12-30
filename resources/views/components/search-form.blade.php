@props(['categories', 'postcode' => '', 'selected' => null, 'size' => 'lg'])
<form method="GET" action="{{ route('search') }}" role="search"
      class="{{ $size === 'lg' ? 'rounded-2xl p-2 shadow-[0_6px_24px_rgba(0,0,0,0.08)] sm:rounded-full' : 'rounded-2xl p-2 sm:rounded-full sm:p-1' }} flex w-full flex-col gap-2 border border-zinc-200 bg-white text-ink sm:flex-row sm:items-center sm:gap-0">
    <label class="flex flex-1 flex-col px-4 {{ $size === 'lg' ? 'py-2' : 'py-1' }} sm:border-r sm:border-zinc-200">
        <span class="text-xs font-semibold">Where</span>
        <input name="postcode" value="{{ $postcode }}" placeholder="Your postcode" required autocomplete="postal-code"
               class="w-full bg-transparent text-[15px] uppercase placeholder:normal-case placeholder:text-zinc-400 focus:outline-none">
    </label>
    <label class="flex flex-1 flex-col px-4 {{ $size === 'lg' ? 'py-2' : 'py-1' }}">
        <span class="text-xs font-semibold">What</span>
        <select name="service" class="w-full appearance-none bg-transparent text-[15px] focus:outline-none">
            <option value="">Any service</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected($selected === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <button class="btn btn-primary {{ $size === 'lg' ? 'h-12 sm:rounded-full sm:px-6' : 'btn-sm rounded-full' }}">
        <x-heroicon-m-magnifying-glass class="size-5" aria-hidden="true" />
        <span>Search</span>
    </button>
</form>
