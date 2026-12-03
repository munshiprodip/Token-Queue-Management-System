<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Supported Roles</h2>
        <p>The system supports strictly two staff roles under <strong>Master Setup → Users</strong>:</p>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Administrator:</strong> Full access to Master Setup, Settings, Reports, Recovery, and Reset. No counter assignment is required.</li>
            <li><strong>Counter Operator:</strong> Access to their assigned Counter Queue Console and User Manual. Requires an active <strong>Assigned Service Counter</strong>.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Creating &amp; Editing Users</h2>
        <ol class="list-decimal pl-5 space-y-1">
            <li>Click <strong>Add User</strong> (or <strong>Edit</strong> on an existing row) to open the slide-over drawer.</li>
            <li>Enter <strong>Full Name</strong> and lowercase <strong>Username</strong> (letters, numbers, dots, underscores, hyphens).</li>
            <li>Enter a <strong>Password</strong> (minimum 8 characters; optional when editing to leave the current password unchanged).</li>
            <li>Select <strong>Role</strong>. When <strong>Counter Operator</strong> is selected, choose an active <strong>Assigned Service Counter</strong>. Switching to Administrator automatically clears the counter assignment.</li>
            <li>Set <strong>Active Account</strong> and click <strong>Create User</strong> or <strong>Update User</strong>.</li>
        </ol>
    </section>

    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950">
        <strong>Deactivation Guard:</strong> You cannot deactivate your own Administrator account or deactivate a Counter Operator who currently owns an open counter.
    </div>
</div>
