<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use App\Models\ConsultationFee;
use Illuminate\Http\Request;

class ConsultationFeeController extends Controller
{
    public function index()
    {
        return view('healthversations.admin.consultation-fees.index', [
            'fees' => ConsultationFee::allKeyed(),
            'usdRate' => Consultation::USD_TO_KES,
        ]);
    }

    public function update(Request $request)
    {
        $types = array_keys(ConsultationFee::DEFAULTS);

        $validated = $request->validate([
            'fees' => 'required|array',
            'fees.*.label' => 'required|string|max:120',
            'fees.*.description' => 'nullable|string|max:1000',
            'fees.*.duration_minutes' => 'required|integer|min:15|max:480',
            'fees.*.price_kes' => 'required|numeric|min:1',
            'fees.*.price_usd' => 'nullable|numeric|min:1',
            'fees.*.sort_order' => 'nullable|integer|min:0',
        ], [], [
            'fees.*.label' => 'name',
            'fees.*.duration_minutes' => 'duration',
            'fees.*.price_kes' => 'KSh price',
            'fees.*.price_usd' => 'USD price',
        ]);

        $active = 0;
        foreach ($validated['fees'] as $type => $data) {
            if (!in_array($type, $types, true)) {
                continue;
            }

            $isActive = $request->boolean("fees.$type.is_active");
            $active += $isActive ? 1 : 0;

            ConsultationFee::updateOrCreate(['type' => $type], [
                'label' => $data['label'],
                'description' => $data['description'] ?? null,
                'duration_minutes' => $data['duration_minutes'],
                'price_kes' => $data['price_kes'],
                'price_usd' => $type === Consultation::TYPE_PHYSICAL ? null : ($data['price_usd'] ?? null),
                'is_active' => $isActive,
                'sort_order' => $data['sort_order'] ?? ConsultationFee::DEFAULTS[$type]['sort_order'],
            ]);
        }

        if ($active === 0) {
            ConsultationFee::where('type', Consultation::TYPE_INITIAL)->update(['is_active' => true]);

            return back()->with('error', 'At least one consultation type must stay bookable, so Online Initial Consultation was kept on. Other changes were saved.');
        }

        return back()->with('success', 'Consultation fees saved. The booking page now shows the new prices.');
    }
}
