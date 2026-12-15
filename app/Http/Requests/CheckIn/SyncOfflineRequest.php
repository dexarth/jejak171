<?php

namespace App\Http\Requests\CheckIn;

/**
 * A batch of entries typed at a counter while the device had no connection. Only the shape of the batch is
 * checked here. Each entry is checked on its own when it is processed, so one bad entry is reported as
 * needing review and does not reject the others.
 */
class SyncOfflineRequest extends CheckInRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'entries' => ['required', 'array', 'min:1', 'max:50'],
            'entries.*.client_id' => ['required', 'string', 'max:64'],
            'entries.*.ic' => ['required', 'string', 'max:20'],
            'entries.*.name' => ['nullable', 'string', 'max:255'],
            'entries.*.bangsa' => ['nullable', 'string', 'max:50'],
            'entries.*.privacy_notice_confirmed' => ['nullable'],
            'entries.*.counter_id' => ['required', 'integer'],
            'entries.*.recorded_at' => ['nullable', 'string', 'max:40'],
        ];
    }
}
