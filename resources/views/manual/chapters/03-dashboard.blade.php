<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Purpose &amp; Location</h2>
        <p>
            The <strong>Dashboard</strong> (<code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/admin/dashboard</code>) gives Administrators a real-time operational overview for any selected <strong>Service Date</strong> (defaulting to today's <code class="font-mono text-xs">Asia/Dhaka</code> business date).
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Dashboard Statistics Explained</h2>
        <div class="overflow-x-auto rounded-xl border border-[#DCE5EC]">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-xs">
                <thead class="bg-[#EFF3F8] text-[#64748B]">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-semibold uppercase">Metric</th>
                        <th class="px-4 py-2.5 text-left font-semibold uppercase">Meaning</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    <tr><td class="px-4 py-2.5 font-bold">Actually Issued On Selected Date</td><td class="px-4 py-2.5 text-[#64748B]">Total tokens physically issued during that calendar day (including advance-issued tokens for tomorrow).</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Advance-Issued (Future Service Dates)</td><td class="px-4 py-2.5 text-[#64748B]">Tokens whose <code class="font-mono">token_date</code> is strictly after today (issued after a kiosk's cutoff time).</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Total Issued</td><td class="px-4 py-2.5 text-[#64748B]">All tokens scheduled for the selected <strong>Service Date</strong>.</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Waiting</td><td class="px-4 py-2.5 text-[#64748B]">Queued tokens waiting for a counter to press Call Next.</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Called</td><td class="px-4 py-2.5 text-[#64748B]">Tokens currently being served at an open counter.</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Completed</td><td class="px-4 py-2.5 text-[#64748B]">Tokens finished by an operator.</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Skipped</td><td class="px-4 py-2.5 text-[#64748B]">Patients who did not arrive when called (eligible for Requeue).</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Cancelled</td><td class="px-4 py-2.5 text-[#64748B]">Tokens cancelled by an Administrator or queue reset.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">3. Prior-Day Alert, Service Breakdown &amp; Open Counters</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Prior-Day Unresolved Banner:</strong> Appears automatically in amber when prior-day WAITING, CALLED, or SKIPPED tokens remain unresolved, linking directly to <em>Token Details &amp; Recovery</em>.</li>
            <li><strong>Service-Wise Queue Breakdown:</strong> Shows per-service counts and completion percentage bars for the selected Service Date.</li>
            <li><strong>Open Counters Panel:</strong> Displays every currently open counter, its signed-in operator, and its active called token (or <em>Idle</em>).</li>
        </ul>
    </section>
</div>
