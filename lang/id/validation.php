<?php

return [
    'after' => ':attribute harus berupa tanggal setelah :date.',
    'array' => ':attribute harus berupa array.',
    'between' => [
        'numeric' => ':attribute harus bernilai antara :min dan :max.',
        'file' => ':attribute harus berukuran antara :min dan :max kilobita.',
        'string' => ':attribute harus terdiri dari :min sampai :max karakter.',
        'array' => ':attribute harus memiliki :min sampai :max item.',
    ],
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date' => ':attribute bukan tanggal yang valid.',
    'different' => ':attribute dan :other harus berbeda.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'gt' => [
        'numeric' => ':attribute harus lebih besar dari :value.',
        'file' => ':attribute harus lebih besar dari :value kilobita.',
        'string' => ':attribute harus lebih dari :value karakter.',
        'array' => ':attribute harus memiliki lebih dari :value item.',
    ],
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'numeric' => ':attribute tidak boleh lebih besar dari :max.',
        'file' => ':attribute tidak boleh lebih besar dari :max kilobita.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
        'array' => ':attribute tidak boleh memiliki lebih dari :max item.',
    ],
    'min' => [
        'numeric' => ':attribute minimal bernilai :min.',
        'file' => ':attribute minimal berukuran :min kilobita.',
        'string' => ':attribute minimal terdiri dari :min karakter.',
        'array' => ':attribute minimal memiliki :min item.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',

    'attributes' => [
        'name' => 'nama', 'email' => 'email', 'password' => 'kata sandi', 'role' => 'peran', 'company' => 'perusahaan',
        'customer_id' => 'pelanggan', 'carrier_id' => 'carrier', 'origin_id' => 'asal', 'destination_id' => 'tujuan',
        'cargo_type' => 'jenis kargo', 'weight_kg' => 'berat (kg)', 'volume_cbm' => 'volume (cbm)',
        'expected_departure_at' => 'perkiraan keberangkatan', 'expected_arrival_at' => 'perkiraan kedatangan',
        'item_description' => 'deskripsi barang', 'event_type' => 'jenis event', 'occurred_at' => 'waktu kejadian',
        'location_id' => 'lokasi', 'location_name' => 'nama lokasi', 'latitude' => 'lintang', 'longitude' => 'bujur',
        'description' => 'deskripsi', 'type' => 'tipe', 'severity' => 'tingkat keparahan', 'delay_hours' => 'keterlambatan (jam)',
        'status' => 'status', 'code' => 'kode', 'country' => 'negara', 'currency' => 'mata uang', 'mode' => 'moda', 'low_max' => 'batas LOW',
        'medium_max' => 'batas MEDIUM', 'alert_hours' => 'jam peringatan', 'operator_id' => 'operator', 'from' => 'dari', 'to' => 'sampai',
    ],
];
