<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Opening a Scoped TV Display</h2>
        <p>Open the scoped URL generated in <strong>Master Setup → Service Counters</strong> (e.g., <code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/display?counters=C01,C02</code>) on the waiting-area television browser and press <code class="font-mono text-xs">F11</code> for full-screen mode.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Screen Elements</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Organization Header:</strong> Dynamic logo, organization name, subtitle, <strong>Live / Offline</strong> connection badge, and <strong>Last Refresh</strong> server timestamp.</li>
            <li><strong>Enable Sound Button:</strong> Browsers require one user click to permit audio. Click <strong>Enable Sound</strong> once after opening the TV display so chime + voice announcements play automatically.</li>
            <li><strong>Now Serving Panel:</strong> Shows the latest called token number, counter code, service name, and bilingual patient instructions.</li>
            <li><strong>Scoped Counters List:</strong> Displays each counter in the URL scope, whether it is open or closed, and its currently called token.</li>
        </ul>
    </section>

    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950">
        <strong>Connection Loss Behavior:</strong> If the network or server disconnects, the badge turns <strong>Offline</strong> with a red warning banner while preserving the last received queue state until connection resumes.
    </div>
</div>
