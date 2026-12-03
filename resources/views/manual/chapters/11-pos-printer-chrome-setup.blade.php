<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Windows POS Printer Setup</h2>
        <ol class="list-decimal pl-5 space-y-1">
            <li>Install the manufacturer's Windows driver for your 80 mm thermal receipt printer.</li>
            <li>In <strong>Windows Settings → Printers &amp; scanners</strong>, set the thermal printer as default and turn <strong>OFF</strong> <em>"Let Windows manage my default printer"</em>.</li>
            <li>In <strong>Printing Preferences</strong>, choose <strong>80mm x Receipt (continuous)</strong>, set minimal margins (0–3 mm), and enable <strong>Auto-Cut</strong> if supported.</li>
            <li>Print a Windows Test Page to verify paper feed before configuring Chrome.</li>
        </ol>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Chrome Kiosk Mode &amp; Silent Printing Shortcut</h2>
        <p>Create a dedicated Desktop shortcut using the kiosk URL copied from <strong>Master Setup → Token Issuers</strong>:</p>
        <pre class="rounded-xl bg-[#101929] text-slate-100 p-3.5 text-xs overflow-x-auto font-mono">"C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk --kiosk-printing --user-data-dir="C:\KYAMCH-Kiosk\chrome-profile" --no-first-run --disable-pinch --overscroll-history-navigation=0 "&lt;COPIED_KIOSK_URL&gt;"</pre>
        <ul class="list-disc pl-5 space-y-1 text-xs text-[#64748B]">
            <li><code class="font-mono">--kiosk</code>: Full-screen locked browser without address bar or tabs.</li>
            <li><code class="font-mono">--kiosk-printing</code>: Sends print jobs directly to the Windows default printer without a preview dialog.</li>
            <li><code class="font-mono">--user-data-dir</code>: Keeps kiosk settings isolated from regular browser profiles.</li>
            <li><strong>Automatic Startup:</strong> Copy the shortcut into <code class="font-mono">shell:startup</code> to launch automatically after Windows sign-in.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">3. Touch-Screen Exit Extension &amp; Printer Issues</h2>
        <p>Load the repository's <code class="font-mono text-xs">kiosk-extension/</code> folder as an unpacked extension in <code class="font-mono text-xs">chrome://extensions</code> (Developer Mode enabled) using the dedicated profile once without <code class="font-mono text-xs">--kiosk</code>. If a printer runs out of paper, the token is already safely committed and can be reviewed in <strong>Reports &amp; Recovery → Token Details &amp; Recovery</strong>.</p>
    </section>
</div>
