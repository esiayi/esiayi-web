@php
    $fee = rtrim(rtrim(number_format(config('payments.fee_percent'), 2), '0'), '.');
    $delay = config('payments.payout_delay_hours');
    $window = config('bookings.problem_window_hours');
    $hours = config('bookings.cancellation.full_refund_until_hours_before');
    $percent = config('bookings.cancellation.late_refund_percent');
@endphp
<x-legal-page title="Detailer terms" summary="The agreement between your detailing business and ESIAYI when you list your services and take bookings through us."
    :sections="['about' => 'About these terms', 'joining' => 'Joining and approval', 'listing' => 'Your listing', 'bookings' => 'Bookings', 'job' => 'Doing the job', 'money' => 'Fees and payouts', 'cancel' => 'Cancellations', 'insurance' => 'Insurance and damage', 'ranking' => 'Search and reviews', 'data' => 'Customer information', 'suspension' => 'Suspension and leaving', 'complaints' => 'Complaints', 'changes' => 'Changes', 'law' => 'Liability and the law']">

    <h2 id="about">1. About these terms</h2>
    <p>These terms are between your business ("you") and <x-legal-fill key="company_name" /> ("ESIAYI", "we"), company number <x-legal-fill key="company_number" />. You accept them when you register as a detailer.</p>
    <p>You run an independent business. You're not our employee or worker. When a customer books you, the contract for the detailing is between you and the customer. We provide the marketplace, and we take payment from customers as your commercial agent: a customer's payment to us counts as payment to you.</p>

    <h2 id="joining">2. Joining and approval</h2>
    <ul>
        <li>You need a business based in the UK, the right to work in the UK, and current public liability insurance of at least <x-tbc>£1,000,000</x-tbc>.</li>
        <li>Before customers can find you, you set up your services, prices and hours, upload your insurance certificate, connect payouts through Stripe, and we approve your business. We usually review within two working days.</li>
        <li>If we refuse or don't approve you, we tell you why.</li>
    </ul>

    <h2 id="listing">3. Your listing</h2>
    <ul>
        <li>You set your own services, prices for each car size, how long each job takes, extras, working hours, time off, vans and bays, and how far you travel.</li>
        <li>Keep your listing accurate and your calendar up to date. Customers book the free times we show from it.</li>
        <li>Price changes apply to new bookings only. Customers always pay the price they booked at.</li>
        <li>You're responsible for your own tax, and for VAT if you're registered. Your prices must include any VAT you charge.</li>
    </ul>

    <h2 id="bookings">4. Bookings</h2>
    <p>Customers book your published free times directly, and pay when they book. We email you each new booking, and you'll see it in your portal. You agree to carry out every booking you accept through your published availability.</p>

    <h2 id="job">5. Doing the job</h2>
    <ul>
        <li>Carry out every job with reasonable care and skill, and arrive on time.</li>
        <li>In your portal, mark mobile jobs "on my way", start each job with before photos, and finish it with after photos. The photos protect you and the customer if there's a disagreement.</li>
        <li>Work safely, use your own equipment and products, and follow the law on waste water and chemicals, including not letting them run into surface water drains.</li>
        <li>Don't start a job more than an hour before its booked time.</li>
    </ul>

    <h2 id="money">6. Fees and payouts</h2>
    <ul>
        <li><strong>Our fee</strong> is {{ $fee }}% of the price of each job, including extras. It doesn't apply to courtesy car hire, which is ESIAYI's own service. We pay the card processing costs out of our fee. <x-tbc>[Fee to be confirmed by the owners.]</x-tbc></li>
        <li><strong>Payouts.</strong> We pay you your share of each job by bank transfer through Stripe Connect, {{ $delay }} hours after you mark it as done, as long as the customer hasn't reported a problem. Stripe then pays it into your bank on your payout schedule. You manage your bank and identity details with Stripe directly; we don't see or store them.</li>
        <li><strong>Refunds.</strong> If a customer is refunded in part, your share goes down in proportion. If a refund happens after we've paid you, we take back your share of it from your Stripe balance.</li>
        <li><strong>Late cancellations.</strong> If a customer cancels within {{ $hours }} hours of the start time, they get {{ $percent }}% back and you're paid your share of the rest once the booked time has passed.</li>
        <li><strong>Disputes.</strong> If a customer disputes a card payment with their bank, we hold your payout until it's settled.</li>
    </ul>

    <h2 id="cancel">7. If you cancel</h2>
    <p>If you have to cancel a booking, do it as early as you can, from your portal, with a reason. The customer is refunded in full and told why. We keep a record of the jobs each business cancels. Repeated cancellations or no-shows may lead to suspension.</p>

    <h2 id="insurance">8. Insurance and damage</h2>
    <ul>
        <li>Keep your public liability insurance current. We remind you before your certificate expires. When it expires, customers can't book you until you upload a new one.</li>
        <li>You're responsible for any damage you cause to a customer's car or property, and you'll deal with any claim through your insurer.</li>
        <li>If a customer reports a problem, we'll share it with you, look at the photos and what you tell us, and decide what's fair. That may include a refund, which reduces your payout as described above.</li>
    </ul>

    <h2 id="ranking">9. How search works, and reviews</h2>
    <ul>
        <li><strong>Who appears.</strong> Search shows approved businesses with current insurance, payouts connected, and at least one priced service and set of hours, that cover the customer's location: within your travel distance for mobile jobs, or within {{ config('bookings.unit_search_radius_miles') }} miles for jobs at a unit.</li>
        <li><strong>Order.</strong> By default, results are ordered by distance from the customer. Customers can also sort by rating or by lowest price, and filter to mobile or unit jobs. You can't pay to appear higher.</li>
        <li><strong>Reviews.</strong> Only customers who booked and paid through ESIAYI can review you, once per job. We hide reviews that are abusive, contain personal details or aren't about the job. We don't remove reviews for being negative.</li>
    </ul>

    <h2 id="data">10. Customer information</h2>
    <p>We share what you need for each booking: the customer's name, car, booking details and, for mobile jobs, the address. Use it only to carry out that booking. Don't use it for marketing. Keep it secure, and follow data protection law. <x-tbc>[To confirm: whether to ask detailers not to take customers they met through ESIAYI off the platform, and for how long.]</x-tbc></p>

    <h2 id="suspension">11. Suspension and leaving</h2>
    <ul>
        <li>We may suspend your listing if your insurance lapses, you repeatedly cancel or don't turn up, there are serious or repeated complaints about your work, we suspect fraud, or you break these terms. We'll tell you why, and how to put it right where you can.</li>
        <li>We can end these terms with 30 days' written notice, or straight away for serious or repeated breaches, fraud, or where the law requires it. We'll give you our reasons.</li>
        <li>You can leave at any time. Carry out or cancel any bookings you already have. We'll still pay you for jobs you've done.</li>
    </ul>

    <h2 id="complaints">12. Complaints</h2>
    <p>If you're unhappy with something we've done, including a suspension, email <x-legal-fill key="contact_email" />. We'll consider it and reply within <x-tbc>10 working days</x-tbc>.</p>

    <h2 id="changes">13. Changes to these terms</h2>
    <p>We'll give you at least 15 days' notice by email of any change to these terms, unless the law requires a change sooner. If you don't agree with a change, you can leave before it takes effect.</p>

    <h2 id="law">14. Liability and the law</h2>
    <p><x-tbc>Neither of us is liable to the other for indirect losses or loss of profit. Our total liability to you in any 12 months is limited to the fees you've paid us in that period.</x-tbc> Nothing in these terms limits liability for death or personal injury caused by negligence, or for fraud. These terms are governed by the law of England and Wales, and the courts of England and Wales have jurisdiction.</p>
</x-legal-page>
