@php
    $unread = \App\Models\SiteNotification::query()
        ->where('notifiable_type', auth()->user()::class)
        ->where('notifiable_id', auth()->id())
        ->where('channel', 'in_app')
        ->unread()->count();
    $firebase = config('notifications.firebase');
@endphp

<a href="{{ route('admin.notifications.index') }}" class="relative text-gray-500 hover:text-gray-700"
   x-data="{ count: {{ $unread }} }"
   x-init="setInterval(() => fetch('{{ route('admin.notifications.unread-count') }}', { headers: { Accept: 'application/json' } }).then(r => r.ok ? r.json() : null).then(d => { if (d) count = d.count }).catch(() => {}), 30000)"
   title="Notifications">
    <span class="sr-only">Notifications</span>
    &#128276;
    <span x-cloak x-show="count > 0" x-text="count > 99 ? '99+' : count"
          class="absolute -top-2 -right-2 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-white text-[10px] leading-[1.1rem] text-center font-semibold"></span>
</a>

@if ($firebase['enabled'] && $firebase['vapid_key'] && $firebase['web']['apiKey'])
    <script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js"></script>
    <script>
        (async () => {
            try {
                if (!('serviceWorker' in navigator) || !('Notification' in window)) return;
                if (Notification.permission === 'denied') return;
                if (Notification.permission === 'default' && (await Notification.requestPermission()) !== 'granted') return;

                firebase.initializeApp(@json($firebase['web']));
                const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
                const token = await firebase.messaging().getToken({
                    vapidKey: @json($firebase['vapid_key']),
                    serviceWorkerRegistration: registration,
                });
                if (!token || localStorage.getItem('fcm_token') === token) return;

                await fetch('{{ route('admin.notifications.device-token') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ token }),
                });
                localStorage.setItem('fcm_token', token);
            } catch (e) { console.warn('Push registration skipped:', e); }
        })();
    </script>
@endif
