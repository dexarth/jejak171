<?php

namespace App\Http\Requests\Aid;

use App\Enums\ProgramStatus;
use App\Models\AidType;
use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Record aid for a person from their history page (Pegawai and Pentadbir). The controller authorises
 * through the policies, so the aid types and programs below are all limited to the active workspace.
 */
class StoreAidHandoffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // The workspace scope on both models keeps these lists to the active workspace.
        $programs = Program::query()
            ->whereIn('status', [ProgramStatus::RegistrationOpen, ProgramStatus::Completed])
            ->get()
            ->filter(fn (Program $program) => $program->activity_type->includesAid())
            ->pluck('id')
            ->all();

        return [
            'aid_type_id' => ['required', 'integer', Rule::in(AidType::active()->pluck('id')->all())],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'program_id' => ['nullable', 'integer', Rule::in($programs)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
