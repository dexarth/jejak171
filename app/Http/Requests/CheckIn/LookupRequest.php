<?php

namespace App\Http\Requests\CheckIn;

class LookupRequest extends CheckInRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ic' => $this->icRules(),
        ];
    }
}
