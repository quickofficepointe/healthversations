<?php

namespace App\Http\Controllers;

use App\Models\CoachingPackages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CoachingpackagesController extends Controller
{
    public function index()
    {
        $packages = CoachingPackages::with('features')
            ->orderBy('sort_order')
            ->paginate(20);

        return view('healthversations.admin.coaching.index', compact('packages'));
    }

    private function rules(): array
    {
        return [
            'package_name' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:60',
            'duration' => 'required|string|max:255',
            'duration_note' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:1000',
            'features_heading' => 'nullable|string|max:120',
            'badge' => 'nullable|string|max:40',
            'inclusions' => 'nullable|string|max:2000',
            'payment_note' => 'nullable|string|max:120',
            'price_kes' => 'required|numeric|min:0',
            'price_usd' => 'nullable|numeric|min:0',
            'button_text' => 'required|string|max:50',
            'button_link' => 'nullable|url',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'features' => 'required|array|min:1',
            'features.*' => 'nullable|string|max:255',
        ];
    }

    private function packageData(array $validated, Request $request): array
    {
        return [
            'package_name' => $validated['package_name'],
            'subtitle' => $validated['subtitle'] ?? '',
            'duration' => $validated['duration'],
            'duration_note' => $validated['duration_note'] ?? null,
            'description' => $validated['description'] ?? null,
            'features_heading' => $validated['features_heading'] ?? null,
            'badge' => $validated['badge'] ?? null,
            'inclusions' => $validated['inclusions'] ?? null,
            'payment_note' => $validated['payment_note'] ?? null,
            'price_kes' => $validated['price_kes'],
            'price_usd' => $validated['price_usd'] ?? 0,
            'button_text' => $validated['button_text'],
            'button_link' => $validated['button_link'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function syncFeatures(CoachingPackages $package, array $features): void
    {
        $package->features()->delete();

        foreach (array_values(array_filter(array_map('trim', $features))) as $i => $feature) {
            $package->features()->create(['feature' => $feature, 'sort_order' => $i]);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $data = $this->packageData($validated, $request) + [
            'bg_color' => '#93C754',
            'sort_order' => (int) CoachingPackages::max('sort_order') + 1,
        ];

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('package_images', 'public');
        }

        $package = CoachingPackages::create($data);
        $this->syncFeatures($package, $validated['features']);

        return redirect()->route('admin.coaching-packages.index')
            ->with('success', 'Package created successfully!');
    }

    public function update(Request $request, CoachingPackages $coachingPackage)
    {
        $validated = $request->validate($this->rules());

        $data = $this->packageData($validated, $request);

        if ($request->hasFile('image')) {
            if ($coachingPackage->image) {
                Storage::disk('public')->delete($coachingPackage->image);
            }
            $data['image'] = $request->file('image')->store('package_images', 'public');
        }

        $coachingPackage->update($data);
        $this->syncFeatures($coachingPackage, $validated['features']);

        return redirect()->route('admin.coaching-packages.index')
            ->with('success', 'Package updated successfully!');
    }

    public function destroy(CoachingPackages $coachingPackage)
    {
        if ($coachingPackage->image) {
            Storage::disk('public')->delete($coachingPackage->image);
        }

        $coachingPackage->features()->delete();
        $coachingPackage->delete();

        return redirect()->route('admin.coaching-packages.index')
            ->with('success', 'Package deleted successfully!');
    }

    public function updateOrder(Request $request)
    {
        // Accepts [id, id, ...] or [{id, position}, ...]
        foreach ((array) $request->input('order', []) as $i => $item) {
            $id = is_array($item) ? ($item['id'] ?? null) : $item;
            $position = is_array($item) ? ($item['position'] ?? $i + 1) : $i + 1;

            if ($id) {
                CoachingPackages::where('id', $id)->update(['sort_order' => (int) $position]);
            }
        }

        return response()->json(['success' => true]);
    }
}
