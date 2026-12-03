<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Purpose &amp; Fields</h2>
        <p><strong>Service Counters</strong> (<strong>Master Setup → Service Counters</strong>) represent physical service desks or rooms (e.g., <code class="font-mono text-xs">C01</code>, <code class="font-mono text-xs">C05</code>).</p>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Counter Code:</strong> Unique uppercase identifier (1–24 chars, e.g., <code class="font-mono text-xs">C01</code>). Spoken as a whole number in announcements (e.g., "counter number one").</li>
            <li><strong>Counter Name &amp; Location:</strong> Descriptive label and hall/wing location.</li>
            <li><strong>Assigned Services:</strong> Multiple services can be mapped to one counter, and multiple counters can serve the same service (sharing one FIFO queue).</li>
            <li><strong>Active Counter:</strong> Inactive counters cannot be opened by operators.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Operational Status, Force Release &amp; TV Display URL Builder</h2>
        <ul class="list-disc pl-5 space-y-1.5">
            <li><strong>Operational Status:</strong> Shows whether a counter is currently <em>Closed</em> or <em>Open</em> (with operator name and active called token indicator).</li>
            <li><strong>Release (Idle Counter):</strong> If an operator disconnected without closing an idle open counter (no active CALLED token), an Admin can click <strong>Release</strong> with an audit reason.</li>
            <li><strong>TV Display URL Builder:</strong> At the bottom of the page, check one or more active counter codes and click <strong>Open Display</strong> to launch a scoped TV display URL (e.g., <code class="font-mono text-xs">/display?counters=C05,C06</code>).</li>
        </ul>
    </section>
</div>
