<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Working Hours Modes</h2>
        <p>Each Token Issuer evaluates server time (<code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">Asia/Dhaka</code>) before issuing a token:</p>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Normal Hours</strong> (e.g., <code class="font-mono text-xs">06:00</code> to <code class="font-mono text-xs">22:00</code>): Opening time is inclusive; closing time is exclusive. Outside these hours the kiosk shows <em>Token Issuing Closed</em>.</li>
            <li><strong>Overnight Hours</strong> (e.g., <code class="font-mono text-xs">20:00</code> to <code class="font-mono text-xs">04:00</code>): Start time is later than end time; spans midnight cleanly.</li>
            <li><strong>24 Hours Open:</strong> Allows token issuing continuously day and night.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Dynamic Token Date Cutoff &amp; Advance Tokens</h2>
        <p>
            Working hours control <em>whether</em> a kiosk is open right now. The <strong>Token Service Date Cutoff Time</strong> (default <code class="font-mono text-xs">06:00 AM</code>) controls <em>which service date</em> the issued token belongs to:
        </p>
        <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/70 p-4 space-y-2 text-xs">
            <div class="font-bold text-[#0F172A]">Visual Timeline Example (Cutoff = 06:00 AM)</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div class="rounded-lg bg-white border border-[#DCE5EC] px-3 py-2"><strong>03 December, 05:59 AM</strong> &rarr; Token for <strong>03 December</strong></div>
                <div class="rounded-lg bg-white border border-[#00796B] px-3 py-2"><strong>03 December, 06:00 AM</strong> &rarr; Token for <strong>04 December</strong> (Advance)</div>
                <div class="rounded-lg bg-white border border-[#DCE5EC] px-3 py-2"><strong>04 December, 05:59 AM</strong> &rarr; Token for <strong>04 December</strong></div>
                <div class="rounded-lg bg-white border border-[#00796B] px-3 py-2"><strong>04 December, 06:00 AM</strong> &rarr; Token for <strong>05 December</strong> (Advance)</div>
            </div>
        </div>
    </section>

    <div class="rounded-xl border border-teal-200 bg-[#E2F5F1]/60 p-4 text-xs text-[#00534C]">
        <strong>Queue Isolation Rule:</strong> Counter Operators only call tokens whose <em>Token Service Date</em> equals today's <code class="font-mono">Asia/Dhaka</code> date. Advance-issued tokens for tomorrow stay safely isolated until tomorrow begins.
    </div>
</div>
