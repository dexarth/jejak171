<?php

namespace App\Http\Requests\Programs;

use App\Enums\ProgramStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeProgramStatusRequest extends FormRequest
{
    /**
     * The controller authorises through ProgramPolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ProgramStatus::class)],
        ];
    }
}
