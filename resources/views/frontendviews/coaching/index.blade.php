@extends('layouts.app')

@section('title', 'Personalised Nutrition & Lifestyle Coaching | Health Versations')
@section('meta_description', 'Coaching programmes for sustainable fat loss, better gut health and lifelong wellness: Kickstart (1 month), Transform (6 months) and Thrive (12 months). See prices and apply.')
@section('meta_keywords', 'nutrition coaching Kenya, gut health coach Nairobi, fat loss programme, lifestyle coaching, Health Versations coaching')
@section('canonical_url', route('coaching.index'))
@section('og_title', 'Personalised Nutrition & Lifestyle Coaching | Health Versations')
@section('og_description', 'More than a meal plan. A personalised approach to sustainable fat loss, better gut health and lifelong wellness.')

@section('content')
    @if($coachingPackages->isEmpty())
        <section class="py-24 text-center">
            <h1 class="text-3xl font-bold text-[#0A4040]">Coaching</h1>
            <p class="text-gray-600 mt-4">Our coaching programmes will be available soon. <a href="{{ route('contact.health') }}" class="text-[#52823C] underline">Talk to us</a> in the meantime.</p>
        </section>
    @else
        @include('frontendviews.coaching._section', ['coachingPackages' => $coachingPackages])
    @endif
@endsection
