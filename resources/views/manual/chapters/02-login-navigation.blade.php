<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Signing In</h2>
        <p>Staff members sign in at <code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/login</code> using their assigned <strong>Username</strong> and <strong>Password</strong>. Public self-registration is disabled; only an Administrator can create staff accounts.</p>
        <ol class="list-decimal pl-5 space-y-1">
            <li>Open the login page in your browser.</li>
            <li>Enter your lowercase <strong>Username</strong> and <strong>Password</strong>.</li>
            <li>Click <strong>Sign In</strong>. Administrators are directed to the <strong>Dashboard</strong>; Counter Operators are directed to the <strong>Counter Queue Console</strong>.</li>
        </ol>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Admin Panel Navigation &amp; Collapsible Sidebar</h2>
        <ul class="list-disc pl-5 space-y-1.5">
            <li><strong>Sidebar Toggle:</strong> Click the menu button (<code class="font-mono text-xs">&#9776;</code>) in the top-left header to collapse the desktop sidebar from <code class="font-mono text-xs">260px</code> to icon-only <code class="font-mono text-xs">72px</code> mode. Your preference is saved automatically in your browser.</li>
            <li><strong>Tooltips:</strong> When collapsed, hover or focus on any icon to view the menu item name.</li>
            <li><strong>Menu Groups:</strong> <em>Master Setup</em>, <em>Reports &amp; Recovery</em>, <em>Settings</em>, and <em>Help &amp; Support</em> expand and collapse independently. The group containing your active page opens automatically.</li>
            <li><strong>Mobile Drawer:</strong> On tablets and phones, the toggle button opens the navigation drawer over the screen.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">3. Account Menu, Password Change &amp; Sign Out</h2>
        <p>Click your name/initials in the top-right header to open the Account menu:</p>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Change Password:</strong> Opens <code class="font-mono text-xs bg-[#EFF3F8] px-1.5 py-0.5 rounded">/profile/password</code> so you can update your own password at any time.</li>
            <li><strong>Sign Out:</strong> Ends your session safely. For Counter Operators, signing out automatically closes your open counter if no token is currently <em>CALLED</em>.</li>
        </ul>
    </section>

    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950">
        <strong>Security Note:</strong> Five failed login attempts from the same IP and username temporarily rate-limit login for 60 seconds. Deactivated accounts are immediately signed out.
    </div>
</div>
