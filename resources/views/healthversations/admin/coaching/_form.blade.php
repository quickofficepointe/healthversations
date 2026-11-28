{{-- Shared fields for the add / edit coaching package modals. $package is null when adding. --}}
@php
    $p = $package;
    $sfx = $p ? $p->id : 'new';
    $input = 'mt-1 block w-full p-2 border border-gray-300 rounded-md focus:ring-primary-500 focus:border-primary-500';
    $features = $p ? $p->features->pluck('feature')->all() : [''];
    if (empty($features)) { $features = ['']; }
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
    <div>
        <label for="package_name_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Package name*</label>
        <input type="text" name="package_name" id="package_name_{{ $sfx }}" value="{{ $p->package_name ?? '' }}" required placeholder="e.g. Kickstart" class="{{ $input }}">
    </div>
    <div>
        <label for="subtitle_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Word under the name</label>
        <input type="text" name="subtitle" id="subtitle_{{ $sfx }}" value="{{ $p ? $p->subtitle : 'Programme' }}" placeholder="Programme" class="{{ $input }}">
    </div>
    <div>
        <label for="duration_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Duration*</label>
        <input type="text" name="duration" id="duration_{{ $sfx }}" value="{{ $p->duration ?? '' }}" required placeholder="e.g. 6 Months" class="{{ $input }}">
    </div>
    <div>
        <label for="duration_note_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Duration detail</label>
        <input type="text" name="duration_note" id="duration_note_{{ $sfx }}" value="{{ $p->duration_note ?? '' }}" placeholder="e.g. 24 weeks" class="{{ $input }}">
    </div>
    <div>
        <label for="price_kes_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Price (KSh)*</label>
        <input type="number" step="1" min="0" name="price_kes" id="price_kes_{{ $sfx }}" value="{{ $p ? (int) $p->price_kes : '' }}" required class="{{ $input }}">
    </div>
    <div>
        <label for="badge_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Highlight label</label>
        <input type="text" name="badge" id="badge_{{ $sfx }}" value="{{ $p->badge ?? '' }}" placeholder="e.g. Most Popular (leave empty for none)" class="{{ $input }}">
    </div>
    <div class="md:col-span-2">
        <label for="description_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Short description</label>
        <textarea name="description" id="description_{{ $sfx }}" rows="2" maxlength="1000" class="{{ $input }}">{{ $p->description ?? '' }}</textarea>
    </div>
    <div class="md:col-span-2">
        <label for="features_heading_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Heading above the list</label>
        <input type="text" name="features_heading" id="features_heading_{{ $sfx }}" value="{{ $p ? $p->features_heading : "What you'll achieve:" }}" placeholder="What you'll achieve:" class="{{ $input }}">
    </div>
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700">List items (ticks)*</label>
    <div id="features-container-{{ $sfx }}" class="space-y-2">
        @foreach($features as $index => $feature)
        <div class="flex items-center">
            <input type="text" name="features[]" value="{{ $feature }}" {{ $index === 0 ? 'required' : '' }} class="flex-1 p-2 border border-gray-300 rounded-md focus:ring-primary-500 focus:border-primary-500">
            @if($index > 0)
            <button type="button" class="ml-2 text-red-500 hover:text-red-700" onclick="removeFeature(this)" title="Remove"><i class="fas fa-trash"></i></button>
            @endif
        </div>
        @endforeach
    </div>
    <button type="button" onclick="addFeature('features-container-{{ $sfx }}')" class="mt-2 inline-flex items-center px-3 py-1 text-xs font-medium rounded shadow-sm text-white bg-primary-600 hover:bg-primary-700">
        Add item
    </button>
</div>

<div class="mb-4">
    <label for="inclusions_{{ $sfx }}" class="block text-sm font-medium text-gray-700">What's included (one per line)</label>
    <textarea name="inclusions" id="inclusions_{{ $sfx }}" rows="4" maxlength="2000" placeholder="Weekly 45-minute coaching calls&#10;Personalised meal plans&#10;WhatsApp support between sessions" class="{{ $input }}">{{ $p->inclusions ?? '' }}</textarea>
    <p class="mt-1 text-xs text-gray-500">Shown on the card under "What's included". Leave empty to hide.</p>
</div>

<div class="mb-4">
    <label for="payment_note_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Payment note (under the price)</label>
    <input type="text" name="payment_note" id="payment_note_{{ $sfx }}" maxlength="120" value="{{ $p->payment_note ?? '' }}" placeholder="Instalment plans available · M-Pesa or bank transfer" class="{{ $input }}">
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
    <div>
        <label for="button_text_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Button text*</label>
        <input type="text" name="button_text" id="button_text_{{ $sfx }}" value="{{ $p->button_text ?? 'Apply for Coaching' }}" required class="{{ $input }}">
    </div>
    <div>
        <label for="button_link_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Button link (optional)</label>
        <input type="url" name="button_link" id="button_link_{{ $sfx }}" value="{{ $p->button_link ?? '' }}" placeholder="Empty = our application form" class="{{ $input }}">
    </div>
    <div>
        <label for="price_usd_{{ $sfx }}" class="block text-sm font-medium text-gray-700">Price (USD, not shown on site)</label>
        <input type="number" step="0.01" min="0" name="price_usd" id="price_usd_{{ $sfx }}" value="{{ $p && $p->price_usd > 0 ? $p->price_usd : '' }}" class="{{ $input }}">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700">Image (optional, not shown in the new section)</label>
        <input type="file" name="image" accept="image/*" class="{{ $input }}">
    </div>
    <div class="flex items-center">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" id="is_active_{{ $sfx }}" value="1" {{ ($p ? $p->is_active : true) ? 'checked' : '' }} class="h-4 w-4 text-primary-600 border-gray-300 rounded">
        <label for="is_active_{{ $sfx }}" class="ml-2 block text-sm text-gray-700">Show on website</label>
    </div>
</div>
