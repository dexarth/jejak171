<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Mesej pengesahan dalam Bahasa Melayu. Kekalkan setiap kunci sama dengan
    | lang/en/validation.php supaya tiada mesej yang jatuh balik ke Bahasa Inggeris.
    |
    */

    'accepted' => ':attribute mesti diterima.',
    'accepted_if' => ':attribute mesti diterima apabila :other ialah :value.',
    'active_url' => ':attribute mesti URL yang sah.',
    'after' => ':attribute mesti tarikh selepas :date.',
    'after_or_equal' => ':attribute mesti tarikh selepas atau sama dengan :date.',
    'alpha' => ':attribute hanya boleh mengandungi huruf.',
    'alpha_dash' => ':attribute hanya boleh mengandungi huruf, nombor, sengkang dan garis bawah.',
    'alpha_num' => ':attribute hanya boleh mengandungi huruf dan nombor.',
    'any_of' => ':attribute tidak sah.',
    'array' => ':attribute mesti dalam bentuk tatasusunan.',
    'array_keys' => ':attribute hanya boleh mengandungi kunci berikut: :values.',
    'ascii' => ':attribute hanya boleh mengandungi aksara abjad angka dan simbol satu bait.',
    'base64' => ':attribute mesti rentetan Base64 yang sah.',
    'before' => ':attribute mesti tarikh sebelum :date.',
    'before_or_equal' => ':attribute mesti tarikh sebelum atau sama dengan :date.',
    'between' => [
        'array' => ':attribute mesti mempunyai antara :min dan :max item.',
        'file' => ':attribute mesti antara :min dan :max kilobait.',
        'numeric' => ':attribute mesti antara :min dan :max.',
        'string' => ':attribute mesti antara :min dan :max aksara.',
    ],
    'boolean' => ':attribute mesti benar atau palsu.',
    'can' => ':attribute mengandungi nilai yang tidak dibenarkan.',
    'confirmed' => 'Pengesahan :attribute tidak sepadan.',
    'contains' => ':attribute tidak mempunyai nilai yang diperlukan.',
    'current_password' => 'Kata laluan tidak betul.',
    'date' => ':attribute mesti tarikh yang sah.',
    'date_equals' => ':attribute mesti tarikh yang sama dengan :date.',
    'date_format' => ':attribute mesti sepadan dengan format :format.',
    'decimal' => ':attribute mesti mempunyai :decimal tempat perpuluhan.',
    'declined' => ':attribute mesti ditolak.',
    'declined_if' => ':attribute mesti ditolak apabila :other ialah :value.',
    'different' => ':attribute dan :other mesti berbeza.',
    'digits' => ':attribute mesti :digits digit.',
    'digits_between' => ':attribute mesti antara :min dan :max digit.',
    'dimensions' => ':attribute mempunyai dimensi imej yang tidak sah.',
    'distinct' => ':attribute mempunyai nilai pendua.',
    'doesnt_contain' => ':attribute tidak boleh mengandungi mana-mana yang berikut: :values.',
    'doesnt_end_with' => ':attribute tidak boleh berakhir dengan salah satu yang berikut: :values.',
    'doesnt_start_with' => ':attribute tidak boleh bermula dengan salah satu yang berikut: :values.',
    'email' => ':attribute mesti alamat emel yang sah.',
    'encoding' => ':attribute mesti dikodkan dalam :encoding.',
    'ends_with' => ':attribute mesti berakhir dengan salah satu yang berikut: :values.',
    'enum' => ':attribute yang dipilih tidak sah.',
    'exists' => ':attribute yang dipilih tidak sah.',
    'extensions' => ':attribute mesti mempunyai salah satu sambungan berikut: :values.',
    'file' => ':attribute mesti fail.',
    'filled' => ':attribute mesti mempunyai nilai.',
    'gt' => [
        'array' => ':attribute mesti mempunyai lebih daripada :value item.',
        'file' => ':attribute mesti lebih besar daripada :value kilobait.',
        'numeric' => ':attribute mesti lebih besar daripada :value.',
        'string' => ':attribute mesti lebih daripada :value aksara.',
    ],
    'gte' => [
        'array' => ':attribute mesti mempunyai :value item atau lebih.',
        'file' => ':attribute mesti lebih besar daripada atau sama dengan :value kilobait.',
        'numeric' => ':attribute mesti lebih besar daripada atau sama dengan :value.',
        'string' => ':attribute mesti sekurang-kurangnya :value aksara.',
    ],
    'hex_color' => ':attribute mesti warna heksadesimal yang sah.',
    'image' => ':attribute mesti imej.',
    'in' => ':attribute yang dipilih tidak sah.',
    'in_array' => ':attribute mesti wujud dalam :other.',
    'in_array_keys' => ':attribute mesti mengandungi sekurang-kurangnya satu daripada kunci berikut: :values.',
    'integer' => ':attribute mesti nombor bulat.',
    'ip' => ':attribute mesti alamat IP yang sah.',
    'ipv4' => ':attribute mesti alamat IPv4 yang sah.',
    'ipv6' => ':attribute mesti alamat IPv6 yang sah.',
    'json' => ':attribute mesti rentetan JSON yang sah.',
    'list' => ':attribute mesti senarai.',
    'lowercase' => ':attribute mesti huruf kecil.',
    'lt' => [
        'array' => ':attribute mesti mempunyai kurang daripada :value item.',
        'file' => ':attribute mesti kurang daripada :value kilobait.',
        'numeric' => ':attribute mesti kurang daripada :value.',
        'string' => ':attribute mesti kurang daripada :value aksara.',
    ],
    'lte' => [
        'array' => ':attribute tidak boleh mempunyai lebih daripada :value item.',
        'file' => ':attribute mesti kurang daripada atau sama dengan :value kilobait.',
        'numeric' => ':attribute mesti kurang daripada atau sama dengan :value.',
        'string' => ':attribute mesti tidak melebihi :value aksara.',
    ],
    'mac_address' => ':attribute mesti alamat MAC yang sah.',
    'max' => [
        'array' => ':attribute tidak boleh mempunyai lebih daripada :max item.',
        'file' => ':attribute tidak boleh melebihi :max kilobait.',
        'numeric' => ':attribute tidak boleh melebihi :max.',
        'string' => ':attribute tidak boleh melebihi :max aksara.',
    ],
    'max_digits' => ':attribute tidak boleh mempunyai lebih daripada :max digit.',
    'mimes' => ':attribute mesti fail berjenis: :values.',
    'mimetypes' => ':attribute mesti fail berjenis: :values.',
    'min' => [
        'array' => ':attribute mesti mempunyai sekurang-kurangnya :min item.',
        'file' => ':attribute mesti sekurang-kurangnya :min kilobait.',
        'numeric' => ':attribute mesti sekurang-kurangnya :min.',
        'string' => ':attribute mesti sekurang-kurangnya :min aksara.',
    ],
    'min_digits' => ':attribute mesti mempunyai sekurang-kurangnya :min digit.',
    'missing' => ':attribute mesti tiada.',
    'missing_if' => ':attribute mesti tiada apabila :other ialah :value.',
    'missing_unless' => ':attribute mesti tiada kecuali :other ialah :value.',
    'missing_with' => ':attribute mesti tiada apabila :values wujud.',
    'missing_with_all' => ':attribute mesti tiada apabila :values wujud.',
    'multiple_of' => ':attribute mesti gandaan :value.',
    'not_in' => ':attribute yang dipilih tidak sah.',
    'not_regex' => 'Format :attribute tidak sah.',
    'numeric' => ':attribute mesti nombor.',
    'password' => [
        'letters' => ':attribute mesti mengandungi sekurang-kurangnya satu huruf.',
        'mixed' => ':attribute mesti mengandungi sekurang-kurangnya satu huruf besar dan satu huruf kecil.',
        'numbers' => ':attribute mesti mengandungi sekurang-kurangnya satu nombor.',
        'symbols' => ':attribute mesti mengandungi sekurang-kurangnya satu simbol.',
        'uncompromised' => ':attribute yang diberikan pernah muncul dalam kebocoran data. Sila pilih :attribute yang lain.',
    ],
    'present' => ':attribute mesti ada.',
    'present_if' => ':attribute mesti ada apabila :other ialah :value.',
    'present_unless' => ':attribute mesti ada kecuali :other ialah :value.',
    'present_with' => ':attribute mesti ada apabila :values wujud.',
    'present_with_all' => ':attribute mesti ada apabila :values wujud.',
    'prohibited' => ':attribute tidak dibenarkan.',
    'prohibited_if' => ':attribute tidak dibenarkan apabila :other ialah :value.',
    'prohibited_if_accepted' => ':attribute tidak dibenarkan apabila :other diterima.',
    'prohibited_if_declined' => ':attribute tidak dibenarkan apabila :other ditolak.',
    'prohibited_unless' => ':attribute tidak dibenarkan kecuali :other berada dalam :values.',
    'prohibits' => ':attribute menghalang :other daripada wujud.',
    'regex' => 'Format :attribute tidak sah.',
    'required' => ':attribute diperlukan.',
    'required_array_keys' => ':attribute mesti mengandungi entri untuk: :values.',
    'required_if' => ':attribute diperlukan apabila :other ialah :value.',
    'required_if_accepted' => ':attribute diperlukan apabila :other diterima.',
    'required_if_declined' => ':attribute diperlukan apabila :other ditolak.',
    'required_unless' => ':attribute diperlukan kecuali :other berada dalam :values.',
    'required_with' => ':attribute diperlukan apabila :values wujud.',
    'required_with_all' => ':attribute diperlukan apabila :values wujud.',
    'required_without' => ':attribute diperlukan apabila :values tidak wujud.',
    'required_without_all' => ':attribute diperlukan apabila tiada satu pun daripada :values wujud.',
    'same' => ':attribute mesti sepadan dengan :other.',
    'size' => [
        'array' => ':attribute mesti mengandungi :size item.',
        'file' => ':attribute mesti :size kilobait.',
        'numeric' => ':attribute mesti :size.',
        'string' => ':attribute mesti :size aksara.',
    ],
    'starts_with' => ':attribute mesti bermula dengan salah satu yang berikut: :values.',
    'string' => ':attribute mesti rentetan teks.',
    'timezone' => ':attribute mesti zon waktu yang sah.',
    'unique' => ':attribute telah digunakan.',
    'uploaded' => ':attribute gagal dimuat naik.',
    'uppercase' => ':attribute mesti huruf besar.',
    'url' => ':attribute mesti URL yang sah.',
    'ulid' => ':attribute mesti ULID yang sah.',
    'uuid' => ':attribute mesti UUID yang sah.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | Nama medan yang mesra pengguna, mengikut glosari dalam CLAUDE.md.
    |
    */

    'attributes' => [
        'name' => 'nama',
        'email' => 'emel',
        'password' => 'kata laluan',
        'password_confirmation' => 'pengesahan kata laluan',
        'current_password' => 'kata laluan semasa',
        'code' => 'kod',
        'recovery_code' => 'kod pemulihan',
        'ic' => 'No. IC',
        'ic_number' => 'No. IC',
        'address' => 'alamat',
        'verified_address' => 'alamat disahkan',
        'remarks' => 'catatan',
        'ethnicity' => 'bangsa',
        'bangsa' => 'bangsa',
        'role' => 'peranan',
        'workspace' => 'ruang kerja',
        'program' => 'program',
        'location' => 'lokasi',
        'date' => 'tarikh',
        'held_on' => 'tarikh',
        'starts_at' => 'masa mula',
        'ends_at' => 'masa tamat',
        'activity_type' => 'jenis aktiviti',
        'polling_district_id' => 'daerah mengundi',
        'status' => 'status',
        'counter_id' => 'kaunter',
        'aid_type_id' => 'jenis bantuan',
        'quantity' => 'kuantiti',
        'program_id' => 'program',
        'notes' => 'nota',
        'is_active' => 'status aktif',
        'privacy_notice_confirmed' => 'pengesahan notis privasi',
        'start_time' => 'masa mula',
        'end_time' => 'masa tamat',
    ],

];
