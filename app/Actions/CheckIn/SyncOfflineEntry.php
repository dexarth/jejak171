<?php

namespace App\Actions\CheckIn;

use App\Enums\Bangsa;
use App\Models\Attendance;
use App\Models\Counter;
use App\Models\Program;
use App\Models\TemporaryParticipant;
use App\Models\User;
use App\Models\Voter;
use App\Support\IcNumber;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

/**
 * Takes one entry that counter staff typed while the device had no connection, and does on the server what
 * "Semak rekod" and "Rekod kehadiran" would have done. The roll never leaves the server, so this is where
 * the IC is first matched.
 *
 * An entry is either recorded, or already there (a retry after a lost answer, or the same person at another
 * counter), or it needs a person to look at it. It never throws for a problem with the entry itself, so one
 * bad entry cannot hold up the rest of a batch.
 *
 * @phpstan-type Entry array{ic: string, name?: ?string, bangsa?: ?string, privacy_notice_confirmed?: mixed, counter_id: int|string, recorded_at?: ?string}
 * @phpstan-type Outcome array{status: 'recorded'|'already_recorded'|'needs_review', message: ?string}
 */
class SyncOfflineEntry
{
    /** How far back a device clock is believed. Anything older, or in the future, is recorded as "now". */
    private const MAX_AGE_DAYS = 14;

    public function __construct(
        private readonly RecordAttendance $recordAttendance,
        private readonly RegisterTemporaryParticipant $registerTemporaryParticipant,
    ) {}

    /**
     * @param  Entry  $entry
     * @return Outcome
     */
    public function __invoke(User $actor, Program $program, array $entry): array
    {
        $ic = IcNumber::tryFrom($entry['ic']);

        if ($ic === null) {
            return $this->review('Nombor IC mesti 12 digit.');
        }

        if (config('jejak.privacy_notice_required') && ! filter_var($entry['privacy_notice_confirmed'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return $this->review('Notis privasi belum disahkan sebagai telah disampaikan.');
        }

        $bangsa = Bangsa::tryFrom((string) ($entry['bangsa'] ?? Bangsa::NotStated->value));

        if ($bangsa === null) {
            return $this->review('Bangsa tidak sah.');
        }

        $counter = Counter::where('program_id', $program->id)->whereKey((int) $entry['counter_id'])->first();

        if ($counter === null) {
            return $this->review('Kaunter tidak sah untuk program ini.');
        }

        $name = trim((string) ($entry['name'] ?? ''));
        $at = $this->deviceTime($entry['recorded_at'] ?? null);

        try {
            return DB::transaction(function () use ($actor, $program, $counter, $ic, $name, $bangsa, $at): array {
                $subject = Voter::findByIcNumber($ic) ?? TemporaryParticipant::findByIcNumber($ic);

                if ($subject !== null && $this->attended($program, $subject)) {
                    return ['status' => 'already_recorded', 'message' => null];
                }

                if ($subject === null) {
                    if ($name === '') {
                        return $this->review('Nombor IC tiada dalam daftar pemilih dan tiada nama diberikan. Daftar sebagai peserta sementara secara dalam talian.');
                    }

                    $subject = ($this->registerTemporaryParticipant)($actor, $ic, $name, $bangsa);
                }

                ($this->recordAttendance)($actor, $program, $counter, $subject, $bangsa, $at);

                return ['status' => 'recorded', 'message' => null];
            });
        } catch (ValidationException $e) {
            // Another counter recorded the same person a moment ago: that is the outcome the device wanted.
            $subject = Voter::findByIcNumber($ic) ?? TemporaryParticipant::findByIcNumber($ic);

            if ($subject !== null && $this->attended($program, $subject)) {
                return ['status' => 'already_recorded', 'message' => null];
            }

            return $this->review(collect($e->errors())->flatten()->first() ?? 'Entri tidak sah.');
        } catch (UniqueConstraintViolationException) {
            return ['status' => 'already_recorded', 'message' => null];
        } catch (LogicException) {
            // The model refuses an attendance once registration has closed.
            return $this->review('Pendaftaran program ini telah ditutup, jadi kehadiran tidak dapat direkodkan.');
        } catch (Throwable $e) {
            report($e);

            return $this->review('Entri ini tidak dapat diproses. Cuba lagi atau rekod secara dalam talian.');
        }
    }

    private function attended(Program $program, Voter|TemporaryParticipant $subject): bool
    {
        return Attendance::where('program_id', $program->id)
            ->where($subject instanceof Voter ? 'voter_id' : 'temporary_participant_id', $subject->id)
            ->exists();
    }

    /**
     * The device's clock says when the person really arrived, but a device clock can be wrong.
     */
    private function deviceTime(?string $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            $at = Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }

        return $at->between(now()->subDays(self::MAX_AGE_DAYS), now()->addMinutes(5)) ? $at : null;
    }

    /**
     * @return Outcome
     */
    private function review(string $message): array
    {
        return ['status' => 'needs_review', 'message' => $message];
    }
}
