<?php

namespace App\Http\Controllers;

use App\Models\CounselingSchedule;
use App\Models\Identity;
use App\Models\PsychologistItem;
use App\Services\WhatsAppService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CounselingScheduleController extends Controller
{
    /**
     * Display the Catat Jadwal page with input form and recorded schedule list.
     */
    public function index(Request $request, WhatsAppService $whatsApp): View
    {
        $search = $request->string('search')->trim()->toString();
        $locationFilter = $request->string('location')->trim()->toString();
        $counselorFilter = $request->string('counselor')->trim()->toString();
        $dateFilter = $request->string('date')->trim()->toString();

        $schedules = CounselingSchedule::query()
            ->filter([
                'search' => $search,
                'location' => $locationFilter,
                'counselor' => $counselorFilter,
                'date' => $dateFilter,
            ])
            ->orderBy('schedule_date')
            ->orderBy('schedule_time')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $psychologists = PsychologistItem::allResolved();
        $identities = Identity::query()
            ->orderBy('full_name')
            ->get(['full_name', 'whatsapp_number']);

        $identityNames = $identities
            ->pluck('full_name')
            ->unique()
            ->values()
            ->all();

        $identityPhones = [];
        foreach ($identities as $identityRow) {
            $phone = trim((string) ($identityRow->whatsapp_number ?? ''));
            if ($phone !== '' && ! isset($identityPhones[$identityRow->full_name])) {
                $identityPhones[$identityRow->full_name] = $phone;
            }
        }

        $todayCount = CounselingSchedule::query()
            ->whereDate('schedule_date', now('Asia/Jakarta')->toDateString())
            ->count();

        $room1Count = CounselingSchedule::query()
            ->where('location', CounselingSchedule::ROOM_1)
            ->count();

        $room2Count = CounselingSchedule::query()
            ->where('location', CounselingSchedule::ROOM_2)
            ->count();

        return view('schedules.index', [
            'schedules' => $schedules,
            'psychologists' => $psychologists,
            'locationOptions' => CounselingSchedule::locationOptions(),
            'identityNames' => $identityNames,
            'identityPhones' => $identityPhones,
            'whatsAppIsLocal' => $whatsApp->isLocalDriver(),
            'whatsAppGatewayReady' => $whatsApp->isGatewayConfigured(),
            'whatsAppSender' => (string) config('services.whatsapp.sender', '085710044423'),
            'whatsAppDriver' => strtoupper((string) config('services.whatsapp.driver', 'local')),
            'whatsAppLeadMinutes' => max(0, (int) config('services.whatsapp.reminder_minutes_before', 10)),
            'search' => $search,
            'locationFilter' => $locationFilter,
            'counselorFilter' => $counselorFilter,
            'dateFilter' => $dateFilter,
            'totalSchedules' => CounselingSchedule::count(),
            'todayCount' => $todayCount,
            'room1Count' => $room1Count,
            'room2Count' => $room2Count,
        ]);
    }

    /**
     * Store a newly recorded counseling schedule.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSchedule($request);
        $validated['created_by'] = auth()->id();

        $schedule = CounselingSchedule::create($validated);

        return redirect()
            ->route('schedules.index')
            ->with('success', "Jadwal konseling untuk {$schedule->name} berhasil dicatat.");
    }

    /**
     * Show the edit form for an existing counseling schedule.
     */
    public function edit(CounselingSchedule $counselingSchedule): View
    {
        $psychologists = PsychologistItem::allResolved();
        $identities = Identity::query()
            ->orderBy('full_name')
            ->get(['full_name', 'whatsapp_number']);

        $identityNames = $identities
            ->pluck('full_name')
            ->unique()
            ->values()
            ->all();

        return view('schedules.edit', [
            'schedule' => $counselingSchedule,
            'psychologists' => $psychologists,
            'locationOptions' => CounselingSchedule::locationOptions(),
            'identityNames' => $identityNames,
        ]);
    }

    /**
     * Update an existing counseling schedule.
     */
    public function update(Request $request, CounselingSchedule $counselingSchedule): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        $dateChanged = $counselingSchedule->schedule_date?->toDateString() !== (string) $validated['schedule_date'];
        $alreadySent = $counselingSchedule->whatsapp_status === 'sent' && $counselingSchedule->whatsapp_sent_at !== null;

        if ($alreadySent && ! $dateChanged) {
            $counselingSchedule->update($validated);
        } else {
            $counselingSchedule->update([
                ...$validated,
                'whatsapp_status' => 'pending',
                'whatsapp_sent_at' => null,
                'whatsapp_error' => null,
            ]);
        }

        return redirect()
            ->route('schedules.index')
            ->with('success', "Jadwal konseling untuk {$counselingSchedule->name} berhasil diperbarui.");
    }

    /**
     * Send an immediate WhatsApp reminder for the given counseling schedule.
     */
    public function sendWhatsapp(CounselingSchedule $counselingSchedule, WhatsAppService $whatsApp): RedirectResponse
    {
        $result = $whatsApp->sendScheduleReminder($counselingSchedule);

        if ($result['ok']) {
            return redirect()
                ->route('schedules.index')
                ->with('success', $result['message']);
        }

        return redirect()
            ->route('schedules.index')
            ->with('error', $result['message']);
    }

    /**
     * Return live connection and QR code status from the local WhatsApp Web bridge.
     */
    public function whatsappStatus(WhatsAppService $whatsApp): JsonResponse
    {
        if (! $whatsApp->isLocalDriver()) {
            return response()->json([
                'reachable' => $whatsApp->isGatewayConfigured(),
                'status' => $whatsApp->isGatewayConfigured() ? 'connected' : 'disconnected',
                'connected' => $whatsApp->isGatewayConfigured(),
                'qrDataUrl' => null,
                'phone' => (string) config('services.whatsapp.sender', '085710044423'),
                'name' => 'WhatsApp Gateway',
                'expectedSenderDisplay' => (string) config('services.whatsapp.sender', '085710044423'),
                'senderMismatch' => false,
                'lastError' => null,
            ]);
        }

        return response()->json($whatsApp->getLocalGatewayStatus());
    }

    /**
     * Disconnect and reset the local WhatsApp Web session for QR re-scan.
     */
    public function whatsappLogout(WhatsAppService $whatsApp): RedirectResponse
    {
        $disconnected = $whatsApp->disconnectLocalGateway();

        return redirect()
            ->route('schedules.index')
            ->with(
                $disconnected ? 'success' : 'error',
                $disconnected
                    ? 'Sesi WhatsApp lokal diputuskan. Silakan scan QR Code baru dengan nomor 085710044423.'
                    : 'Tidak dapat menghubungi layanan WhatsApp Web lokal untuk memutuskan sesi.'
            );
    }

    /**
     * Delete a recorded counseling schedule.
     */
    public function destroy(CounselingSchedule $counselingSchedule): RedirectResponse
    {
        $name = $counselingSchedule->name;
        $counselingSchedule->delete();

        return redirect()
            ->route('schedules.index')
            ->with('success', "Jadwal konseling untuk {$name} berhasil dihapus.");
    }

    /**
     * Validate counseling schedule form request fields.
     *
     * @return array{name: string, phone_number: string, schedule_date: string, schedule_time: string, location: string, counselor_name: string, counselor_phone_number: string}
     */
    private function validateSchedule(Request $request): array
    {
        $psychologistNames = PsychologistItem::names();

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone_number' => ['required', 'string', 'max:30'],
            'schedule_date' => ['required', 'date'],
            'schedule_time' => ['required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'location' => ['required', 'string', Rule::in(CounselingSchedule::locationOptions())],
            'counselor_name' => ['required', 'string', Rule::in($psychologistNames)],
            'counselor_phone_number' => ['required', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'phone_number.required' => 'Nomor telepon peserta wajib diisi.',
            'phone_number.max' => 'Nomor telepon peserta maksimal 30 karakter.',
            'schedule_date.required' => 'Hari/Tanggal wajib diisi.',
            'schedule_date.date' => 'Format Hari/Tanggal tidak valid.',
            'schedule_time.required' => 'Waktu wajib diisi.',
            'schedule_time.regex' => 'Format waktu harus HH:MM (contoh: 09:00).',
            'location.required' => 'Tempat konseling wajib dipilih.',
            'location.in' => 'Tempat harus Ruang Konseling 1 Bimbingan Konseling atau Ruang Konseling 2 Bimbingan Konseling.',
            'counselor_name.required' => 'Nama konselor wajib dipilih.',
            'counselor_name.in' => 'Nama konselor harus berasal dari daftar psikolog terdaftar.',
            'counselor_phone_number.required' => 'Nomor telepon psikolog wajib diisi.',
            'counselor_phone_number.max' => 'Nomor telepon psikolog maksimal 30 karakter.',
        ]);
    }
}
