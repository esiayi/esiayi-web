@php
    $hours = config('bookings.cancellation.full_refund_until_hours_before');
    $percent = config('bookings.cancellation.late_refund_percent');
    $window = config('bookings.problem_window_hours');
    $hold = config('bookings.hold_minutes');
@endphp
<x-legal-page title="Customer terms" summary="The agreement between you and ESIAYI when you use the site to find and book a car detailer."
    :sections="['who' => 'Who we are', 'account' => 'Your account', 'booking' => 'Booking a detailer', 'job' => 'Your car and the job', 'paying' => 'Paying', 'cancelling' => 'Cancelling', 'problems' => 'If something goes wrong', 'reviews' => 'Reviews', 'liability' => 'Our responsibility to you', 'rules' => 'Using ESIAYI fairly', 'ending' => 'Closing your account', 'changes' => 'Changes to these terms', 'law' => 'Complaints and the law']">

    <h2 id="who">1. Who we are and what these terms cover</h2>
    <p>ESIAYI is run by <x-legal-fill key="company_name" />, a company registered in England and Wales (company number <x-legal-fill key="company_number" />), registered office <x-legal-fill key="registered_office" />. "We", "us" and "ESIAYI" mean that company. You can reach us at <x-legal-fill key="contact_email" />.</p>
    <p>ESIAYI is a marketplace. The detailers listed here are independent businesses, not ESIAYI staff. When you book a job, your contract for the detailing is with the detailer. We run the site, check detailers before they can take bookings, and take payment for the detailer as their commercial agent.</p>
    <p>If you hire one of our courtesy cars, that hire is with us, under our <a href="{{ route('legal.hire') }}">courtesy car hire terms</a>. How we use your information is in our <a href="{{ route('legal.privacy') }}">privacy policy</a>.</p>

    <h2 id="account">2. Your account</h2>
    <ul>
        <li>You need to be 18 or over to create an account and book.</li>
        <li>Give us accurate details and keep them up to date, especially your email address, so we can reach you about your bookings.</li>
        <li>Keep your password to yourself. You're responsible for bookings made from your account.</li>
    </ul>

    <h2 id="booking">3. Booking a detailer</h2>
    <ul>
        <li><strong>Prices.</strong> Each detailer sets their own prices, by the size of car. The price you see is for the car size you choose, plus any extras you add. It includes any VAT the detailer charges. There is no booking fee on top.</li>
        <li><strong>Times.</strong> We only show times the detailer has free. When you choose one, we hold it for {{ $hold }} minutes while you pay. If you don't pay in that time, we let the time go.</li>
        <li><strong>Confirmation.</strong> Your booking is confirmed once your payment goes through and we email you to say so. If a payment comes through after we've let the time go, we refund it in full.</li>
        <li><strong>Where.</strong> The detailer either comes to the address you give us, or you take your car to their unit. You'll see the unit's full address once you've paid.</li>
    </ul>

    <h2 id="job">4. Your car and the job</h2>
    <ul>
        <li><strong>Choose the right size.</strong> Prices and times depend on your car's size. If your car turns out to be a different size from the one you booked, the detailer may not be able to do the job in the time booked. We'll help you sort it out, which may mean changing or cancelling the booking.</li>
        <li><strong>For jobs at your address</strong>, make sure the detailer can park next to the car, and that you're allowed to have the work done there. Most detailers bring their own water and power. If they can't get to the car, or aren't allowed to work there, this counts as a late cancellation by you.</li>
        <li><strong>Before the job</strong>, take out valuables and anything you don't want moved. The detailer is not responsible for items left in the car.</li>
        <li><strong>Photos.</strong> The detailer takes photos of the car before and after the job. You'll see them on your booking. They help everyone if there's a disagreement about the car's condition.</li>
    </ul>

    <h2 id="paying">5. Paying</h2>
    <p>You pay when you book, by card or a wallet such as Apple Pay or Google Pay. Payments are handled by Stripe; we never see or store your full card number. We take your payment as the detailer's commercial agent, so paying us counts as paying the detailer. We pass the detailer their share after the job is done and the problem window below has passed.</p>

    <h2 id="cancelling">6. Cancelling and changing a booking</h2>
    <h3>If you cancel</h3>
    <p>You can cancel from your booking page.</p>
    <ul>
        <li>More than {{ $hours }} hours before the start time: we refund you in full.</li>
        <li>Within {{ $hours }} hours of the start time: we refund {{ $percent }}% of the price. The rest goes to the detailer, who kept the time free for you and may not be able to fill it.</li>
    </ul>
    <p><x-tbc>Your legal right to cancel. When you book online you normally have 14 days to change your mind. Most jobs are booked for a date within those 14 days, so at checkout you ask for the job to be done sooner. You can still cancel under the policy above. [To confirm with a solicitor: how the {{ $percent }}% late cancellation charge fits with the Consumer Contracts Regulations 2013 for jobs booked less than 14 days ahead.]</x-tbc></p>
    <h3>If the detailer cancels</h3>
    <p>If the detailer cancels, or doesn't turn up, we refund you in full and you can book someone else.</p>
    <h3>Changing a booking</h3>
    <p>You can't move a booking on the site yet. Cancel and rebook, or contact us and we'll help.</p>

    <h2 id="problems">7. If something goes wrong</h2>
    <ul>
        <li><strong>Tell us within {{ $window }} hours.</strong> If you're not happy with a job, use "Report a problem" on your booking within {{ $window }} hours of it being marked as done. We hold the detailer's payment while we look into it.</li>
        <li><strong>What happens next.</strong> We look at what you tell us, the before and after photos and what the detailer says. We may ask the detailer to come back and put it right, or refund you in part or in full.</li>
        <li><strong>Damage.</strong> If you think a detailer damaged your car, tell us as soon as you can, with photos. Detailers must hold public liability insurance, which we check before they can take bookings. Claims for damage are against the detailer and their insurer. We'll pass on what we know and help where we can.</li>
        <li><strong>Your rights.</strong> The detailer must carry out the job with reasonable care and skill. These terms don't affect your legal rights under the Consumer Rights Act 2015.</li>
    </ul>

    <h2 id="reviews">8. Reviews</h2>
    <p>You can review a job once it's done. Only customers who booked and paid through ESIAYI can leave a review, and only one per booking. Reviews must be honest and about your own experience. We hide reviews that are abusive, contain personal details such as phone numbers, or aren't about the job. We don't remove reviews for being negative.</p>

    <h2 id="liability">9. Our responsibility to you</h2>
    <ul>
        <li>We're responsible for running the site with reasonable care and skill, handling your payment and refunds as these terms describe, and checking detailers' insurance before they can take bookings.</li>
        <li>We're not responsible for the detailing work itself, which is the detailer's responsibility, except where the law says otherwise.</li>
        <li><x-tbc>If we're responsible for a loss under these terms, our liability is limited to the amount you paid for the booking concerned.</x-tbc> We're not responsible for losses we couldn't reasonably have foreseen.</li>
        <li>Nothing in these terms limits our liability for death or personal injury caused by our negligence, for fraud, or for anything else the law doesn't allow us to limit.</li>
    </ul>

    <h2 id="rules">10. Using ESIAYI fairly</h2>
    <p>Don't use ESIAYI to commit fraud, make false bookings or leave false reviews. Don't abuse or threaten detailers or our staff. We may suspend or close accounts that do any of these things.</p>

    <h2 id="ending">11. Closing your account</h2>
    <p>You can ask us to close your account at any time by emailing <x-legal-fill key="contact_email" />. Bookings already made still go ahead unless you cancel them. We keep some records after you leave, as our <a href="{{ route('legal.privacy') }}">privacy policy</a> explains.</p>

    <h2 id="changes">12. Changes to these terms</h2>
    <p>We may update these terms, for example when we add features or the law changes. We'll show the date they took effect at the top. Bookings follow the terms in force when you made them.</p>

    <h2 id="law">13. Complaints and the law</h2>
    <p>If you have a complaint, email <x-legal-fill key="contact_email" /> and we'll reply as quickly as we can, and within <x-tbc>5 working days</x-tbc>. These terms are governed by the law of England and Wales. If you live in Scotland or Northern Ireland, you can also bring a claim in your local courts.</p>
</x-legal-page>
