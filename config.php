<?php
session_start();

$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'studio_pras';

$conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);

if (!$conn) {
    die('Koneksi database XAMPP gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

$STUDIO_INFO = [
    'name' => 'Pras Studio',
    'address' => 'Karang Rejo RT 3 RW 3, Sidomukti, Kota Salatiga',
    'wa_display' => '083120030782',
    'wa_intl' => '6283120030782',
    'admin_pin' => '1234',
];

$ROOMS = [
    'reguler' => [
        'name' => 'Ruang Reguler',
        'price' => 100000,
        'badge' => 'Latihan Band Harian',
        'equipment' => [
            '1 Set Drum Akustik Standar + Cymbal & Pedal',
            '2 Gitar Elektrik + 1 Bass Elektrik',
            'Ampli Gitar & Ampli Bass Studio',
            '2 Microphone Vokal + Stand & Kabel',
        ],
    ],
    'vip' => [
        'name' => 'Ruang VIP',
        'price' => 200000,
        'badge' => 'Performa & Recording Dasar',
        'equipment' => [
            '1 Set Drum Mapex/Tama + Double Pedal',
            'Head Cabinet Gitar & Ampli Bass Premium',
            'Keyboard / Synthesizer 61-Keys',
            '3 Microphone Vokal + Digital Mixer 16-Channel',
        ],
    ],
    'vvip' => [
        'name' => 'Ruang VVIP',
        'price' => 300000,
        'badge' => 'Full Pro & Live Session',
        'equipment' => [
            '1 Set Drum Flagship + Cymbal Pro Set',
            'Gitar & Bass Pilihan + Head Cabinet High-Gain',
            'Stage Piano / Synthesizer Pro',
            'Digital Mixer Pro + Multi-track Live Recording & In-Ear Monitor',
        ],
    ],
];

function timeToMinutes(string $time): int
{
    $parts = explode(':', $time);
    return ((int) ($parts[0] ?? 0) * 60) + (int) ($parts[1] ?? 0);
}

function formatRupiah(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}