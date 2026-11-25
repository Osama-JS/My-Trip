FLYVIO - FLIGHT BOOKING CONFIRMATION
====================================

Dear Customer,

Your electronic flight booking has been confirmed successfully.

BOOKING DETAILS:
----------------
Booking Reference: #{{ $booking->booking_reference ?: $booking->id }}
@if($booking->pnr_code)
Airline PNR: {{ $booking->pnr_code }}
@endif
@if($booking->airline_name)
Airline: {{ $booking->airline_name }}
@endif
@if($booking->flightBooking)
Route: {{ $booking->flightBooking->origin }} to {{ $booking->flightBooking->destination }}
@endif
@if($booking->departure_date)
Departure Date: {{ \Carbon\Carbon::parse($booking->departure_date)->format('D, d M Y') }}
@endif
@if($booking->return_date)
Return Date: {{ \Carbon\Carbon::parse($booking->return_date)->format('D, d M Y') }}
@endif
Total Amount Paid: {{ number_format((float)($booking->total_amount ?? 0), 2) }} {{ $booking->currency ?? 'SAR' }}

PASSENGERS & E-TICKETS:
-----------------------
@if($booking->passengers && $booking->passengers->count() > 0)
@foreach($booking->passengers as $index => $p)
@php
    $ticketNo = $p->e_ticket_no ?: ($booking->ticket_numbers[$index] ?? ($booking->ticket_numbers[0] ?? 'Confirmed'));
@endphp
{{ $loop->iteration }}. {{ $p->title ? $p->title . ' ' : '' }}{{ $p->first_name }} {{ $p->last_name }} ({{ $p->passenger_type ?: 'Adult' }}) - Ticket: {{ $ticketNo }}
@endforeach
@endif

E-TICKET / VOUCHER ATTACHMENT:
------------------------------
Your official Electronic Flight Ticket / Voucher is attached to this email as a PDF document. Please print or present this document along with your valid passport at the airport check-in counter.

View your booking online:
{{ route('customer.bookings.show', ['id' => $booking->id, 'type' => 'flight']) }}

Thank you for choosing FlyVio.
FlyVio Travel Services
{{ url('/') }}
