@php
    use App\Support\Format;
    $rules = config('fleet.driver_rules');
    $deposit = Format::money(config('fleet.deposit_pence'));
    $price = Format::money(config('fleet.price_pence'));
    $before = config('fleet.pickup_before_minutes');
    $after = config('fleet.return_after_minutes');
    $hours = config('bookings.cancellation.full_refund_until_hours_before');
    $percent = config('bookings.cancellation.late_refund_percent');
@endphp
<x-legal-page title="Courtesy car hire terms" summary="The agreement between you and ESIAYI when you borrow one of our courtesy cars while your own car is with a detailer."
    :sections="['about' => 'About these terms', 'driver' => 'Who can drive', 'booking' => 'Booking and price', 'pickup' => 'Picking up', 'using' => 'Using the car', 'return' => 'Bringing it back', 'deposit' => 'Deposit and damage', 'accidents' => 'Accidents and breakdowns', 'fines' => 'Fines and charges', 'cancel' => 'Cancelling', 'law' => 'Liability and the law']">

    <h2 id="about">1. About these terms</h2>
    <p>Courtesy cars belong to <x-legal-fill key="company_name" /> ("ESIAYI", "we"), not to the detailer. When you hire one, your agreement for the car is with us, under these terms. Your agreement for the detailing is still with the detailer, under our <a href="{{ route('legal.terms') }}">customer terms</a>.</p>
    <p>You can add a courtesy car to a job at a detailer's unit, to use while your car is being worked on. You sign the hire agreement for each hire when you pick the car up.</p>

    <h2 id="driver">2. Who can drive</h2>
    <ul>
        <li>You need to be at least {{ $rules['min_age'] }}, hold a full UK driving licence, and have no more than {{ $rules['max_points'] }} penalty points. <x-tbc>[To confirm with the insurer: minimum years held, and which offences rule a driver out whatever the points.]</x-tbc></li>
        <li>Before your first hire we check your licence. You give us your licence details, a DVLA check code and a photo of your licence, and our staff review them. An approved check lasts {{ config('fleet.driver_check_valid_months') }} months, unless your licence changes.</li>
        <li>Tell us straight away if you get new penalty points, a driving ban or a medical condition that affects your driving.</li>
        <li>Only you can drive the car. Nobody else is insured to drive it.</li>
        <li>Bring your driving licence when you pick the car up.</li>
    </ul>

    <h2 id="booking">3. Booking and price</h2>
    <p>The hire costs {{ $price }} per job and is added to your booking. <x-tbc>[Price to be confirmed by the owners.]</x-tbc> It includes insurance for you to drive the car <x-tbc>[and breakdown cover]</x-tbc>. We can only offer a car if one is free for the whole time you need it. When you pay for your booking, Stripe saves your card so we can hold the deposit when you pick the car up.</p>

    <h2 id="pickup">4. Picking up</h2>
    <ul>
        <li>The car is ready at the detailer's unit from {{ $before }} minutes before your job starts.</li>
        <li>We check the car with you and take photos, and record the fuel and mileage. You'll see them on your booking. Point out any damage we've missed before you drive away.</li>
        <li>We hold the deposit on your card at pickup. If your card won't accept the hold, we can't let the car go.</li>
    </ul>

    <h2 id="using">5. Using the car</h2>
    <ul>
        <li>Drive carefully and keep to the law, including speed limits and parking rules.</li>
        <li>Don't smoke or vape in the car, carry pets without asking us first, or carry more people than it has seats.</li>
        <li>Don't use it for hire or reward (such as taxi or delivery work), for racing or driving tests, to tow, or off-road.</li>
        <li>Keep it in Great Britain. <x-tbc>[To confirm with the insurer: whether to set a mileage limit.]</x-tbc></li>
        <li>Lock it whenever you leave it, and keep the key with you.</li>
    </ul>

    <h2 id="return">6. Bringing it back</h2>
    <ul>
        <li>Return the car to the unit by the time on your booking, which is {{ $after }} minutes after your job is due to finish. If you'll be late, tell us as soon as you can. <x-tbc>[To confirm: a charge for late return, such as £[x] per started hour.]</x-tbc></li>
        <li>Return it with at least as much fuel as when you picked it up. <x-tbc>[To confirm: what we charge if it's lower, such as the cost of the fuel plus a £[x] refuelling fee.]</x-tbc></li>
        <li>We check the car with you again, take photos, and record the fuel and mileage.</li>
    </ul>

    <h2 id="deposit">7. Deposit and damage</h2>
    <ul>
        <li><strong>The deposit</strong> is {{ $deposit }}, held on your card from pickup. It's a hold, not a charge. <x-tbc>[Deposit to be confirmed by the owners and the insurer.]</x-tbc></li>
        <li><strong>No new damage:</strong> we release the hold when the car comes back. Your bank decides how quickly it disappears from your statement, usually within a few days.</li>
        <li><strong>New damage:</strong> if the car has damage that wasn't there at pickup, we charge the reasonable cost of putting it right. We take it from the deposit first. If the cost is more than the deposit, or the hold has run out, we charge your saved card. <x-tbc>Your liability for damage is limited to £[excess amount] per incident, unless the damage was caused by breaking these terms (for example by driving under the influence, or by someone else driving).</x-tbc></li>
        <li>We email you if we charge for damage, with the pickup and return photos and what we found. If you disagree, reply to that email or contact <x-legal-fill key="contact_email" /> and we'll look at it again.</li>
        <li><x-tbc>[To confirm: a charge for cleaning if the car comes back very dirty or smelling of smoke.]</x-tbc></li>
    </ul>

    <h2 id="accidents">8. Accidents, theft and breakdowns</h2>
    <ul>
        <li>If you have an accident, stop, make sure everyone is safe, call 999 if anyone is hurt, and swap details with the other driver. Don't admit fault. Tell us as soon as you can, and within 24 hours.</li>
        <li>If the car is stolen, report it to the police and tell us straight away.</li>
        <li>If the car breaks down or a warning light comes on, stop somewhere safe and call us on <x-tbc>[phone number]</x-tbc>. <x-tbc>[Breakdown provider and number.]</x-tbc> Don't arrange repairs yourself.</li>
    </ul>

    <h2 id="fines">9. Fines and charges</h2>
    <p>You're responsible for any parking fines, speeding fines, congestion and clean air zone charges, tolls and other charges during your hire. If we receive a fine, we'll pass your details to the issuing authority so it can be transferred to you, as the law allows. <x-tbc>[To confirm: an admin fee for handling a fine, such as £[x].]</x-tbc> Where the authority won't transfer it, we may charge it to your saved card, and tell you first.</p>

    <h2 id="cancel">10. Cancelling</h2>
    <p>If you cancel your job, the courtesy car is cancelled with it, and the cancellation rule in our customer terms applies to the whole booking, including the hire: a full refund more than {{ $hours }} hours before the start time, and {{ $percent }}% back after that. If the detailer cancels, or we can't provide the car, you get the hire price back in full.</p>

    <h2 id="law">11. Liability and the law</h2>
    <p>We're responsible for giving you a car that's roadworthy, taxed, has a current MOT and is insured for you to drive. Nothing in these terms limits our liability for death or personal injury caused by our negligence, or for fraud. These terms don't affect your legal rights. They're governed by the law of England and Wales; if you live in Scotland or Northern Ireland, you can also bring a claim in your local courts.</p>
</x-legal-page>
