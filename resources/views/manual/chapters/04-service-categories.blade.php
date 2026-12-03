<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Purpose &amp; Where to Find It</h2>
        <p><strong>Service Categories</strong> (<strong>Master Setup → Service Categories</strong>) group related hospital services into clear departments such as <em>OPD</em>, <em>IPD</em>, and <em>Imaging</em>.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Fields &amp; Configuration</h2>
        <div class="overflow-x-auto rounded-xl border border-[#DCE5EC]">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-xs">
                <thead class="bg-[#EFF3F8] text-[#64748B]">
                    <tr><th class="px-4 py-2.5 text-left font-semibold uppercase">Field</th><th class="px-4 py-2.5 text-left font-semibold uppercase">Description</th></tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    <tr><td class="px-4 py-2.5 font-bold">Category Name</td><td class="px-4 py-2.5 text-[#64748B]">Unique department name (e.g., OPD, IPD, Imaging). Required, up to 100 characters.</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Display Order</td><td class="px-4 py-2.5 text-[#64748B]">Numeric sort order (0–9999) controlling dropdown and report ordering.</td></tr>
                    <tr><td class="px-4 py-2.5 font-bold">Active Category</td><td class="px-4 py-2.5 text-[#64748B]">Toggle switch. Inactive categories make all child services unavailable for new token issuance.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">3. Step-by-Step Instructions</h2>
        <ol class="list-decimal pl-5 space-y-1">
            <li>Click <strong>Add Category</strong> in the top-right page header.</li>
            <li>Enter the <strong>Category Name</strong>, <strong>Display Order</strong>, and confirm <strong>Active Category</strong> is enabled.</li>
            <li>Click <strong>Create Category</strong>. To update an existing row, click <strong>Edit</strong> in the Actions column.</li>
        </ol>
    </section>

    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950">
        <strong>Deactivation Rule:</strong> The system blocks deactivating a category if any of its services currently have unresolved (WAITING, CALLED, or SKIPPED) tokens. Categories are never hard-deleted so historical reports remain intact.
    </div>
</div>
