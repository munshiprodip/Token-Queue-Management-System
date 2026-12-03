<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Available Reports &amp; CSV Exports</h2>
        <ul class="list-disc pl-5 space-y-2">
            <li><strong>Daily Token Summary (<code class="font-mono text-xs">/admin/reports/daily</code>):</strong> Grouped by Service Date, Category, and Service with Issued, Waiting, Called, Completed, Skipped, and Cancelled counts. Filter by Service Date range, Category, Service, or Token Issuer.</li>
            <li><strong>Token Details &amp; Recovery (<code class="font-mono text-xs">/admin/reports/tokens</code>):</strong> Individual token audit list with Token Search, Service Date range, <strong>Issued Date</strong> range (distinguishing advance-issued tokens with an <em>Advance</em> badge), Category, Service, Issuer, Counter, Status, and <em>Prior-Day Unresolved</em> filter.</li>
            <li><strong>Counter Performance (<code class="font-mono text-xs">/admin/reports/counters</code>):</strong> Grouped by Completion Date and completing Counter showing Completed Count, <strong>Avg Wait</strong> (<code class="font-mono text-xs">first_called_at - issued_at</code>), and <strong>Avg Service</strong> (<code class="font-mono text-xs">completed_at - latest called_at</code>). Recalls never restart service timing.</li>
        </ul>
    </section>

    <p class="text-xs text-[#64748B]">Every report includes an <strong>Export CSV</strong> button applying your active filters with spreadsheet-formula sanitization.</p>
</div>
