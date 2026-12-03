<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Counter Operator Workflow</h2>
        <ol class="list-decimal pl-5 space-y-1.5">
            <li>Sign in as a <strong>Counter Operator</strong> to open your <strong>Counter Queue Console</strong> (<code class="font-mono text-xs">/counter/queue</code>), which refreshes every 5 seconds.</li>
            <li>Click <strong>Open Counter</strong> to claim ownership of your assigned counter. Only one operator can own an open counter at a time.</li>
            <li>Click <strong>Call Next</strong> to claim the oldest <strong>WAITING</strong> token for today's <code class="font-mono text-xs">Asia/Dhaka</code> service date across your counter's eligible services (strictly FIFO by queue entry time).</li>
            <li>While serving a token, use:
                <ul class="list-disc pl-5 mt-1 space-y-1">
                    <li><strong>Recall:</strong> Re-triggers the TV display chime and voice announcement without changing queue timing.</li>
                    <li><strong>Complete:</strong> Marks the token <strong>COMPLETED</strong> and frees the counter.</li>
                    <li><strong>Complete &amp; Call Next:</strong> Atomically completes the current token and immediately claims the next waiting patient.</li>
                    <li><strong>Skip:</strong> Marks the patient <strong>SKIPPED</strong> (no-show) and frees the counter.</li>
                </ul>
            </li>
            <li>In <strong>Skipped Today (Eligible)</strong>, click <strong>Requeue</strong> to place a skipped patient back at the end of today's waiting queue (even if skipped by another eligible counter).</li>
            <li>Click <strong>Close Counter</strong> when finished (blocked while a token is actively <em>CALLED</em>).</li>
        </ol>
    </section>

    {{-- Token Status Lifecycle Diagram --}}
    <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/70 p-4 space-y-2">
        <div class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Token Status Lifecycle</div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
            <span class="px-3 py-1 rounded-lg bg-amber-100 text-amber-900">WAITING</span>
            <span>&rarr;</span>
            <span class="px-3 py-1 rounded-lg bg-[#E2F5F1] text-[#00534C]">CALLED</span>
            <span>&rarr;</span>
            <span class="px-3 py-1 rounded-lg bg-emerald-100 text-emerald-900">COMPLETED</span>
            <span class="text-[#64748B] font-normal mx-1">|</span>
            <span class="px-3 py-1 rounded-lg bg-[#E2F5F1] text-[#00534C]">CALLED</span>
            <span>&rarr;</span>
            <span class="px-3 py-1 rounded-lg bg-slate-200 text-slate-800">SKIPPED</span>
            <span>&rarr; (Requeue) &rarr;</span>
            <span class="px-3 py-1 rounded-lg bg-amber-100 text-amber-900">WAITING</span>
        </div>
    </div>

    <div class="rounded-xl border border-teal-200 bg-[#E2F5F1]/60 p-4 text-xs text-[#00534C]">
        <strong>Interrupted Session Recovery:</strong> If your browser reloads or closes while serving a token, simply sign back in—your open counter and current <em>CALLED</em> token remain preserved automatically.
    </div>
</div>
