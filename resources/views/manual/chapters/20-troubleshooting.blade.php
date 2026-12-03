<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <div class="space-y-3">
        @foreach([
            ['q' => 'Unable to log in', 'a' => 'Verify your username (lowercase) and password. After 5 failed attempts, wait 60 seconds. If your account was deactivated, contact an Administrator.'],
            ['q' => 'Service not appearing on kiosk', 'a' => 'Check that the Service Category, Service, Token Issuer, and at least one mapped Service Counter are all Active, and that the service is checked under the Token Issuer\'s Service Assignment.'],
            ['q' => 'Kiosk shows "Token Issuing Closed"', 'a' => 'The current Asia/Dhaka server time is outside the Token Issuer\'s configured Working Start/End Time. Enable 24 Hours Open or adjust working hours under Master Setup → Token Issuers.'],
            ['q' => 'Incorrect Token Service Date on kiosk', 'a' => 'Check the Token Issuer\'s Cutoff Time (default 06:00 AM). Tokens issued at or after cutoff receive tomorrow\'s service date.'],
            ['q' => 'Print preview appears or token does not print silently', 'a' => 'Confirm Chrome was launched from the dedicated --kiosk --kiosk-printing shortcut, the thermal printer is the Windows default printer, and "Let Windows manage my default printer" is OFF.'],
            ['q' => 'Excessive blank thermal paper', 'a' => 'Check Paper Width (80 mm), Printable Content Width (72 mm), and Top/Bottom margins in Settings → Token Print Settings, plus the Windows printer driver paper size (80mm x Receipt).'],
            ['q' => 'Bangla text not rendering properly on receipts', 'a' => 'Ensure Settings → Token Print Settings uses "Noto Sans Bengali" or "Hind Siliguri" (hosted locally in /fonts/fonts.css).'],
            ['q' => 'Unable to call next token / future token missing', 'a' => 'Only tokens whose Token Service Date equals today\'s Asia/Dhaka date and whose Service is mapped to your counter can be called. Advance-issued tokens for tomorrow appear tomorrow.'],
            ['q' => 'Queue display shows Offline or does not play voice', 'a' => 'Check LAN/server connectivity for Offline status. For voice, click the amber "Enable Sound" button once on the TV browser and verify Settings → Voice Announcement is enabled.'],
            ['q' => 'Advertisement image or video not playing', 'a' => 'Verify Advertisement Display is enabled in Settings → Display & Advertisement, the media item is Active, its Start/End dates include today, and its Counter Scope matches the display URL (or is set to All Displays).'],
        ] as $faq)
            <div class="rounded-xl border border-[#DCE5EC] bg-white p-4">
                <h3 class="text-sm font-bold text-[#0F172A]">{{ $faq['q'] }}</h3>
                <p class="mt-1 text-xs text-[#64748B] leading-relaxed">{{ $faq['a'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-xl border border-teal-200 bg-[#E2F5F1]/60 p-4 text-xs text-[#00534C]">
        <strong>When to Contact IT Support:</strong> Contact your Hospital Administrator for master setup, user access, or token recovery, and contact IT Support for Windows printer hardware, Chrome kiosk shortcuts, or LAN/server connectivity issues.
    </div>
</div>
