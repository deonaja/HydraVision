<?php

namespace App\Http\Controllers;

use App\Models\CareRecommendation;
use App\Models\ClassificationRecord;
use App\Support\ImageMetadata;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HistoryController extends Controller
{
    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    private const MAX_IMAGE_PIXELS = 40_000_000;

    private const SKIN_LABELS = ['Terhidrasi', 'Kering'];

    /** Cek kulit untuk user yang login: foto dan hasilnya disimpan ke riwayat. */
    public function classify(Request $request): JsonResponse
    {
        $result = $this->analyze($request);
        if ($result instanceof JsonResponse) {
            return $result;
        }

        $imagePath = 'scans/' . $request->user()->id . '/' . Str::uuid() . '.' . $result['ext'];
        Storage::disk('local')->put($imagePath, $result['binary']);

        $record = ClassificationRecord::create([
            'user_id'                  => $request->user()->id,
            'file_name'                => $result['file_name'],
            'image_path'               => $imagePath,
            'label'                    => $result['label'],
            'confidence'               => $result['confidence'],
            'recommendations_snapshot' => $result['recommendations'],
            'is_simulated'             => false,
        ]);

        return response()->json(['data' => $record], 201);
    }

    /** Cek kulit untuk tamu: foto dan hasilnya tidak disimpan. */
    public function classifyGuest(Request $request): JsonResponse
    {
        $result = $this->analyze($request);
        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json(['data' => [
            'file_name'                => $result['file_name'],
            'label'                    => $result['label'],
            'confidence'               => $result['confidence'],
            'recommendations_snapshot' => $result['recommendations'],
            'is_simulated'             => false,
            'created_at'               => now(),
        ]]);
    }

    /**
     * Validasi foto lalu kirim ke ML service. Tidak menyimpan apa pun.
     * Mengembalikan JsonResponse jika gagal.
     */
    private function analyze(Request $request): array|JsonResponse
    {
        $validated = $request->validate([
            'file_name'      => 'required|string|max:255',
            'image_data_url' => 'required|string',
        ]);

        if (! preg_match('/^data:image\/(png|jpe?g);base64,/', $validated['image_data_url'], $m)) {
            return response()->json(['message' => 'Format gambar tidak valid. Gunakan JPG atau PNG.'], 422);
        }
        $encoded = substr($validated['image_data_url'], strpos($validated['image_data_url'], ',') + 1);
        if (strlen($encoded) > (int) ceil(self::MAX_IMAGE_BYTES / 3) * 4) {
            return response()->json(['message' => 'Ukuran foto melebihi batas maksimal 5 MB.'], 422);
        }

        $binary = base64_decode($encoded, true);
        $info   = $binary ? @getimagesizefromstring($binary) : false;
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return $this->unreadableImage();
        }
        if ($info[0] * $info[1] > self::MAX_IMAGE_PIXELS) {
            return response()->json(['message' => 'Resolusi foto terlalu besar. Gunakan foto maksimal 40 megapiksel.'], 422);
        }

        // Buang metadata (lokasi GPS, perangkat, dll.) sebelum foto diproses atau disimpan
        $binary = ImageMetadata::strip($binary);
        if ($binary === null) {
            return $this->unreadableImage();
        }

        // Ekstensi mengikuti isi file, bukan pengakuan dari browser
        $ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';

        $mlServiceUrl = env('ML_SERVICE_URL', 'http://ml-service:5000');
        $response = null;
        $candidates = array_unique([$mlServiceUrl, 'http://ml-service:5000', 'http://127.0.0.1:5000', 'http://host.docker.internal:5000']);
        $lastError = '';

        foreach ($candidates as $targetUrl) {
            try {
                $res = Http::timeout(10)
                    ->attach('file', $binary, 'photo.' . $ext)
                    ->post($targetUrl . '/predict');

                if ($res->successful()) {
                    $response = $res;
                    break;
                }
                if ($res->status() === 422) {
                    return $this->unreadableImage();
                }
                $lastError = 'HTTP ' . $res->status();
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }
        }

        if (! $response) {
            Log::warning('ML service call failed: ' . $lastError);

            return $this->analysisUnavailable();
        }

        // Hasil hanya boleh berasal dari model. Jawaban yang tidak lengkap dianggap gagal.
        $label      = $response->json('label');
        $confidence = $response->json('confidence');
        if (! in_array($label, self::SKIN_LABELS, true) || ! is_numeric($confidence) || $confidence < 0 || $confidence > 100) {
            Log::warning('ML service returned an invalid result: ' . Str::limit($response->body(), 200));

            return $this->analysisUnavailable();
        }

        return [
            'file_name'       => $validated['file_name'],
            'binary'          => $binary,
            'ext'             => $ext,
            'label'           => $label,
            'confidence'      => (int) $confidence,
            'recommendations' => CareRecommendation::where('skin_label', $label)->get(['title', 'body'])->toArray(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $records = ClassificationRecord::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $records]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $record = ClassificationRecord::where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json(['data' => $record]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $record = ClassificationRecord::where('user_id', $request->user()->id)
            ->findOrFail($id);

        if ($record->image_path && str_starts_with($record->image_path, 'scans/')) {
            Storage::disk('local')->delete($record->image_path);
        }

        $record->delete();

        return response()->json(['message' => 'Riwayat berhasil dihapus.']);
    }

    /** Menampilkan foto. Hanya bisa diakses lewat tautan bertanda tangan yang diberikan ke pemiliknya. */
    public function image(int $id): StreamedResponse
    {
        $record = ClassificationRecord::findOrFail($id);
        abort_unless(Storage::disk('local')->exists($record->image_path), 404);

        return Storage::disk('local')->response($record->image_path, null, [
            'Cache-Control'          => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function analysisUnavailable(): JsonResponse
    {
        return response()->json(['message' => 'Layanan analisis sedang tidak tersedia. Silakan coba beberapa saat lagi.'], 503);
    }

    private function unreadableImage(): JsonResponse
    {
        return response()->json(['message' => 'Foto tidak dapat dibaca atau rusak. Silakan gunakan foto JPG atau PNG lain.'], 422);
    }
}
