<div class="space-y-5 text-sm text-[#0F172A] leading-relaxed">
    <section class="space-y-2">
        <h2 class="text-base font-bold">1. Purpose &amp; Display Configuration</h2>
        <p><strong>Settings → Display &amp; Advertisement</strong> lets Administrators show hospital awareness images and videos on a split-screen queue display without interrupting queue polling or voice calls.</p>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Enable Advertisement Display:</strong> Disabled by default until configured.</li>
            <li><strong>Advertisement Position &amp; Area %:</strong> Place ads on the <strong>Right</strong>, <strong>Left</strong>, or <strong>Bottom</strong> with <strong>25%–65%</strong> screen share.</li>
            <li><strong>Default Image Duration:</strong> Seconds (3–300, default 10s) when an image does not override duration.</li>
            <li><strong>Media Fit &amp; Transition:</strong> <em>Contain</em> (no crop) or <em>Cover</em> (fill); <em>Fade</em> or <em>None</em>.</li>
            <li><strong>Enable Video Audio:</strong> Muted by default. When enabled (and TV <em>Enable Sound</em> is active), video audio automatically mutes before every token announcement and resumes only after all queued announcements finish.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-bold">2. Media Playlist &amp; Scheduling</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li><strong>Supported Formats:</strong> Images (<code class="font-mono text-xs">JPG, JPEG, PNG, WebP</code> up to 10 MB) and Videos (<code class="font-mono text-xs">MP4, WebM</code> up to 100 MB).</li>
            <li><strong>Counter Scope:</strong> Leave unchecked for <em>All Displays</em>, or check specific counters so media appears only on displays covering those counters.</li>
            <li><strong>Optional Schedule:</strong> Set Start Date and/or End Date (<code class="font-mono text-xs">Asia/Dhaka</code>). Expired media is excluded automatically.</li>
            <li><strong>Automatic Fallback:</strong> If ads are disabled, no eligible media exists, or all media fails to load, the display automatically restores the full-width queue view.</li>
        </ul>
    </section>
</div>
