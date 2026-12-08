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
    protected $description = 'Kirim pengingat jadwal konseling satu arah (maksimal 1x per jadwal) via WhatsApp pukul 08:00 WIB';

    /**
     * Execute the console command.
     */
    public function handle(WhatsAppService $whatsApp): int
    {
        $scheduleId = $this->option('schedule');

        $query = CounselingSchedule::query()
            ->where(function ($builder): void {
                $builder->whereNull('whatsapp_sent_at')
                    ->orWhere('whatsapp_status', '!=', 'sent');
            })
            ->orderBy('schedule_date')
            ->orderBy('schedule_time');

        if ($scheduleId !== null && $scheduleId !== '') {
            $query->whereKey((int) $scheduleId);
        } else {
            $todayWib = now('Asia/Jakarta')->toDateString();
            $query->whereDate('schedule_date', $todayWib);
        }

        $schedules = $query->get();

        if ($schedules->isEmpty()) {
            $this->info('Tidak ada jadwal konseling yang belum terkirim untuk pengingat WhatsApp saat ini.');

            return self::SUCCESS;
        }

        $sentCount = 0;
        $failedCount = 0;

        foreach ($schedules as $schedule) {
            $result = $whatsApp->sendScheduleReminder($schedule);

            if ($result['ok']) {
                $sentCount++;
                $this->info("[TERKIRIM 1x] #{$schedule->id} {$schedule->name} ({$schedule->phone_number})");
            } else {
                $failedCount++;
                $this->warn("[GAGAL] #{$schedule->id} {$schedule->name} ({$schedule->phone_number}): {$result['message']}");
            }
        }

        $this->line("Ringkasan pengiriman: {$sentCount} terkirim, {$failedCount} gagal.");

        return $failedCount > 0 && $sentCount === 0 ? self::FAILURE : self::SUCCESS;
    }
}
