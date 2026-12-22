<?php

return [
    'boolean'          => ':Attribute harus bernilai benar atau salah.',
    'confirmed'        => 'Konfirmasi :attribute tidak sama.',
    'email'            => 'Format :attribute tidak valid.',
    'in'               => ':Attribute yang dipilih tidak valid.',
    'integer'          => ':Attribute harus berupa angka bulat.',
    'max'              => [
        'numeric' => ':Attribute maksimal :max.',
        'string'  => ':Attribute maksimal :max karakter.',
    ],
    'min'              => [
        'numeric' => ':Attribute minimal :min.',
        'string'  => ':Attribute minimal :min karakter.',
    ],
    'required'         => ':Attribute wajib diisi.',
    'required_with'    => ':Attribute wajib diisi.',
    'required_without' => ':Attribute wajib diisi.',
    'string'           => ':Attribute harus berupa teks.',
    'unique'           => ':Attribute sudah terdaftar.',

    'attributes' => [
        'name'           => 'nama',
        'email'          => 'email',
        'password'       => 'password',
        'old_password'   => 'password saat ini',
        'token'          => 'token reset',
        'status'         => 'status',
        'skin_label'     => 'kondisi kulit',
        'title'          => 'judul',
        'body'           => 'isi rekomendasi',
        'file_name'      => 'nama file',
        'image_data_url' => 'foto',
        'image_path'     => 'foto',
        'label'          => 'hasil',
        'confidence'     => 'tingkat keyakinan',
    ],
];
