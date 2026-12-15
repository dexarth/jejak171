<?php

namespace App\Http\Requests\Voters;

use Illuminate\Foundation\Http\FormRequest;

class SearchVoterRequest extends FormRequest
{
    /**
     * The controller authorises through VoterPolicy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The IC is checked for shape by IcNumber in the controller. Dashes and spaces are allowed here.
     * The field is listed in dontFlash (bootstrap/app.php), so a failed search never puts the IC in the session.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ic' => ['required', 'string', 'max:20'],
        ];
    }
}
