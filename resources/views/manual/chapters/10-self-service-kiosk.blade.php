<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Patient Self-Service Workflow</h2>
        <p>Open the dedicated LAN kiosk URL copied from <strong>Master Setup → Token Issuers</strong> (e.g., <code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/kiosk/opd</code>). No login is required.</p>
        <ol class="list-decimal pl-5 space-y-1.5">
            <li>The top banner displays the organization logo/name, kiosk badge, and configured <strong>Working Hours</strong>.</li>
            <li>The dark teal banner shows the active <strong>Token Service Date</strong> in English and Bangla.</li>
            <li>The patient taps any active service card once. The card disables immediately while generating the token (preventing duplicate taps).</li>
            <li>Once committed, the receipt prints automatically via Chrome silent printing, shows a confirmation card for ~3 seconds, and returns to service selection.</li>
        </ol>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Outside Working Hours &amp; Printed Token Information</h2>
        <p>Outside configured working hours, the kiosk automatically switches to <strong>Token Issuing Closed</strong> in English and Bangla and resumes automatically when opening time arrives.</p>
        <p>Depending on <strong>Token Print Settings</strong>, the 80 mm receipt prints the organization header, service name, prominent token number (always printed), <strong>SERVICE DATE</strong>, issued date/time, issuer location, and patient waiting instructions.</p>
    </section>

    <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/70 p-4 text-xs text-[#0F172A]">
        <strong>Authorized Support Staff — Touch-Screen Kiosk Exit:</strong> On kiosks configured with the offline exit extension, <strong>double-tap the organization logo</strong> (two taps within 400 ms) in the top-left header to close only the current kiosk window and return to Windows. A single tap does nothing, and exit is blocked while a token is being generated or printed.
    </div>
</div>
