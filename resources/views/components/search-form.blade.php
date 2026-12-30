@props(['categories', 'postcode' => '', 'selected' => null])

<form method="GET" action="{{ route('search') }}" class="flex flex-col gap-3 sm:flex-row">
    <label class="sr-only" for="postcode">Postcode</label>
    <input id="postcode" name="postcode" value="{{ $postcode }}" placeholder="Your postcode" required autocomplete="postal-code" class="input sm:w-48">
    <label class="sr-only" for="service">Service</label>
    <select id="service" name="service" class="input sm:w-64">
        <option value="">Any service</option>
        @foreach ($categories as $category)
            <option value="{{ $category->slug }}" @selected($selected === $category->slug)>{{ $category->name }}</option>
        @endforeach
    </select>
    <button class="btn btn-primary sm:px-6">Search</button>
</form>
