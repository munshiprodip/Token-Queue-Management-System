<div x-data="{
        toasts: [],
        add(type, message) {
            if (!message) return;
            const id = Date.now() + Math.random();
            this.toasts.push({ id, type, message });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
     }"
     x-on:notify.window="add($event.detail?.type || 'info', $event.detail?.message || '')"
     aria-live="polite"
     class="fixed bottom-4 right-4 z-[60] flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0">

    @if(session('status'))
        <div x-init="add('success', @js(session('status')))" class="hidden"></div>
    @endif
    @if(session('error'))
        <div x-init="add('error', @js(session('error')))" class="hidden"></div>
    @endif

    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition
             class="pointer-events-auto flex items-start gap-3 rounded-xl border px-4 py-3 shadow-lg bg-white"
             :class="{
                'border-emerald-200 text-emerald-900': toast.type === 'success',
                'border-rose-200 text-rose-900': toast.type === 'error',
                'border-amber-200 text-amber-900': toast.type === 'warning',
                'border-[#DCE5EC] text-[#0F172A]': toast.type === 'info'
             }">
            <span class="mt-0.5 w-2 h-2 rounded-full flex-shrink-0"
                  :class="{
                    'bg-[#16A34A]': toast.type === 'success',
                    'bg-[#DC2626]': toast.type === 'error',
                    'bg-[#D97706]': toast.type === 'warning',
                    'bg-[#00796B]': toast.type === 'info'
                  }"></span>
            <p class="text-sm font-medium flex-1" x-text="toast.message"></p>
            <button type="button" x-on:click="remove(toast.id)" aria-label="Dismiss notification"
                    class="text-[#64748B] hover:text-[#0F172A] cursor-pointer">
                <x-ui.nav-icon name="close" class="w-4 h-4" />
            </button>
        </div>
    </template>
</div>
