<?php

namespace App\Http\Requests\CheckIn;

use App\Models\AidHandoff;
use App\Models\AidType;
use App\Models\Program;
use Illuminate\Validation\Rule;

/**
 * Aid recorded at the counter. Allowed only where attendance is being taken, the program hands out aid,
 * and the person may record aid.
 */
class RecordAidRequest extends CheckInRequest
{
    public function authorize(): bool
    {
        $program = $this->route('program');

        return parent::authorize()
            && $program instanceof Program
            && $program->activity_type->includesAid()
            && $this->user()->can('create', AidHandoff::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ic' => $this->icRules(),
            'aid_type_id' => ['required', 'integer', Rule::in(AidType::active()->pluck('id')->all())],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
