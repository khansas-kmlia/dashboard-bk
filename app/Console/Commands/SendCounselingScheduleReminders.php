<?php

namespace App\Console\Commands;

use App\Models\CounselingSchedule;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class SendCounselingScheduleReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'schedules:send-reminders
                            {--schedule= : ID jadwal tertentu untuk dikirim 1 kali}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat jadwal konseling satu arah (maksimal 1x per jadwal) via WhatsApp pukul 08:00 WIB pada hari jadwal';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppService $whatsApp): int
    {
        $scheduleId = $this->option('schedule');
        $todayWib = now('Asia/Jakarta')->toDateString();

        $query = CounselingSchedule::query()
            ->where(function ($builder): void {
                $builder->whereNull('whatsapp_sent_at')
                    ->orWhere('whatsapp_status', '!=', 'sent');
            })
            ->orderBy('schedule_date')
            ->orderBy('schedule_time');

        if ($scheduleId !== null && $scheduleId !== '') {
            $schedules = $query->whereKey((int) $scheduleId)->get();
        } else {
            $schedules = $query
                ->whereDate('schedule_date', $todayWib)
                ->get();
        }

        if ($schedules->isEmpty()) {
            $this->info('Tidak ada jadwal konseling hari ini yang perlu dikirim pengingat WhatsApp.');

            return self::SUCCESS;
        }

        $sentCount = 0;
        $failedCount = 0;

        foreach ($schedules as $schedule) {
            $result = $whatsApp->sendScheduleReminder($schedule);

            if ($result['ok']) {
                $sentCount++;
                $targets = implode(' & ', array_column($schedule->recipientPhoneTargets(), 'raw'));
                $this->info("[TERKIRIM 1x] #{$schedule->id} {$schedule->name} ({$targets})");
            } else {
                $failedCount++;
                $this->warn("[GAGAL] #{$schedule->id} {$schedule->name}: {$result['message']}");
            }
        }

        $this->line("Ringkasan pengiriman: {$sentCount} terkirim, {$failedCount} gagal.");

        return $failedCount > 0 && $sentCount === 0 ? self::FAILURE : self::SUCCESS;
    }
}
