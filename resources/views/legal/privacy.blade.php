<x-legal-page title="Privacy policy" summary="What information ESIAYI collects, why, who we share it with, how long we keep it, and your rights."
    :sections="['who' => 'Who we are', 'collect' => 'What we collect', 'why' => 'Why we use it', 'share' => 'Who we share it with', 'transfers' => 'Outside the UK', 'keep' => 'How long we keep it', 'security' => 'Keeping it safe', 'rights' => 'Your rights', 'children' => 'Children', 'changes' => 'Changes']">

    <h2 id="who">1. Who we are</h2>
    <p><x-legal-fill key="company_name" /> ("ESIAYI", "we") is the controller of the personal information described here. We're registered with the Information Commissioner's Office under number <x-legal-fill key="ico_number" />. Contact us about privacy at <x-legal-fill key="contact_email" />.</p>

    <h2 id="collect">2. What we collect</h2>
    <h3>If you book detailing</h3>
    <ul>
        <li><strong>Account:</strong> your name, email address and a scrambled (hashed) version of your password.</li>
        <li><strong>Your cars:</strong> registration, make, colour, year and size. If you use registration lookup, we send the registration to the DVLA to fill in the details.</li>
        <li><strong>Bookings:</strong> the services and times you book, the address for jobs at your address, notes you leave for the detailer, cancellations, problem reports and reviews.</li>
        <li><strong>Searches:</strong> the postcode you search from, which we turn into a map position to find detailers near you.</li>
        <li><strong>Payments:</strong> amounts, refunds and Stripe's references for them. Stripe handles your card; we never see or store your full card number. If you hire a courtesy car, Stripe saves your card so we can hold a deposit; the card is stored by Stripe, not by us.</li>
        <li><strong>Job photos:</strong> the before and after photos detailers take of your car, which may show its registration and surroundings.</li>
    </ul>
    <h3>If you hire a courtesy car</h3>
    <ul>
        <li><strong>Driver check:</strong> your name as it appears on your licence, date of birth, licence number, the DVLA check code you give us, the number of penalty points you declare, and a photo of your licence. We store your licence number encrypted.</li>
        <li><strong>The hire:</strong> handover and return photos of the car, fuel and mileage readings, the name you sign the hire agreement with, deposit holds and any damage charges.</li>
    </ul>
    <h3>If you're a detailer</h3>
    <ul>
        <li>Your name and email, your business's name, phone number, base postcode (which we turn into a map position), unit address, description, cover photo, prices, hours and bookings.</li>
        <li>Insurance certificates and other documents you upload, kept in private storage.</li>
        <li>Payouts you receive. Stripe collects and holds the identity and bank details it needs to pay you; we don't see or store them.</li>
    </ul>
    <h3>From everyone</h3>
    <ul>
        <li>Technical information such as your IP address, browser and the pages you use, kept in our logs, and error reports when something breaks.</li>
        <li>Essential cookies, described in our <a href="{{ route('legal.cookies') }}">cookie policy</a>.</li>
    </ul>

    <h2 id="why">3. Why we use it, and our legal basis</h2>
    <table>
        <thead><tr><th>What we do</th><th>Legal basis</th></tr></thead>
        <tbody>
            <tr><td>Run your account, take and manage bookings, take payment, refund you, and send booking emails and reminders</td><td>Contract</td></tr>
            <tr><td>Show detailers what they need to do your job, and pay detailers</td><td>Contract</td></tr>
            <tr><td>Check detailers' insurance and approve them, handle problem reports and disputes</td><td>Legitimate interests: keeping the marketplace safe and fair</td></tr>
            <tr><td>Check drivers for courtesy car hire against our insurer's rules</td><td>Contract, and legitimate interests. <x-tbc>[To confirm with a solicitor: penalty points can be criminal offence data, which needs an extra condition under the Data Protection Act 2018.]</x-tbc></td></tr>
            <tr><td>Show reviews, and hide ones that break our rules</td><td>Legitimate interests: honest, useful reviews</td></tr>
            <tr><td>Prevent fraud, keep the site secure, fix errors</td><td>Legitimate interests</td></tr>
            <tr><td>Keep financial records</td><td>Legal obligation</td></tr>
        </tbody>
    </table>
    <p>We don't send marketing emails. If we start, we'll ask for your consent first. We don't sell your information.</p>

    <h2 id="share">4. Who we share it with</h2>
    <ul>
        <li><strong>The detailer you book:</strong> your name, car details, booking details, your notes and, for jobs at your address, the address.</li>
        <li><strong>Stripe:</strong> to take payments, give refunds, hold deposits and pay detailers.</li>
        <li><strong>postcodes.io:</strong> the postcodes you search with and detailers' base postcodes, to find their map position. No other information is sent.</li>
        <li><strong>The DVLA:</strong> car registrations, when registration lookup is used.</li>
        <li><strong>Service providers</strong> who run parts of ESIAYI for us: hosting (<x-tbc>Laravel Cloud</x-tbc>), email delivery (<x-tbc>[provider to confirm]</x-tbc>) and error monitoring (Sentry). They may only use the information to provide their service to us.</li>
        <li><strong>Our insurer</strong>, if there's a claim involving a courtesy car.</li>
        <li><strong>Authorities</strong>, where the law requires it, and to pass on penalty charges for courtesy cars to the driver responsible, as our hire terms explain.</li>
    </ul>

    <h2 id="transfers">5. Information sent outside the UK</h2>
    <p>Some providers, such as Stripe and Sentry, may process information outside the UK, including in the United States. Where they do, we rely on safeguards approved under UK law, such as the UK's International Data Transfer Agreement or Addendum, or the UK-US data bridge where it applies. <x-tbc>[To confirm where hosting stores data.]</x-tbc></p>

    <h2 id="keep">6. How long we keep it</h2>
    <ul>
        <li>Account information: while your account is open, and <x-tbc>2 years</x-tbc> after it closes.</li>
        <li>Bookings, payments and refunds: <x-tbc>6 years</x-tbc>, for tax and accounting.</li>
        <li>Job photos: <x-tbc>12 months</x-tbc> after the job.</li>
        <li>Driver checks: while the check is valid, then <x-tbc>30 days</x-tbc> for licence photos and <x-tbc>12 months</x-tbc> for the rest, or longer if there's an open claim.</li>
        <li>Detailers' insurance documents: while the business is listed, and <x-tbc>6 years</x-tbc> after.</li>
        <li>Logs and error reports: <x-tbc>90 days</x-tbc>.</li>
    </ul>

    <h2 id="security">7. Keeping it safe</h2>
    <p>Your information travels encrypted. Documents, licence photos and job photos are kept in private storage and shown only through short-lived links. Licence numbers are encrypted in our database. Our staff sign in with two-factor authentication.</p>

    <h2 id="rights">8. Your rights</h2>
    <p>You can ask us for a copy of your information, to correct it, to delete it, to restrict or object to how we use it, or to send it to you in a reusable format. Some rights have exceptions; for example, we must keep financial records. Email <x-legal-fill key="contact_email" /> and we'll reply within a month.</p>
    <p>If you're unhappy with how we've handled your information, you can complain to the Information Commissioner's Office at ico.org.uk or on 0303 123 1113. We'd appreciate the chance to put it right first.</p>

    <h2 id="children">9. Children</h2>
    <p>ESIAYI is for people aged 18 and over. We don't knowingly collect information about children.</p>

    <h2 id="changes">10. Changes to this policy</h2>
    <p>We'll update this policy when how we use information changes, and show the date at the top. If a change matters to you, we'll tell you by email.</p>
</x-legal-page>
