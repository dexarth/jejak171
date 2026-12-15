<?php

namespace App\Http\Requests\Programs;

use App\Enums\ActivityType;
use App\Enums\ProgramStatus;
use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and edit a program. Authorised here, before validation, so a program that cannot be edited
 * answers 403 and not a list of validation errors.
 */
class ProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        $program = $this->route('program');

        return $program instanceof Program
            ? $this->user()->can('update', $program)
            : $this->user()->can('create', Program::class);
    }

    /**
     * Once registration is open, the date and the activity type are fixed: people have been told them,
     * and attendance and aid are recorded against them. Sending either is an error, not silently ignored.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $program = $this->route('program');
        $locked = $program instanceof Program && $program->status === ProgramStatus::RegistrationOpen;

        return [
            'name' => ['required', 'string', 'max:255'],
            'held_on' => $locked ? ['prohibited'] : ['required', 'date_format:Y-m-d'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'location' => ['required', 'string', 'max:255'],
            'polling_district_id' => ['nullable', 'integer', Rule::exists('polling_districts', 'id')],
            'activity_type' => $locked ? ['prohibited'] : ['required', Rule::enum(ActivityType::class)],
            // Which button was pressed: "Simpan draf" or "Buka pendaftaran".
            'action' => ['nullable', Rule::in(['draft', 'open'])],
        ];
    }
}
