<?php

namespace App\Services;

use JsonException;
use App\Enums\KtpStatus;
use App\Models\IdentityDocument;
use App\Models\Order;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Penyimpanan KTP (PRD §8): disk privat, isi file terenkripsi (APP_KEY), dihapus otomatis.
 */
class KtpStorage
{
    private const DISK = 'local';

    public function store(Order $order, UploadedFile $file): IdentityDocument
    {
        $path = 'private/ktp/'.Str::uuid().'.bin';
        Storage::disk(self::DISK)->put($path, Crypt::encryptString(json_encode([
            'mime' => $file->getMimeType(),
            'data' => base64_encode($file->getContent()),
        ])));

        $existing = $order->identityDocument;
        if ($existing) {
            $this->deleteFile($existing);
        }

        Log::info('ktp.uploaded', ['order_no' => $order->order_no, 'replaced' => $existing !== null]);

        return IdentityDocument::updateOrCreate(
            ['order_id' => $order->id],
            [
                'file_path' => $path,
                'status' => KtpStatus::MenungguCek->value,
                'verified_by' => null,
                'verified_at' => null,
                'uploaded_at' => now(),
            ],
        );
    }

    /** @return array{0:string,1:string}|null [isi biner, mime] */
    public function read(IdentityDocument $doc): ?array
    {
        $disk = Storage::disk(self::DISK);
        if (! $doc->file_path || ! $disk->exists($doc->file_path)) {
            return null;
        }

        $raw = $disk->get($doc->file_path);

        try {
            $payload = json_decode(Crypt::decryptString($raw), true, flags: JSON_THROW_ON_ERROR);

            return [base64_decode($payload['data']), $payload['mime'] ?? 'application/octet-stream'];
        } catch (DecryptException|JsonException) {
            // File lama (sebelum enkripsi diterapkan) disimpan apa adanya
            return [$raw, $disk->mimeType($doc->file_path) ?: 'application/octet-stream'];
        }
    }

    /** Hapus file + record (PRD: KTP dihapus saat order selesai/kedaluwarsa). */
    public function purge(Order $order): void
    {
        $doc = $order->identityDocument;
        if (! $doc) {
            return;
        }

        $this->deleteFile($doc);
        $doc->delete();
        $order->unsetRelation('identityDocument');
    }

    private function deleteFile(IdentityDocument $doc): void
    {
        if ($doc->file_path) {
            Storage::disk(self::DISK)->delete($doc->file_path);
        }
    }
}
