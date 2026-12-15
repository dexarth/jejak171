<?php

namespace App\Http\Requests\CheckIn;

use App\Models\Program;
use App\Support\IcNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for every request made at the counter. Authorised here, before validation, so someone who may not
 * check people in (or a program that is not taking attendance) gets 403 and not a list of errors.
 *
 * The IC only travels in the request body. Validation failures are returned as JSON and the field is in
 * dontFlash, so it is never kept in the session either.
 */
abstract class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        $program = $this->route('program');

        return $program instanceof Program && $this->user()->can('checkIn', $program);
    }

    /**
     * The validated IC, as the value object.
     */
    public function ic(): IcNumber
    {
        return IcNumber::from($this->validated('ic'));
    }

    /**
     * @return list<string|Closure>
     */
    protected function icRules(): array
    {
        return [
            'required',
            'string',
            'max:20',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || IcNumber::tryFrom($value) === null) {
                    $fail('Nombor IC mesti 12 digit.');
                }
            },
        ];
    }
}
