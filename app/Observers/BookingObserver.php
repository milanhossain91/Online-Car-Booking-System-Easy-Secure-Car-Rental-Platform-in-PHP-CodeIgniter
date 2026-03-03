<?php

namespace App\Observers;

use App\Mail\Booking\BookingCancelledMail;
use App\Mail\Booking\BookingCompletedMail;
use App\Mail\Booking\BookingConfirmedMail;
use App\Mail\Booking\BookingCreatedAdminMail;
use App\Mail\Booking\BookingCreatedGuestMail;
use App\Mail\Booking\BookingRejectedMail;
use App\Models\PropertyBooking;
use Illuminate\Support\Facades\Mail;

class BookingObserver
{
    /**
     * New booking created — always starts as pending.
     * Notify both guest and admin.
     */
    public function created(PropertyBooking $booking): void
    {
        $booking->loadMissing(['user', 'property', 'room', 'quotedCurrency']);

        // Notify guest
        Mail::to($booking->user->email)
            ->queue(new BookingCreatedGuestMail($booking));

        // Notify admin
        Mail::to(config('booking.admin_notification_email', config('mail.from.address')))
            ->queue(new BookingCreatedAdminMail($booking));
    }

    /**
     * Booking updated — watch for status changes and fire appropriate emails.
     */
    public function updated(PropertyBooking $booking): void
    {
        if (!$booking->wasChanged('status')) {
            return;
        }

        $booking->loadMissing(['user', 'property', 'room', 'quotedCurrency']);

        match ($booking->status) {
            PropertyBooking::STATUS_CONFIRMED => $this->onConfirmed($booking),
            PropertyBooking::STATUS_CANCELLED => $this->onCancelled($booking),
            PropertyBooking::STATUS_REJECTED  => $this->onRejected($booking),
            PropertyBooking::STATUS_COMPLETED => $this->onCompleted($booking),
            default                   => null,
        };
    }

    // ─── Status Handlers ──────────────────────────────────────────

    private function onConfirmed(PropertyBooking $booking): void
    {
        Mail::to($booking->user->email)
            ->queue(new BookingConfirmedMail($booking));
    }

    private function onCancelled(PropertyBooking $booking): void
    {
        Mail::to($booking->user->email)
            ->queue(new BookingCancelledMail($booking));
    }

    private function onRejected(PropertyBooking $booking): void
    {
        Mail::to($booking->user->email)
            ->queue(new BookingRejectedMail($booking));
    }

    private function onCompleted(PropertyBooking $booking): void
    {
        Mail::to($booking->user->email)
            ->queue(new BookingCompletedMail($booking));
    }
}
