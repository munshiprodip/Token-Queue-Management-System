<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Purpose &amp; Where to Find It</h2>
        <p><strong>Services</strong> (<strong>Master Setup → Services</strong>) represent the individual patient queues—such as <em>Registration</em> (<code class="font-mono text-xs">REG</code>), <em>OPD Billing</em> (<code class="font-mono text-xs">OPD</code>), <em>Ultrasound</em> (<code class="font-mono text-xs">USG</code>), <em>ECG</em> (<code class="font-mono text-xs">ECG</code>), or <em>Endoscopy</em> (<code class="font-mono text-xs">END</code>).</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Configuration Fields</h2>
        <div class="overflow-x-auto rounded-xl border border-[#DCE5EC]">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-xs">
                <thead class="bg-[#EFF3F8] text-[#64748B]">
                    <tr><th class="px-4 py-2.5 text-left font-semibold uppercase">Field</th><th class="px-4 py-2.5 text-left font-semibold uppercase">Description</th></tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    <tr><td class="px-4 py-2.5 font-bold">Category</td><td class="px-4 py-2.5 text-[#64748B]">Parent department (required).</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Service Name</td><td class="px-4 py-2.5 text-[#64748B]">Unique within the selected category (e.g., Ultrasound, ECG).</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Token Prefix</td><td class="px-4 py-2.5 text-[#64748B]">1–8 uppercase letters/digits (e.g., <code class="font-mono">REG</code>, <code class="font-mono">USG</code>, <code class="font-mono">XR</code>). Globally unique and <strong>locked once any token is issued</strong>.</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Display Order</td><td class="px-4 py-2.5 text-[#64748B]">Controls card ordering on self-service kiosks.</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Service Icon</td><td class="px-4 py-2.5 text-[#64748B]">Searchable offline medical icon shown on the kiosk card (falls back to a generic medical cross if left unset).</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Active Service</td><td class="px-4 py-2.5 text-[#64748B]">Must be active for kiosks to display or issue tokens.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">3. Prerequisites &amp; Numbering Behavior</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li>For a service to be issuable at a kiosk, it must be mapped to at least one <strong>Token Issuer</strong> AND at least one active <strong>Service Counter</strong>.</li>
            <li>Tokens are numbered per service per Token Service Date starting at <code class="font-mono text-xs">PREFIX-001</code> (minimum 3 digits; <code class="font-mono text-xs">1000</code> renders as <code class="font-mono text-xs">PREFIX-1000</code> without truncation).</li>
            <li>Cancelled or skipped token numbers are never reused.</li>
        </ul>
    </section>
</div>
