<x-layouts::app>
    <section class="border-b border-zinc-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
            <h1 class="max-w-2xl text-4xl font-semibold tracking-tight sm:text-5xl">Book a car detailer near you</h1>
            <p class="mt-4 max-w-xl text-lg text-zinc-600">Vetted, insured detailers who come to your door or work from their own unit. Real prices for your car and real free times.</p>
            <div class="mt-8 max-w-3xl">
                <x-search-form :categories="$categories" :postcode="session('search.postcode', '')" />
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
        <h2 class="text-lg font-semibold">Popular services</h2>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($categories as $category)
                <a href="{{ route('search', ['service' => $category->slug, 'postcode' => session('search.postcode')]) }}" class="rounded-full border border-zinc-300 bg-white px-4 py-2 text-sm font-medium hover:border-zinc-900">{{ $category->name }}</a>
            @endforeach
        </div>

        <div class="mt-14 grid gap-8 sm:grid-cols-3">
            <div>
                <p class="text-sm font-semibold text-zinc-500">1</p>
                <h3 class="mt-1 font-semibold">Tell us your car</h3>
                <p class="mt-1 text-sm text-zinc-600">Prices depend on its size, so you see what you'll actually pay.</p>
            </div>
            <div>
                <p class="text-sm font-semibold text-zinc-500">2</p>
                <h3 class="mt-1 font-semibold">Pick a detailer and a time</h3>
                <p class="mt-1 text-sm text-zinc-600">Only times they can really do, at your address or their unit.</p>
            </div>
            <div>
                <p class="text-sm font-semibold text-zinc-500">3</p>
                <h3 class="mt-1 font-semibold">Pay securely</h3>
                <p class="mt-1 text-sm text-zinc-600">The detailer is paid after the job is done.</p>
            </div>
        </div>
    </section>
</x-layouts::app>
