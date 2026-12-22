<?php

use App\Support\ImageMetadata;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/** Memindahkan foto lama dari penyimpanan publik ke privat, sekaligus membuang metadatanya. */
return new class extends Migration
{
    public function up(): void
    {
        $public  = Storage::disk('public');
        $private = Storage::disk('local');

        foreach ($public->allFiles('scans') as $path) {
            $binary = $public->get($path);
            $clean  = ImageMetadata::strip($binary) ?? $binary;

            // Foto asli baru dihapus setelah salinannya pasti tersimpan
            if ($private->put($path, $clean) && $private->size($path) === strlen($clean)) {
                $public->delete($path);
            }
        }
    }

    public function down(): void
    {
        $public  = Storage::disk('public');
        $private = Storage::disk('local');

        foreach ($private->allFiles('scans') as $path) {
            if ($public->put($path, $private->get($path))) {
                $private->delete($path);
            }
        }
    }
};
