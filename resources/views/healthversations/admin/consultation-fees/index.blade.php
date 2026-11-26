@extends('healthversations.admin.layout.adminlayout')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-800">Consultation Fees</h1>
        <p class="text-sm text-gray-500 mt-1">
            Set the price, length and wording of each consultation type. Changes show on the
            <a href="{{ route('consultations.create') }}" target="_blank" class="text-primary-600 underline">booking page</a>
            straight away. Existing bookings keep the price they were booked at.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-medium mb-1">Nothing was saved. Please fix:</p>
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.consultation-fees.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            @foreach ($fees as $type => $fee)
                @php $isPhysical = $fee->isPhysical(); @endphp
                <div class="bg-white rounded-lg shadow p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <div>
                            <span class="text-xs uppercase tracking-wide text-gray-400">{{ $isPhysical ? 'In person' : 'Online / video call' }}</span>
                            <h2 class="text-lg font-semibold text-gray-800">{{ $fee->label }}</h2>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input type="hidden" name="fees[{{ $type }}][is_active]" value="0">
                            <input type="checkbox" name="fees[{{ $type }}][is_active]" value="1"
                                   {{ old("fees.$type.is_active", $fee->is_active) ? 'checked' : '' }}
                                   class="h-4 w-4 rounded border-gray-300 text-primary-600">
                            Show on booking page
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div class="md:col-span-6">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Name shown to clients</label>
                            <input type="text" name="fees[{{ $type }}][label]" required maxlength="120"
                                   value="{{ old("fees.$type.label", $fee->label) }}"
                                   class="w-full p-2 border border-gray-300 rounded-md focus:ring-primary-500 focus:border-primary-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Length (minutes)</label>
                            <input type="number" name="fees[{{ $type }}][duration_minutes]" required min="15" max="480" step="5"
                                   value="{{ old("fees.$type.duration_minutes", $fee->duration_minutes) }}"
                                   class="w-full p-2 border border-gray-300 rounded-md focus:ring-primary-500 focus:border-primary-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Price (KSh)</label>
                            <input type="number" name="fees[{{ $type }}][price_kes]" required min="1" step="1"
                                   value="{{ old("fees.$type.price_kes", (int) $fee->price_kes) }}"
                                   class="w-full p-2 border border-gray-300 rounded-md focus:ring-primary-500 focus:border-primary-500">
                        </div>
                        <div class="md:col-span-2">
                            @if ($isPhysical)
                                <label class="block text-sm font-medium text-gray-400 mb-1">Price (USD)</label>
                                <p class="p-2 text-sm text-gray-400">Kenya only</p>
                            @else
                                <label class="block text-sm font-medium text-gray-700 mb-1">Price outside Kenya (USD)</label>
                                <input type="number" name="fees[{{ $type }}][price_usd]" min="1" step="0.01"
                                       value="{{ old("fees.$type.price_usd", $fee->price_usd) }}"
                                       class="w-full p-2 border border-gray-300 rounded-md focus:ring-primary-500 focus:border-primary-500">
                            @endif
                        </div>
                        <div class="md:col-span-10">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea name="fees[{{ $type }}][description]" rows="2" maxlength="1000"
                                      class="w-full p-2 border border-gray-300 rounded-md focus:ring-primary-500 focus:border-primary-500">{{ old("fees.$type.description", $fee->description) }}</textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Order on page</label>
                            <input type="number" name="fees[{{ $type }}][sort_order]" min="0"
                                   value="{{ old("fees.$type.sort_order", $fee->sort_order) }}"
                                   class="w-full p-2 border border-gray-300 rounded-md focus:ring-primary-500 focus:border-primary-500">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <p class="text-xs text-gray-500 mt-4">
            Clients outside Kenya pay the USD price by card. M-Pesa charges the KSh price.
            If a USD price is left empty, it is worked out from the KSh price at {{ $usdRate }} KSh to the dollar.
        </p>

        <div class="mt-6 flex justify-end">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white px-6 py-2 rounded-lg">
                Save fees
            </button>
        </div>
    </form>
</div>
@endsection
