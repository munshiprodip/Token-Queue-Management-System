<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Purpose: Master Configuration, Not a User Role</h2>
        <p>
            A <strong>Token Issuer</strong> (<strong>Master Setup → Token Issuers</strong>) represents a physical self-service kiosk station (for example, <em>OPD Kiosk</em>, <em>IPD Kiosk</em>, or <em>Imaging Kiosk</em>). Token Issuers operate login-free on the hospital LAN via dedicated URLs—there is no Token Issuer user role.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Configuration Sections</h2>
        <ul class="list-disc pl-5 space-y-1.5">
            <li><strong>General Information:</strong> Issuer Name, persistent <strong>Kiosk URL Slug</strong> (lowercase letters/numbers/hyphens, e.g., <code class="font-mono text-xs">opd</code> producing <code class="font-mono text-xs">/kiosk/opd</code>), and optional Location (printed on receipts).</li>
            <li><strong>Service Assignment:</strong> Checkboxes selecting which services patients can tap at this kiosk.</li>
            <li><strong>Token Date Configuration:</strong> Daily cutoff time in <code class="font-mono text-xs">Asia/Dhaka</code> (default <code class="font-mono text-xs">06:00</code>).</li>
            <li><strong>Working Hours &amp; Status:</strong> Toggle <strong>24 Hours Open</strong> or set <strong>Working Start Time</strong> and <strong>Working End Time</strong>, plus <strong>Active Kiosk</strong> status.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">3. Table Actions</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Copy:</strong> Copies the full kiosk URL to your clipboard for configuring Chrome kiosk shortcuts.</li>
            <li><strong>Open:</strong> Opens the kiosk screen in a new browser tab for testing.</li>
            <li><strong>Edit:</strong> Opens the right-side drawer to update mappings, schedule, or status.</li>
        </ul>
    </section>
</div>
