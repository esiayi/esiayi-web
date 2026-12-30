<x-legal-page title="Cookie policy" summary="The small files ESIAYI stores in your browser, and why. We only use the ones the site needs to work."
    :sections="['what' => 'What cookies are', 'ours' => 'The cookies we use', 'none' => 'What we don\'t use', 'control' => 'Your choices']">

    <h2 id="what">1. What cookies are</h2>
    <p>Cookies are small files a website stores in your browser so it can remember things between pages, such as that you're signed in.</p>

    <h2 id="ours">2. The cookies we use</h2>
    <p>We only use cookies that are strictly necessary for ESIAYI to work, so we don't need to ask for your consent to use them.</p>
    <table>
        <thead><tr><th>Cookie</th><th>What it's for</th><th>How long</th></tr></thead>
        <tbody>
            <tr><td>{{ config('session.cookie') }}</td><td>Keeps you signed in and remembers your search and booking as you move between pages.</td><td>{{ config('session.lifetime') }} minutes after your last visit</td></tr>
            <tr><td>XSRF-TOKEN</td><td>Protects forms from being submitted by other websites.</td><td>Same as above</td></tr>
            <tr><td>remember_web_…</td><td>Keeps you signed in between visits, only if you tick "Keep me signed in".</td><td>Up to 5 years, or until you sign out</td></tr>
            <tr><td>__stripe_mid, __stripe_sid</td><td>Set by Stripe on the payment page to prevent fraud.</td><td>Up to a year, and 30 minutes</td></tr>
        </tbody>
    </table>

    <h2 id="none">3. What we don't use</h2>
    <p>We don't use advertising cookies, and we don't use analytics or tracking cookies. If we ever add cookies that aren't strictly necessary, we'll ask for your consent first.</p>

    <h2 id="control">4. Your choices</h2>
    <p>You can block or delete cookies in your browser settings. If you block the cookies above, you won't be able to sign in or book.</p>
</x-legal-page>
