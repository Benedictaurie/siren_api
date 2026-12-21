<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\ApiResponseResources;
use App\Models\Reservation;
use App\Models\Building;
use App\Models\Payment;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ReservationController extends Controller
{
    /**
     * Customer membuat reservasi baru 
     * {base_url}/reservations
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'building_id' => 'required|exists:buildings,id',
            'event_name' => 'required|string|max:255',
            'event_date' => 'required|date|after_or_equal:today',
            'event_description' => 'nullable|string|max:1000',
            'category' => 'required|in:commercial,social',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'duration_days' => 'nullable|integer|min:1',
            'document' => 'nullable|file|mimes:pdf,doc,docx,html|max:5120',
        ]);

        if ($validator->fails()) {
            return new ApiResponseResources(false, 'Validasi gagal', $validator->errors(), 422);
        }

        // 1. Cek Double Booking (tambahkan filter building_id agar tidak bentrok dengan gedung lain)
        $isConflict = Reservation::approvedOnDate($request->event_date)
            ->where('building_id', $request->building_id)
            ->where(function ($query) use ($request) {
                $query->whereBetween('start_time', [$request->start_time, $request->end_time])
                    ->orWhereBetween('end_time', [$request->start_time, $request->end_time]);
            })->exists();

        if ($isConflict) {
            return new ApiResponseResources(false, 'Jadwal bentrok! Gedung sudah dibooking pada jam tersebut.', null, 409);
        }

        // 2. Kalkulasi Harga
        $building = Building::find($request->building_id);
        $rate = $building->getRateForCategory($request->category);

        if (!$rate) {
            return new ApiResponseResources(false, 'Tarif untuk kategori ini belum diatur.', null, 404);
        }

        $durationDays = max(1, (int) ($request->duration_days ?? 1));
        $totalPrice = $rate->price * $durationDays;

        $documentPath = null;
        if ($request->hasFile('document')) {
            $documentPath = $request->file('document')->store('reservations/documents', 'public');
        }

        // 3. Simpan Reservasi (ambil user_id langsung dari token user yang login)
        $reservation = Reservation::create([
            'user_id' => $request->user()->id,
            'building_id' => $building->id,
            'event_name' => $request->event_name,
            'event_description' => $request->event_description,
            'event_date' => $request->event_date,
            'duration_days' => $durationDays,
            'category' => $request->category,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'total_price' => $totalPrice,
            'status' => 'pending',
            'document' => $documentPath,
        ]);

        return new ApiResponseResources(
            true,
            'Reservasi berhasil diajukan, menunggu verifikasi admin.',
            $reservation->load('building'),
            201
        );
    }

    public function calendarEvents(Request $request)
    {
        $query = Reservation::with('building')
            ->where('status', 'approved');

        if ($request->has('building_id')) {
            $query->where('building_id', $request->building_id);
        }

        $events = $query->get()->map(function ($res) {
            $startTime = substr($res->start_time, 0, 5);
            $endTime = substr($res->end_time, 0, 5);

            return [
                'id' => $res->id,
                'title' => ($res->building?->name ?? 'Gedung') . " ({$startTime}-{$endTime})",
                'start' => $res->event_date->format('Y-m-d'),
                // Jika lebih dari 1 hari, baru isi end (exclusive: +duration_days)
                'end' => $res->event_date->copy()->addDays(max(1, (int) $res->duration_days))->format('Y-m-d'),
                'backgroundColor' => '#BF0603',
                'borderColor' => '#8D0801',
                'extendedProps' => [
                    'building_id' => $res->building_id,
                    'building_name' => $res->building?->name,
                    'event_name' => $res->event_name,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'status' => $res->status,
                ],
            ];
        });

        return new ApiResponseResources(true, 'Calendar events retrieved', $events);
    }

    /**
     * Laporan historis reservasi milik user yang sedang login
     * GET /api/my-reservations
     */
    public function myReservations(Request $request)
    {
        $reservations = Reservation::with(['building', 'payment'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return new ApiResponseResources(true, 'Riwayat reservasi berhasil dimuat', $reservations);
    }

    public function adminIndex()
    {
        $reservations = Reservation::with(['building', 'user', 'payment'])
            ->latest()
            ->get();

        return new ApiResponseResources(true, 'Semua reservasi berhasil diambil', $reservations);
    }

    /**
     * Admin: Detail satu reservasi
     * GET /api/admin/reservations/{id}
     */
    public function show($id)
    {
        $reservation = Reservation::with(['building', 'user', 'payment'])->find($id);

        if (!$reservation) {
            return new ApiResponseResources(false, 'Reservasi tidak ditemukan', null, 404);
        }

        return new ApiResponseResources(true, 'Detail reservasi ditemukan', $reservation);
    }

    public function reject($id)
    {
        $reservation = Reservation::find($id);

        if (!$reservation) {
            return new ApiResponseResources(false, 'Reservasi tidak ditemukan', null, 404);
        }

        if ($reservation->status !== 'pending') {
            return new ApiResponseResources(false, 'Hanya reservasi pending yang bisa ditolak', null, 400);
        }

        $reservation->update(['status' => 'rejected']);

        return new ApiResponseResources(true, 'Reservasi berhasil ditolak.', $reservation);
    }

    /**
     * Admin: Ubah jadwal reservasi
     * PUT /api/admin/reservations/{id}/reschedule
     */
    public function reschedule(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'event_date' => 'required|date|after_or_equal:today',
        ]);

        if ($validator->fails()) {
            return new ApiResponseResources(false, 'Tanggal tidak valid', $validator->errors(), 422);
        }

        $reservation = Reservation::find($id);
        if (!$reservation) {
            return new ApiResponseResources(false, 'Reservasi tidak ditemukan', null, 404);
        }

        $reservation->update(['event_date' => $request->event_date]);

        return new ApiResponseResources(true, 'Jadwal reservasi berhasil diubah.', $reservation);
    }

    /**
     * Admin menyetujui reservasi & Generate VA
     * {base_url}/admin/reservations/{id}/approve
     */
    public function approve($id)
    {
        $reservation = Reservation::find($id);

        if (!$reservation) {
            return new ApiResponseResources(false, 'Reservasi tidak ditemukan', null, 404);
        }

        if ($reservation->status !== 'pending') {
            return new ApiResponseResources(false, 'Hanya reservasi pending yang bisa disetujui', null, 400);
        }

        DB::beginTransaction();
        try {
            // Update status reservasi
            $reservation->update(['status' => 'approved']);

            // Generate Virtual Account secara otomatis
            $payment = Payment::create([
                'reservation_id' => $reservation->id,
                'va_number' => '8808' . Str::random(12), // Dummy VA Number
                'bank_name' => 'Bank BPD Bali',
                'amount' => $reservation->total_price,
                'status' => 'unpaid',
                'expired_at' => Carbon::now()->addDays(2), // Expired 2 hari
            ]);

            DB::commit();

            // Di sini seharusnya ada trigger Email/Notifikasi ke Customer berisi VA Number
            return new ApiResponseResources(true, 'Reservasi disetujui. Virtual Account telah dibuat.', $payment);
        } catch (\Exception $e) {
            DB::rollBack();
            return new ApiResponseResources(false, 'Gagal memproses persetujuan: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * Customer upload bukti bayar / Admin konfirmasi pembayaran (Simulasi)
     * {base_url}/admin/payments/{id}/confirm
     */
    public function confirmPayment($paymentId)
    {
        $payment = Payment::find($paymentId);

        if (!$payment) {
            return new ApiResponseResources(false, 'Data pembayaran tidak ditemukan', null, 404);
        }

        if ($payment->status === 'paid') {
            return new ApiResponseResources(false, 'Pembayaran sudah dikonfirmasi sebelumnya', null, 400);
        }

        $payment->update([
            'status' => 'paid',
            'paid_at' => Carbon::now()
        ]);

        // Opsional: Kirim E-Ticket ke Email Customer di sini

        return new ApiResponseResources(true, 'Pembayaran berhasil dikonfirmasi. Reservasi selesai.', $payment);
    }
}
