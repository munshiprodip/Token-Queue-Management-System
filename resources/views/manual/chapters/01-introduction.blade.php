<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold text-[#0F172A]">1. Purpose of the Application</h2>
        <p>
            The Token &amp; Queue Management System organizes patient waiting lines across Outpatient (OPD), Inpatient (IPD), and Diagnostic/Imaging areas. Patients receive a numbered paper token at a touch-screen kiosk and wait until their token is called on the lobby television display.
        </p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold text-[#0F172A]">2. Operational Architecture</h2>
        <ul class="list-disc pl-5 space-y-1.5 text-[#0F172A]">
            <li><strong>Self-Service Kiosks (<code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/kiosk/{slug}</code>):</strong> Login-free touch-screen stations on the hospital LAN where patients tap a service and receive an automatically printed 80 mm thermal token.</li>
            <li><strong>Counter Console (<code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/counter/queue</code>):</strong> Authenticated workspace for Counter Operators to call, recall, complete, skip, and requeue tokens in FIFO order.</li>
            <li><strong>Live Queue Display (<code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/display?counters=...</code>):</strong> Read-only LAN television screen showing current tokens, spoken voice announcements, and optional promotional media.</li>
            <li><strong>Admin Console (<code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/admin/*</code>):</strong> Central management for masters, users, branding, print layout, voice, advertisements, reports, and resets.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold text-[#0F172A]">3. Roles &amp; Responsibilities</h2>
        <div class="overflow-x-auto rounded-xl border border-[#DCE5EC]">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-xs">
                <thead class="bg-[#EFF3F8] text-[#64748B]">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-semibold uppercase">Role</th>
                        <th class="px-4 py-2.5 text-left font-semibold uppercase">Primary Responsibilities</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    <tr>
                        <td class="px-4 py-3 font-bold">Administrator</td>
                        <td class="px-4 py-3 text-[#64748B]">Master setup, user accounts, system settings, reports, recovery of stranded/prior-day tokens, and service-wise resets.</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-bold">Counter Operator</td>
                        <td class="px-4 py-3 text-[#64748B]">Opening/closing their assigned counter and serving waiting patients for their counter's mapped services.</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-bold">Self-Service Kiosk</td>
                        <td class="px-4 py-3 text-[#64748B]">Physical issuing station (configured under Token Issuers) operating login-free on the hospital LAN.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <div class="rounded-xl border border-teal-200 bg-[#E2F5F1]/60 p-4 text-xs text-[#00534C]">
        <strong>Key Concept — Central Service Queue:</strong> Every service maintains one shared daily sequence per <em>Token Service Date</em>. Even if two kiosks issue Registration (REG) tokens, they share <code class="font-mono">REG-001</code>, <code class="font-mono">REG-002</code>, <code class="font-mono">REG-003</code> cleanly without duplicates.
    </div>
</div>
