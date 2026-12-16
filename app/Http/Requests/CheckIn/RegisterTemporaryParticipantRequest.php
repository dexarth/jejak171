<?php

namespace App\Http\Requests\CheckIn;

use App\Enums\Bangsa;
use App\Models\Program;
use Illuminate\Validation\Rule;

class RegisterTemporaryParticipantRequest extends CheckInRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $program = $this->route('program');

        return [
            'ic' => $this->icRules(),
            'name' => ['required', 'string', 'max:255'],
            'counter_id' => ['required', 'integer', Rule::exists('counters', 'id')->where('program_id', $program instanceof Program ? $program->id : 0)],
            'bangsa' => ['required', Rule::enum(Bangsa::class)],
            // Only asked while PRIVACY_NOTICE_REQUIRED is on.
            'privacy_notice_confirmed' => config('jejak.privacy_notice_required') ? ['accepted'] : ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'privacy_notice_confirmed.accepted' => 'Sahkan bahawa notis privasi telah disampaikan.',
        ];
    }
}
