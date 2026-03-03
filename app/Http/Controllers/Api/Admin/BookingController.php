<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PropertyBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingController extends Controller
{
    private function authorizeAdmin(): void
    {
        if (!auth()->user()->isAdmin()) {
            abort(response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403));
        }
    }

    // ─── GET /api/admin/bookings ──────────────────────────────────

    public function index(Request $request)
    {
        $this->authorizeAdmin();

        try {
            $request->validate([
                'per_page'       => ['sometimes', 'integer', 'min:1', 'max:100'],
                'status'         => ['sometimes', 'string', 'in:pending,confirmed,completed,cancelled,rejected'],
                'payment_status' => ['sometimes', 'string', 'in:pending,paid,cancelled'],
                'property_id'    => ['sometimes', 'integer', 'exists:properties,id'],
                'room_id'        => ['sometimes', 'integer', 'exists:property_room_types,id'],
                'check_in_from'  => ['sometimes', 'date'],
                'check_in_to'    => ['sometimes', 'date', 'after_or_equal:check_in_from'],
                'search'         => ['sometimes', 'nullable', 'string', 'max:255'],
                'sort_by'        => ['sometimes', 'string', 'in:id,check_in,check_out,created_at,base_total_price'],
                'sort_dir'       => ['sometimes', 'string', 'in:asc,desc'],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'error', 'errors' => $e->errors()], 422);
        }

        $bookings = PropertyBooking::with(['property', 'room', 'user', 'quotedCurrency'])
            ->when($request->status,         fn($q) => $q->where('status', $request->status))
            ->when($request->payment_status, fn($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->property_id,    fn($q) => $q->forProperty($request->property_id))
            ->when($request->room_id,        fn($q) => $q->forRoom($request->room_id))
            ->when($request->check_in_from,  fn($q) => $q->whereDate('check_in', '>=', $request->check_in_from))
            ->when($request->check_in_to,    fn($q) => $q->whereDate('check_in', '<=', $request->check_in_to))
            ->when($request->search, fn($q) => $q->whereHas('user', fn($u) =>
                $u->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
            ))
            ->orderBy($request->input('sort_by', 'created_at'), $request->input('sort_dir', 'desc'))
            ->paginate($request->integer('per_page', 15));

        return response()->json($bookings);
    }

    // ─── GET /api/admin/bookings/{id} ────────────────────────────

    public function show(int $id)
    {
        $this->authorizeAdmin();

        $booking = PropertyBooking::with([
            'property', 'room', 'user',
            'baseCurrency', 'quotedCurrency',
            'confirmedBy', 'cancelledBy', 'rejectedBy', 'completedBy',
        ])->find($id);

        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $booking]);
    }

    // ─── PATCH /api/admin/bookings/{id}/confirm ───────────────────

    public function confirm(int $id)
    {
        $this->authorizeAdmin();

        $booking = PropertyBooking::find($id);
        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        if (!$booking->isPending()) {
            return response()->json(['status' => 'error', 'message' => 'Only pending bookings can be confirmed.'], 422);
        }

        DB::beginTransaction();
        try {
            $booking->update([
                'status'       => PropertyBooking::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'confirmed_by' => auth()->id(),
                'updated_by'   => auth()->id(),
            ]);
            DB::commit();

            // Observer fires BookingConfirmedMail automatically

            return response()->json(['status' => 'success', 'message' => 'Booking confirmed.']);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to confirm booking.'], 500);
        }
    }

    // ─── PATCH /api/admin/bookings/{id}/reject ────────────────────

    public function reject(Request $request, int $id)
    {
        $this->authorizeAdmin();

        $booking = PropertyBooking::find($id);
        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        if (!$booking->isPending()) {
            return response()->json(['status' => 'error', 'message' => 'Only pending bookings can be rejected.'], 422);
        }

        try {
            $request->validate([
                'rejected_reason' => ['required', 'string', 'max:500'],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $booking->update([
                'status'          => PropertyBooking::STATUS_REJECTED,
                'rejected_reason' => $request->rejected_reason,
                'rejected_at'     => now(),
                'rejected_by'     => auth()->id(),
                'updated_by'      => auth()->id(),
            ]);
            DB::commit();

            // Observer fires BookingRejectedMail automatically

            return response()->json(['status' => 'success', 'message' => 'Booking rejected.']);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to reject booking.'], 500);
        }
    }

    // ─── PATCH /api/admin/bookings/{id}/complete ──────────────────

    public function complete(int $id)
    {
        $this->authorizeAdmin();

        $booking = PropertyBooking::find($id);
        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        if (!$booking->isConfirmed()) {
            return response()->json(['status' => 'error', 'message' => 'Only confirmed bookings can be completed.'], 422);
        }

        DB::beginTransaction();
        try {
            $booking->update([
                'status'       => PropertyBooking::STATUS_COMPLETED,
                'completed_at' => now(),
                'completed_by' => auth()->id(),
                'updated_by'   => auth()->id(),
            ]);
            DB::commit();

            // Observer fires BookingCompletedMail automatically

            return response()->json(['status' => 'success', 'message' => 'Booking marked as completed.']);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to complete booking.'], 500);
        }
    }

    // ─── PATCH /api/admin/bookings/{id}/cancel ────────────────────

    public function cancel(int $id)
    {
        $this->authorizeAdmin();

        $booking = PropertyBooking::find($id);
        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        if (!$booking->isPending() && !$booking->isConfirmed()) {
            return response()->json(['status' => 'error', 'message' => 'Only pending or confirmed bookings can be cancelled.'], 422);
        }

        DB::beginTransaction();
        try {
            $booking->update([
                'status'         => PropertyBooking::STATUS_CANCELLED,
                'payment_status' => PropertyBooking::PAYMENT_CANCELLED,
                'cancelled_at'   => now(),
                'cancelled_by'   => auth()->id(),
                'updated_by'     => auth()->id(),
            ]);
            DB::commit();

            // Observer fires BookingCancelledMail automatically

            return response()->json(['status' => 'success', 'message' => 'Booking cancelled.']);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to cancel booking.'], 500);
        }
    }

    // ─── PATCH /api/admin/bookings/{id}/payment ───────────────────

    public function updatePayment(Request $request, int $id)
    {
        $this->authorizeAdmin();

        $booking = PropertyBooking::find($id);
        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        try {
            $request->validate([
                'payment_status' => ['required', 'string', 'in:pending,paid,cancelled'],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'error', 'message' => 'Validation failed.', 'errors' => $e->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $booking->update([
                'payment_status' => $request->payment_status,
                'updated_by'     => auth()->id(),
            ]);
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Payment status updated.']);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to update payment status.'], 500);
        }
    }

    // ─── DELETE /api/admin/bookings/{id} ─────────────────────────

    public function destroy(int $id)
    {
        $this->authorizeAdmin();

        $booking = PropertyBooking::find($id);
        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found.'], 404);
        }

        if ($booking->isConfirmed()) {
            return response()->json(['status' => 'error', 'message' => 'Cannot delete a confirmed booking. Cancel it first.'], 422);
        }

        DB::beginTransaction();
        try {
            $booking->delete();
            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Booking deleted.']);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to delete booking.'], 500);
        }
    }
}
