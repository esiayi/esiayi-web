@php $cap = config('legal.guarantee_cap'); $window = config('bookings.problem_window_hours'); @endphp
<x-legal-page title="The ESIAYI Guarantee" summary="If a job you booked and paid for on ESIAYI isn't done properly, we'll make it right."
    :sections="['covered' => 'What it covers', 'how' => 'How to use it', 'damage' => 'If your car is damaged', 'not' => 'What it doesn\'t cover']">

    <h2 id="covered">1. What it covers</h2>
    <p>Every job you book and pay for on ESIAYI. If the work isn't what you paid for, we'll first ask the detailer to come back and put it right for free. If that isn't possible or doesn't fix it, we'll refund you, up to @if (str_starts_with($cap, '['))<x-tbc>{{ $cap }}</x-tbc>@else £{{ $cap }}@endif per booking.</p>
    <p>We can only stand behind jobs that go through ESIAYI. If you arrange a job directly with a detailer and pay them yourself, the guarantee doesn't apply, and neither do our checks on their insurance.</p>

    <h2 id="how">2. How to use it</h2>
    <ul>
        <li>Open your booking and choose <strong>Something not right? Report a problem</strong> within {{ $window }} hours of the job being marked done.</li>
        <li>Tell us what's wrong and add photos if you can. The detailer's before and after photos are already on the booking.</li>
        <li>We hold the detailer's payment while we look into it, and usually reply within one working day.</li>
    </ul>

    <h2 id="damage">3. If your car is damaged</h2>
    <p>Every detailer on ESIAYI has to hold insurance that covers customers' cars while they work on them. Report damage within {{ $window }} hours with photos and we'll pass it to the detailer and their insurer and keep you updated until it's settled. <x-tbc>[To confirm with the insurer: how claims are handled and whether ESIAYI adds cover of its own.]</x-tbc></p>

    <h2 id="not">4. What it doesn't cover</h2>
    <ul>
        <li>Marks, damage or wear that were there before the job: the detailer's before photos show how the car arrived.</li>
        <li>Results that a service doesn't promise, such as removing deep scratches with a valet.</li>
        <li>Reports made after the {{ $window }}-hour window, unless the problem couldn't have been seen sooner.</li>
    </ul>
    <p>This guarantee is on top of your legal rights, which it doesn't affect.</p>
</x-legal-page>
