<?php

namespace App\Http\Requests\Voters;

use App\Enums\Bangsa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVoterProfileRequest extends FormRequest
{
    /**
     * The controller authorises through VoterPolicy.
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
            'verified_address' => ['nullable', 'string', 'max:500'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'bangsa' => ['required', Rule::enum(Bangsa::class)],
        ];
    }
}
