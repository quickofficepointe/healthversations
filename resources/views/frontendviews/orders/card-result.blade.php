@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto py-12 px-4">
    <div class="bg-white rounded-lg shadow-md p-8 text-center">
        @if($state === 'success')
            <i class="fas fa-check-circle text-6xl text-green-500"></i>
            <h1 class="text-2xl font-bold text-gray-800 mt-6">Payment Successful</h1>
            <p class="text-gray-600 mt-2">
                @if(!empty($isConsultation))
                    Thank you! Your consultation is confirmed. Our team will contact you within 24 hours.
                @else
                    Thank you! We have received your payment and will contact you shortly.
                @endif
            </p>
            <p class="text-gray-500 text-sm mt-1">A confirmation email is on its way to you.</p>
        @elseif($state === 'review')
            <i class="fas fa-hourglass-half text-6xl text-yellow-500"></i>
            <h1 class="text-2xl font-bold text-gray-800 mt-6">We're Confirming Your Payment</h1>
            <p class="text-gray-600 mt-2">Thank you. Our team is checking your card payment and will contact you shortly to confirm.</p>
        @else
            <i class="fas fa-check-circle text-6xl text-green-500"></i>
            <h1 class="text-2xl font-bold text-gray-800 mt-6">Thank You</h1>
            <p class="text-gray-600 mt-2">If you have completed your payment, you will receive a confirmation email shortly.</p>
        @endif

        @if(in_array($state, ['success', 'review']))
            <div class="mt-8 bg-gray-50 rounded-lg p-6 text-left grid grid-cols-1 sm:grid-cols-2 gap-4">
                @if(!empty($reference))
                    <div>
                        <p class="text-sm text-gray-500">Order Number</p>
                        <p class="font-semibold text-gray-800 break-all">{{ $reference }}</p>
                    </div>
                @endif
                <div>
                    <p class="text-sm text-gray-500">Amount</p>
                    <p class="font-semibold text-gray-800">{{ $amount }}</p>
                </div>
                @if(!empty($transaction))
                    <div>
                        <p class="text-sm text-gray-500">Card Transaction Ref</p>
                        <p class="font-semibold text-gray-800 break-all">{{ $transaction }}</p>
                    </div>
                @endif
                <div>
                    <p class="text-sm text-gray-500">Payment Method</p>
                    <p class="font-semibold text-gray-800">Card</p>
                </div>
            </div>
        @endif

        <p class="text-sm text-gray-500 mt-8">Questions? Email us at <a href="mailto:sales@healthversation.com" class="text-green-700 underline">sales@healthversation.com</a></p>

        <div class="mt-6 flex flex-col sm:flex-row justify-center gap-3">
            @auth
                <a href="{{ route('user.orders') }}" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">View My Orders</a>
            @endauth
            <a href="{{ route('home') }}" class="px-6 py-2 bg-gray-100 text-gray-700 rounded hover:bg-gray-200">Back to Home</a>
        </div>
    </div>
</div>
@endsection
