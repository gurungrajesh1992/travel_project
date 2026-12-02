<x-admin-layout title="Notifications">
    <div class="flex justify-end mb-4">
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
            @csrf
            @method('PATCH')
            <button class="text-sm text-primary hover:underline">Mark all as read</button>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm divide-y divide-gray-100">
        @forelse ($notifications as $n)
            <a href="{{ route('admin.notifications.open', $n->id) }}"
               class="flex items-start gap-3 px-4 py-3 hover:bg-gray-50 {{ $n->read_at ? '' : 'bg-primary/5' }}">
                <span class="mt-1.5 h-2 w-2 rounded-full shrink-0 {{ $n->read_at ? 'bg-transparent' : 'bg-primary' }}"></span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-gray-900">{{ $n->title }}</p>
                    <p class="text-sm text-gray-600">{{ $n->body }}</p>
                </div>
                <span class="text-xs text-gray-400 whitespace-nowrap">{{ $n->created_at?->diffForHumans() }}</span>
            </a>
        @empty
            <p class="px-4 py-8 text-center text-sm text-gray-500">No notifications yet.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
</x-admin-layout>
