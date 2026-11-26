@extends('healthversations.admin.layout.adminlayout')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Coaching Applications</h1>
            <p class="text-sm text-gray-500">People who clicked "Apply for Coaching". Each one is also emailed to sales@healthversation.com.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            @php $tabs = ['all' => 'All (' . $counts->sum() . ')'] + collect(App\Models\CoachingApplication::STATUSES)->map(fn ($label, $key) => $label . ' (' . ($counts[$key] ?? 0) . ')')->all(); @endphp
            @foreach($tabs as $key => $label)
                <a href="{{ route('admin.coaching-applications.index', ['status' => $key]) }}"
                   class="px-4 py-2 rounded-lg border {{ $status === $key ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    @if($applications->isEmpty())
        <div class="bg-white rounded-lg shadow p-10 text-center text-gray-500">No applications yet.</div>
    @else
        <div class="space-y-4">
            @foreach($applications as $application)
                <div class="bg-white rounded-lg shadow p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-lg font-semibold text-gray-900">{{ $application->name }}</h2>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $application->status_color }}">{{ $application->status_label }}</span>
                            </div>
                            <p class="text-sm text-gray-600 mt-1">
                                <span class="font-medium text-gray-800">{{ $application->package_name }} Programme</span>
                                @if($application->package_price_kes) · KSh {{ number_format($application->package_price_kes) }} @endif
                                · {{ $application->created_at->format('M j, Y g:i A') }}
                            </p>
                            <p class="text-sm text-gray-600 mt-1">
                                <a href="mailto:{{ $application->email }}" class="text-primary-600 hover:underline">{{ $application->email }}</a>
                                · <a href="tel:{{ $application->phone }}" class="text-primary-600 hover:underline">{{ $application->phone }}</a>
                                @php $wa = preg_replace('/\D/', '', $application->phone); if (str_starts_with($wa, '0')) { $wa = '254' . substr($wa, 1); } @endphp
                                · <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="text-green-600 hover:underline"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                                @if($application->country) · {{ $application->country }} @endif
                                · prefers {{ App\Models\CoachingApplication::CONTACT_METHODS[$application->preferred_contact] ?? $application->preferred_contact }}
                            </p>
                        </div>
                        <form action="{{ route('admin.coaching-applications.destroy', $application) }}" method="POST" onsubmit="return confirm('Delete this application?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm" title="Delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>

                    <div class="mt-3 rounded-md bg-gray-50 p-3 text-sm text-gray-700 whitespace-pre-line">{{ $application->goals }}</div>

                    <form action="{{ route('admin.coaching-applications.update', $application) }}" method="POST" class="mt-3 flex flex-col md:flex-row gap-3 md:items-end">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                            <select name="status" class="border border-gray-300 rounded-md p-2 text-sm">
                                @foreach(App\Models\CoachingApplication::STATUSES as $key => $label)
                                    <option value="{{ $key }}" {{ $application->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex-1">
                            <label class="block text-xs font-medium text-gray-500 mb-1">Private notes</label>
                            <input type="text" name="admin_notes" value="{{ $application->admin_notes }}" maxlength="2000" placeholder="e.g. Called on Monday, starting in January"
                                   class="w-full border border-gray-300 rounded-md p-2 text-sm">
                        </div>
                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-md text-sm">Save</button>
                    </form>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $applications->links() }}</div>
    @endif
</div>
@endsection
