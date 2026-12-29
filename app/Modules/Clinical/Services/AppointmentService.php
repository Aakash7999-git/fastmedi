<?php

namespace App\Modules\Clinical\Services;

use App\Modules\Clinical\Models\Appointment;
use App\Modules\Clinical\Models\AppointmentStatusHistory;
use App\Modules\Clinical\Models\Doctor;
use App\Modules\Clinical\Models\DoctorLeave;
use App\Modules\Clinical\Models\PatientQueue;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function __construct(
        protected AuditLogService $auditLog
    ) {}

    public function book(array $data, User $actor): Appointment
    {
        return DB::transaction(function () use ($data, $actor) {
            $tenantId = (int) $data['tenant_id'];
            $doctor = Doctor::withoutGlobalScopes()->where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($data['doctor_id']);
            $date = Carbon::parse($data['appointment_date'])->toDateString();

            // Check doctor leave
            $onLeave = DoctorLeave::withoutGlobalScopes()
                ->where('doctor_id', $doctor->id)
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date)
                ->exists();

            if ($onLeave) {
                throw ValidationException::withMessages([
                    'appointment_date' => "Dr. {$doctor->name} is on leave on {$date}.",
                ]);
            }

            $duration = (int) ($data['duration_minutes'] ?? $doctor->slot_duration_minutes ?: 15);
            $start = Carbon::parse("{$date} {$data['slot_start']}");
            $end = $start->copy()->addMinutes($duration);
            $slotStart = $start->format('H:i:s');
            $slotEnd = $end->format('H:i:s');

            // Double-booking prevention under transaction row lock.
            $conflict = Appointment::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', $date)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->where(function ($q) use ($slotStart, $slotEnd) {
                    $q->where('slot_start', '<', $slotEnd)
                        ->where('slot_end', '>', $slotStart);
                })
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'slot_start' => "This time slot overlaps with an existing appointment for Dr. {$doctor->name}.",
                ]);
            }

            $token = (int) Appointment::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', $date)
                ->max('token_number') + 1;

            $seq = Appointment::withoutGlobalScopes()->where('tenant_id', $tenantId)->withTrashed()->count() + 1;
            $apptNo = 'APT-'.Carbon::parse($date)->format('ymd').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $appointment = Appointment::create([
                'tenant_id' => $tenantId,
                'branch_id' => (int) ($data['branch_id'] ?? $doctor->branch_id),
                'department_id' => $data['department_id'] ?? $doctor->department_id,
                'doctor_id' => $doctor->id,
                'patient_id' => (int) $data['patient_id'],
                'appointment_number' => $apptNo,
                'appointment_date' => $date,
                'slot_start' => $slotStart,
                'slot_end' => $slotEnd,
                'duration_minutes' => $duration,
                'token_number' => $token,
                'type' => $data['type'] ?? 'new',
                'booking_source' => $data['booking_source'] ?? 'reception',
                'status' => ($data['type'] ?? 'new') === 'walk_in' ? 'checked_in' : 'scheduled',
                'chief_complaint' => $data['chief_complaint'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->recordHistory($appointment, null, $appointment->status, 'Appointment created', $actor->id);

            if ($appointment->status === 'checked_in') {
                $this->enqueue($appointment);
            }

            $this->auditLog->log('clinic.appointment_booked', 'clinic_appointments', "Booked {$apptNo} (Token #{$token}) for Dr. {$doctor->name}.", $appointment, null, null, $tenantId);

            return $appointment->fresh(['doctor', 'patient', 'queueEntry']);
        });
    }

    public function transition(Appointment $appointment, string $newStatus, User $actor, ?string $remarks = null): Appointment
    {
        return DB::transaction(function () use ($appointment, $newStatus, $actor, $remarks) {
            $oldStatus = $appointment->status;
            $updates = ['status' => $newStatus];
            if ($newStatus === 'cancelled') {
                $updates['cancellation_reason'] = $remarks;
            }
            $appointment->update($updates);
            $this->recordHistory($appointment, $oldStatus, $newStatus, $remarks, $actor->id);

            if ($newStatus === 'checked_in') {
                $this->enqueue($appointment);
            } elseif ($appointment->queueEntry) {
                $queueStatus = match ($newStatus) {
                    'in_consultation' => 'in_consultation',
                    'completed' => 'completed',
                    'cancelled' => 'cancelled',
                    'no_show' => 'skipped',
                    default => $appointment->queueEntry->status,
                };
                $qUpdates = ['status' => $queueStatus];
                if ($queueStatus === 'in_consultation') {
                    $qUpdates['started_at'] = now();
                } elseif ($queueStatus === 'completed') {
                    $qUpdates['completed_at'] = now();
                }
                $appointment->queueEntry->update($qUpdates);
            }

            return $appointment->fresh(['queueEntry']);
        });
    }

    public function availableSlots(Doctor $doctor, string $date): array
    {
        $carbonDate = Carbon::parse($date);
        $dayOfWeek = $carbonDate->dayOfWeek;

        $onLeave = DoctorLeave::withoutGlobalScopes()
            ->where('doctor_id', $doctor->id)
            ->whereDate('start_date', '<=', $carbonDate->toDateString())
            ->whereDate('end_date', '>=', $carbonDate->toDateString())
            ->exists();
        if ($onLeave) {
            return [];
        }

        $schedules = $doctor->schedules()->where('day_of_week', $dayOfWeek)->where('is_active', true)->get();
        if ($schedules->isEmpty()) {
            return [];
        }

        $booked = Appointment::withoutGlobalScopes()
            ->where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $carbonDate->toDateString())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get(['slot_start', 'slot_end']);

        $slots = [];
        foreach ($schedules as $sched) {
            $cursor = Carbon::parse($carbonDate->toDateString().' '.$sched->start_time);
            $end = Carbon::parse($carbonDate->toDateString().' '.$sched->end_time);
            $step = max(5, (int) ($sched->slot_duration_minutes ?: $doctor->slot_duration_minutes));

            while ($cursor->copy()->addMinutes($step)->lte($end)) {
                $s = $cursor->format('H:i:s');
                $e = $cursor->copy()->addMinutes($step)->format('H:i:s');
                $taken = $booked->contains(fn ($b) => $b->slot_start < $e && $b->slot_end > $s);
                $slots[] = [
                    'start' => $cursor->format('H:i'),
                    'end' => $cursor->copy()->addMinutes($step)->format('H:i'),
                    'available' => ! $taken,
                ];
                $cursor->addMinutes($step);
            }
        }

        return $slots;
    }

    protected function enqueue(Appointment $appointment): PatientQueue
    {
        $position = (int) PatientQueue::withoutGlobalScopes()
            ->where('doctor_id', $appointment->doctor_id)
            ->whereDate('queue_date', $appointment->appointment_date->toDateString())
            ->max('position') + 1;

        return PatientQueue::withoutGlobalScopes()->firstOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'tenant_id' => $appointment->tenant_id,
                'branch_id' => $appointment->branch_id,
                'doctor_id' => $appointment->doctor_id,
                'patient_id' => $appointment->patient_id,
                'queue_date' => $appointment->appointment_date->toDateString(),
                'token_number' => $appointment->token_number ?? $position,
                'position' => $position,
                'status' => 'waiting',
                'checked_in_at' => now(),
            ]
        );
    }

    protected function recordHistory(Appointment $appointment, ?string $from, string $to, ?string $remarks, int $userId): void
    {
        AppointmentStatusHistory::create([
            'appointment_id' => $appointment->id,
            'from_status' => $from,
            'to_status' => $to,
            'remarks' => $remarks,
            'changed_by' => $userId,
            'changed_at' => now(),
        ]);
    }
}
