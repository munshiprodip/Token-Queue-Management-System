<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Individual Token Recovery (Token Details &amp; Recovery)</h2>
        <p>From <strong>Reports &amp; Recovery → Token Details &amp; Recovery</strong>, Administrators can resolve individual tokens with a mandatory audit reason:</p>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Cancel / Cancel Prior-Day:</strong> Cancels a WAITING token (or prior-day WAITING/SKIPPED token) without reusing its number.</li>
            <li><strong>Complete / Skip (Stranded CALLED Token):</strong> Resolves a token stuck on a disconnected counter, with an option to automatically release counter ownership.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Service-wise Token Reset (Reset Service Tokens)</h2>
        <p>Under <strong>Reports &amp; Recovery → Reset Service Tokens</strong>, Administrators can operate on <code class="font-mono text-xs">SERVICE + TOKEN SERVICE DATE</code> (<code class="font-mono text-xs">Asia/Dhaka</code>, today or future dates only):</p>
        <ul class="list-disc pl-5 space-y-1.5">
            <li><strong>Reset Waiting Queue:</strong> Cancels all <strong>WAITING</strong> and <strong>SKIPPED</strong> tokens for the selected service and date across all issuers and counters, while preserving COMPLETED/CANCELLED tokens and keeping the existing token sequence intact. Blocked if any token is actively <strong>CALLED</strong>.</li>
            <li><strong>Reset Token Sequence:</strong> Resets numbering back to <code class="font-mono text-xs">001</code> <strong>only when zero tokens have been issued</strong> for that service and date.</li>
        </ul>
    </section>

    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900">
        <strong>Permanent Audit Warning:</strong> Queue resets cannot be undone. Every reset requires a reason, confirmation checkbox, and final confirmation modal, and is permanently logged in the <strong>Reset Audit History</strong> table on the same page. Historical dates cannot be reset.
    </div>
</div>
