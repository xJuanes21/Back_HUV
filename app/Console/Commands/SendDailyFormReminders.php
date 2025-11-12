<?php

namespace App\Console\Commands;

use App\Models\DynamicForm;
use App\Notifications\DailyFormReminderNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDailyFormReminders extends Command
{
    protected $signature = 'forms:send-daily-reminders';
    protected $description = 'Envía recordatorios diarios a los usuarios asignados a formularios dinámicos';

    public function handle(): int
    {
        $now = now()->setSeconds(0);

        $forms = DynamicForm::query()
            ->where('reminder_enabled', true)
            ->where('reminder_frequency', 'daily')
            ->whereNotNull('reminder_time')
            ->get();

        foreach ($forms as $form) {
            $scheduledTime = Carbon::createFromTimeString($form->reminder_time, config('app.timezone'));

            $alreadySentToday = $form->reminder_last_sent_at?->isSameDay($now);
            $matchTime       = $now->format('H:i') === $scheduledTime->format('H:i');

            if ($alreadySentToday || ! $matchTime) {
                continue;
            }

            $recipients = $form->userPermissions()
                ->where('requires_daily_submission', true)
                ->with('user')
                ->get()
                ->pluck('user')
                ->filter();

            foreach ($recipients as $user) {
                $displayName = $user->nombre ?? $user->name ?? $user->email;

                $user->notify(new DailyFormReminderNotification(
                    form: $form,
                    userDisplayName: $displayName,
                ));
            }

            $form->forceFill(['reminder_last_sent_at' => $now])->save();
        }

        return self::SUCCESS;
    }
}