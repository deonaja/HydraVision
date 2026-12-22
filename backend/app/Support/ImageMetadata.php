<?php

namespace App\Support;

/**
 * Menghapus metadata (EXIF, GPS, XMP, komentar) dari JPG/PNG tanpa mengompres ulang gambarnya.
 */
class ImageMetadata
{
    /** Segmen APP yang dibutuhkan untuk menampilkan gambar: JFIF, profil warna ICC, Adobe. */
    private const JPEG_KEEP_APP = [0xE0, 0xE2, 0xEE];

    private const PNG_DROP = ['eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME', 'caBX'];

    /** Mengembalikan null jika struktur file rusak. */
    public static function strip(string $binary): ?string
    {
        if (str_starts_with($binary, "\xFF\xD8")) {
            return self::stripJpeg($binary);
        }
        if (str_starts_with($binary, "\x89PNG\r\n\x1A\n")) {
            return self::stripPng($binary);
        }

        return null;
    }

    private static function stripJpeg(string $binary): ?string
    {
        $length      = strlen($binary);
        $segments    = '';
        $orientation = 1;
        $pos         = 2;

        while ($pos + 4 <= $length) {
            if ($binary[$pos] !== "\xFF") {
                return null;
            }
            $marker = ord($binary[$pos + 1]);
            if ($marker === 0xFF) { // byte pengisi
                $pos++;
                continue;
            }

            $size = unpack('n', $binary, $pos + 2)[1];
            if ($size < 2 || $pos + 2 + $size > $length) {
                return null;
            }

            if ($marker === 0xDA) { // awal data gambar
                return "\xFF\xD8" . self::orientationSegment($orientation) . $segments . substr($binary, $pos);
            }

            $segment = substr($binary, $pos, 2 + $size);
            if ($marker === 0xE1 && substr($segment, 4, 6) === "Exif\0\0") {
                $orientation = self::readOrientation(substr($segment, 10));
            }

            $isApp = $marker >= 0xE0 && $marker <= 0xEF;
            if ($marker !== 0xFE && (! $isApp || in_array($marker, self::JPEG_KEEP_APP, true))) {
                $segments .= $segment;
            }
            $pos += 2 + $size;
        }

        return null;
    }

    /** Arah foto dipertahankan, agar foto dari HP tidak tampil miring. */
    private static function readOrientation(string $tiff): int
    {
        if (strlen($tiff) < 14) {
            return 1;
        }
        $little = str_starts_with($tiff, 'II');
        $short  = $little ? 'v' : 'n';
        $long   = $little ? 'V' : 'N';

        $offset = unpack($long, $tiff, 4)[1];
        if ($offset + 2 > strlen($tiff)) {
            return 1;
        }

        $count = unpack($short, $tiff, $offset)[1];
        for ($i = 0; $i < $count; $i++) {
            $entry = $offset + 2 + $i * 12;
            if ($entry + 12 > strlen($tiff)) {
                break;
            }
            if (unpack($short, $tiff, $entry)[1] === 0x0112) {
                $value = unpack($short, $tiff, $entry + 8)[1];

                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }

    private static function orientationSegment(int $orientation): string
    {
        if ($orientation === 1) {
            return '';
        }

        $tiff = "MM\x00\x2A" . pack('N', 8) . pack('n', 1)
            . pack('nnNnn', 0x0112, 3, 1, $orientation, 0) . pack('N', 0);
        $body = "Exif\0\0" . $tiff;

        return "\xFF\xE1" . pack('n', strlen($body) + 2) . $body;
    }

    private static function stripPng(string $binary): ?string
    {
        $length = strlen($binary);
        $result = substr($binary, 0, 8);
        $pos    = 8;

        while ($pos + 12 <= $length) {
            $size = unpack('N', $binary, $pos)[1];
            $type = substr($binary, $pos + 4, 4);
            if ($pos + 12 + $size > $length) {
                return null;
            }
            if (! in_array($type, self::PNG_DROP, true)) {
                $result .= substr($binary, $pos, 12 + $size);
            }
            if ($type === 'IEND') {
                return $result;
            }
            $pos += 12 + $size;
        }

        return null;
    }
}
