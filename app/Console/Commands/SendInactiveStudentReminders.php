<?php

namespace App\Console\Commands;

use App\Mail\InactiveStudentReminderMail;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendInactiveStudentReminders extends Command
{
    protected $signature = 'signcilik:send-inactive-reminders {--days=7 : Bilangan hari tidak aktif minimum}';

    protected $description = 'Hantar emel peringatan mesra kepada ibu bapa bagi murid yang tidak aktif';

    public function handle(): int
    {
        $minDays = max(1, (int) $this->option('days'));
        $sent = 0;

        Student::with(['guardians' => fn ($q) => $q->where('role', User::ROLE_PARENT)->whereNotNull('email')])
            ->chunkById(100, function ($students) use ($minDays, &$sent) {
                foreach ($students as $student) {
                    if ($student->guardians->isEmpty()) {
                        continue;
                    }

                    $lastDates = array_filter([
                        $student->progress()->max('updated_at'),
                        $student->quizAttempts()->max('created_at'),
                        $student->gameAttempts()->max('created_at'),
                    ]);
                    $lastActive = $lastDates ? max($lastDates) : null;
                    $inactiveDays = $lastActive ? (int) Carbon::parse($lastActive)->diffInDays(now()) : null;

                    if ($lastActive !== null && $inactiveDays < $minDays) {
                        continue;
                    }

                    foreach ($student->guardians as $parent) {
                        Mail::to($parent->email)->send(new InactiveStudentReminderMail(
                            student: $student,
                            inactiveDays: $inactiveDays,
                            recipientName: $parent->name,
                            senderName: 'Pasukan Sign Cilik',
                        ));
                        $sent++;
                    }
                }
            });

        $this->info("Selesai: {$sent} emel peringatan murid tidak aktif telah dihantar.");

        return self::SUCCESS;
    }
}
