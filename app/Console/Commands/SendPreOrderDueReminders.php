<?php

namespace App\Console\Commands;

use App\Models\CompanyUnit;
use App\Models\PosPreOrder;
use App\Services\KirisanWhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SendPreOrderDueReminders extends Command
{
    protected $signature = 'preorders:send-due-reminders';

    protected $description = 'Send WhatsApp summaries for pre-orders due in three and one days.';

    public function handle(KirisanWhatsAppService $whatsApp): int
    {
        $failures = 0;
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        foreach ([3, 1] as $daysBefore) {
            $dueDate = $today->copy()->addDays($daysBefore)->toDateString();
            $ordersByUnit = PosPreOrder::withoutGlobalScopes()
                ->with([
                    'items' => fn ($query) => $query->withoutGlobalScopes(),
                    'customItems' => fn ($query) => $query->withoutGlobalScopes(),
                ])
                ->whereDate('pickup_at', $dueDate)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->whereColumn('amount_paid', '<', 'total')
                ->orderBy('pickup_at')
                ->get()
                ->groupBy('company_unit_id');

            foreach ($ordersByUnit as $unitId => $orders) {
                $unit = CompanyUnit::query()
                    ->where('is_active', true)
                    ->find((int) $unitId);
                if (! $unit || blank($unit->whatsapp_notification_phone)) {
                    continue;
                }

                $alreadySent = DB::table('preorder_due_reminder_logs')
                    ->where('company_unit_id', $unit->id)
                    ->where('due_date', $dueDate)
                    ->where('days_before', $daysBefore)
                    ->exists();
                if ($alreadySent) {
                    continue;
                }

                if ($whatsApp->sendDueReminder($unit, $orders, $dueDate, $daysBefore) !== true) {
                    $failures++;
                    $this->error("Gagal mengirim pengingat H-{$daysBefore} untuk unit {$unit->id}.");

                    continue;
                }

                DB::table('preorder_due_reminder_logs')->insertOrIgnore([
                    'company_unit_id' => $unit->id,
                    'due_date' => $dueDate,
                    'days_before' => $daysBefore,
                    'sent_at' => now(),
                ]);
                $this->info("Pengingat H-{$daysBefore} terkirim untuk unit {$unit->id}.");
            }
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
