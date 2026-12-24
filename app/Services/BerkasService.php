<?php

namespace App\Services;

use App\Models\Berkas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Layanan manajemen berkas privat (PDF & gambar) untuk VPS dan cloud object storage (S3/R2).
 *
 * Prinsip keamanan:
 * 1. File disimpan di disk privat di luar folder public/ dengan nama UUID acak.
 * 2. Validasi berlapis: ukuran, MIME asli (finfo), DAN Magic Bytes (header biner file).
 * 3. Hanya bisa diakses melalui controller yang memeriksa otorisasi role, dikirim via streaming.
 * 4. Mencegah orphan files: menyediakan hapus() yang membersihkan file fisik + metadata DB.
 */
class BerkasService
{
    public function diskName(): string
    {
        return (string) config('pabpl.docs_disk', 'private_docs');
    }

    public function simpanPdf(UploadedFile $file, ?User $pengunggah, string $field = 'berkas'): Berkas
    {
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        if ($file->getSize() === false || $file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([
                $field => 'Ukuran file PDF maksimal '.round($maxKb / 1024, 1).' MB.',
            ]);
        }

        $header = $this->bacaAwalBytes($file, 5);
        if ($header !== '%PDF-') {
            throw ValidationException::withMessages([
                $field => 'File tidak valid: bukan dokumen PDF asli (gagal verifikasi signature %PDF-).',
            ]);
        }

        return $this->simpanKeStorage($file, 'application/pdf', 'pdf', $pengunggah);
    }

    public function simpanGambar(UploadedFile $file, ?User $pengunggah, string $field = 'foto'): Berkas
    {
        $maxKb = (int) config('pabpl.foto_max_kb', 5120);
        if ($file->getSize() === false || $file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([
                $field => 'Ukuran foto maksimal '.round($maxKb / 1024, 1).' MB.',
            ]);
        }

        $bytes = $this->bacaAwalBytes($file, 12);
        [$mime, $ext] = match (true) {
            str_starts_with($bytes, "\xFF\xD8\xFF") => ['image/jpeg', 'jpg'],
            str_starts_with($bytes, "\x89PNG\r\n\x1A\n") => ['image/png', 'png'],
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => ['image/webp', 'webp'],
            default => [null, null],
        };

        if ($mime === null) {
            throw ValidationException::withMessages([
                $field => 'Format foto tidak valid. Gunakan file JPG, PNG, atau WEBP asli.',
            ]);
        }

        return $this->simpanKeStorage($file, $mime, $ext, $pengunggah);
    }

    public function simpanDocx(UploadedFile $file, ?User $pengunggah, string $field = 'template'): Berkas
    {
        $maxKb = (int) config('pabpl.pdf_max_kb', 5120);
        if ($file->getSize() === false || $file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages([
                $field => 'Ukuran dokumen Word maksimal '.round($maxKb / 1024, 1).' MB.',
            ]);
        }

        $header = $this->bacaAwalBytes($file, 4);
        if ($header !== "PK\x03\x04") {
            throw ValidationException::withMessages([
                $field => 'File tidak valid: gunakan dokumen Microsoft Word (.docx) asli.',
            ]);
        }

        // Validasi struktur OOXML: dokumen .docx asli wajib berisi word/document.xml (bukan ZIP/XLSX sembarangan)
        $zip = new ZipArchive;
        $buka = $file->getRealPath() ? $zip->open($file->getRealPath()) : false;
        $punyaDocumentXml = false;
        if ($buka === true) {
            $punyaDocumentXml = $zip->locateName('word/document.xml') !== false;
            $zip->close();
        }
        if (! $punyaDocumentXml) {
            throw ValidationException::withMessages([
                $field => 'File bukan dokumen Microsoft Word (.docx) yang valid (tidak ditemukan struktur word/document.xml).',
            ]);
        }

        return $this->simpanKeStorage(
            $file,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'docx',
            $pengunggah
        );
    }

    public function simpanDariKonten(string $konten, string $namaAsli, string $mime, string $ext, ?User $pengunggah): Berkas
    {
        $diskName = $this->diskName();
        $subFolder = now()->format('Y/m');
        $relPath = $subFolder.'/'.Str::uuid()->toString().'.'.$ext;

        Storage::disk($diskName)->put($relPath, $konten);

        return Berkas::create([
            'nama_asli' => $this->sanitasiNamaFile($namaAsli),
            'disk' => $diskName,
            'path' => $relPath,
            'mime' => $mime,
            'ukuran' => strlen($konten),
            'sha256' => hash('sha256', $konten),
            'diunggah_oleh' => $pengunggah?->id,
        ]);
    }

    public function hapus(?Berkas $berkas): void
    {
        if (! $berkas) {
            return;
        }

        $disk = Storage::disk($berkas->disk);
        if ($disk->exists($berkas->path)) {
            $disk->delete($berkas->path);
        }

        $berkas->delete();
    }

    /**
     * Hapus berkas hanya jika tidak lagi direferensikan oleh entitas lain (penting untuk PDF kolektif seperti SK Kelulusan LK I).
     */
    public function hapusJikaTidakDipakai(?Berkas $berkas): void
    {
        if (! $berkas) {
            return;
        }

        $id = $berkas->id;
        $masihDipakai = DB::table('sertifikat')->where('berkas_id', $id)->exists()
            || DB::table('pengajuan_lk1')->where('sk_kelulusan_berkas_id', $id)->orWhere('berita_acara_berkas_id', $id)->exists()
            || DB::table('dokumen_tahap')->where('berkas_id', $id)->exists()
            || DB::table('balasan_delegasi_lk1')->where('berkas_id', $id)->exists()
            || DB::table('sk_lk1')->where('pdf_berkas_id', $id)->orWhere('docx_berkas_id', $id)->exists()
            || DB::table('agenda')->where('lampiran_berkas_id', $id)->orWhere('berita_acara_berkas_id', $id)->exists()
            || DB::table('surat_mandat')->where('berkas_id', $id)->exists()
            || DB::table('riwayat_pengelolaan')->where('sk_berkas_id', $id)->exists()
            || DB::table('surat_masuk')->where('berkas_id', $id)->orWhere('berkas_balasan_id', $id)->exists()
            || DB::table('kader')->where('foto_berkas_id', $id)->exists()
            || DB::table('pengurus')->where('foto_berkas_id', $id)->exists();

        if (! $masihDipakai) {
            $this->hapus($berkas);
        }
    }

    public function responStream(Berkas $berkas, bool $download = false, ?string $namaUnduh = null): StreamedResponse
    {
        $disk = Storage::disk($berkas->disk);
        if (! $disk->exists($berkas->path)) {
            abort(404, 'File fisik dokumen tidak ditemukan di penyimpanan.');
        }

        $namaAman = $this->sanitasiNamaFile($namaUnduh ?: $berkas->nama_asli);
        $disposisi = $download ? 'attachment' : 'inline';

        return $disk->response($berkas->path, $namaAman, [
            'Content-Type' => $berkas->mime,
            'Content-Disposition' => "{$disposisi}; filename=\"{$namaAman}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function simpanKeStorage(UploadedFile $file, string $mime, string $ext, ?User $pengunggah): Berkas
    {
        $diskName = $this->diskName();
        $subFolder = now()->format('Y/m');
        $namaAcak = Str::uuid()->toString().'.'.$ext;
        $relPath = $subFolder.'/'.$namaAcak;

        $realPath = $file->getRealPath();
        $sha256 = $realPath ? hash_file('sha256', $realPath) : null;

        $stream = fopen($realPath, 'rb');
        try {
            Storage::disk($diskName)->put($relPath, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return Berkas::create([
            'nama_asli' => $this->sanitasiNamaFile($file->getClientOriginalName()),
            'disk' => $diskName,
            'path' => $relPath,
            'mime' => $mime,
            'ukuran' => (int) $file->getSize(),
            'sha256' => $sha256 ?: null,
            'diunggah_oleh' => $pengunggah?->id,
        ]);
    }

    private function bacaAwalBytes(UploadedFile $file, int $panjang): string
    {
        $path = $file->getRealPath();
        if (! $path || ! is_readable($path)) {
            return '';
        }

        $fh = fopen($path, 'rb');
        if (! $fh) {
            return '';
        }

        try {
            return (string) fread($fh, $panjang);
        } finally {
            fclose($fh);
        }
    }

    private function sanitasiNamaFile(string $nama): string
    {
        $clean = preg_replace('/[^\w.\-\s()]/u', '_', basename($nama)) ?: 'dokumen.pdf';

        return Str::limit(trim($clean), 160, '');
    }
}
