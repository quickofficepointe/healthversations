<?php

namespace App\Http\Controllers;

use App\Models\CoachingApplication;
use App\Models\CoachingPackages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class CoachingApplicationController extends Controller
{
    protected string $salesEmail = 'sales@healthversation.com';

    /**
     * Public page listing the coaching packages, with the application form.
     */
    public function packages()
    {
        return view('frontendviews.coaching.index', [
            'coachingPackages' => CoachingPackages::with('features')->active()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'coaching_package_id' => ['required', Rule::exists('coaching_packages', 'id')->where('is_active', true)],
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|max:30',
            'country' => 'nullable|string|max:100',
            'goals' => 'required|string|max:2000',
            'preferred_contact' => ['required', Rule::in(array_keys(CoachingApplication::CONTACT_METHODS))],
            'website' => 'nullable|max:0', // honeypot, left empty by people
        ], [
            'coaching_package_id.required' => 'Please choose a coaching package.',
            'goals.required' => 'Please tell us a little about your goals.',
        ]);

        $package = CoachingPackages::findOrFail($validated['coaching_package_id']);

        $application = CoachingApplication::create([
            'coaching_package_id' => $package->id,
            'package_name' => $package->package_name,
            'package_price_kes' => $package->price_kes,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'country' => $validated['country'] ?? null,
            'goals' => $validated['goals'],
            'preferred_contact' => $validated['preferred_contact'],
            'status' => 'new',
        ]);

        $this->sendEmails($application);

        $message = "Thank you, {$application->name}! Your application for the {$package->package_name} Programme has been received. We'll contact you within 2 working days.";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    private function sendEmails(CoachingApplication $application): void
    {
        $price = 'KSh ' . number_format($application->package_price_kes);
        $contact = CoachingApplication::CONTACT_METHODS[$application->preferred_contact] ?? $application->preferred_contact;

        try {
            Mail::raw("Dear {$application->name},

Thank you for applying for the {$application->package_name} Programme ({$price}) with Health Versations.

We have received your application and will contact you by {$contact} within 2 working days to talk through your goals and next steps.

Your goals:
{$application->goals}

Warm regards,
Beatrice
Health Versations
www.healthversation.com", function ($message) use ($application) {
                $message->to($application->email)
                    ->subject("Your {$application->package_name} Programme application - Health Versations");
            });

            Mail::raw("NEW COACHING APPLICATION
==========================================

Package: {$application->package_name} Programme ({$price})

Name: {$application->name}
Email: {$application->email}
Phone: {$application->phone}
Country: " . ($application->country ?: '-') . "
Preferred contact: {$contact}

GOALS:
{$application->goals}

View all applications: " . route('admin.coaching-applications.index'), function ($message) use ($application) {
                $message->to($this->salesEmail)
                    ->replyTo($application->email, $application->name)
                    ->subject("New coaching application: {$application->package_name} - {$application->name}");
            });
        } catch (\Throwable $e) {
            // The application is saved and visible in admin even if email fails
            Log::error('Coaching application email failed', ['id' => $application->id, 'error' => $e->getMessage()]);
        }
    }

    // ==================== ADMIN ====================

    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $applications = CoachingApplication::with('package')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = CoachingApplication::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('healthversations.admin.coaching.applications', compact('applications', 'status', 'counts'));
    }

    public function update(Request $request, CoachingApplication $coachingApplication)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(CoachingApplication::STATUSES))],
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $coachingApplication->update($validated);

        return back()->with('success', "Application from {$coachingApplication->name} updated.");
    }

    public function destroy(CoachingApplication $coachingApplication)
    {
        $coachingApplication->delete();

        return back()->with('success', 'Application deleted.');
    }
}
