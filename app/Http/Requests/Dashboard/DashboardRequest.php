<?php

namespace App\Http\Requests\Dashboard;

use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The dashboard filters: one program, and/or a range of program dates. All optional.
 */
class DashboardRequest extends FormRequest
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
        return [
            // The workspace scope on Program keeps this to the active workspace.
            'program_id' => ['nullable', 'integer', Rule::in(Program::query()->pluck('id')->all())],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }
}
