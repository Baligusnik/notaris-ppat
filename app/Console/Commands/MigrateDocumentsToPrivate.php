<?php

namespace App\Console\Commands;

use App\Models\ApplicationDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MigrateDocumentsToPrivate extends Command
{
    protected $signature = 'noms:migrate-documents-to-private
        {--dry-run : Simulasi tanpa menyalin atau menghapus dokumen}
        {--copy : Salin dokumen lama dari public ke private}
        {--verify : Verifikasi dokumen private terhadap sumber public}
        {--cleanup-public : Hapus dokumen public yang sudah identik dengan private}
        {--force : Wajib untuk menjalankan cleanup public}
        {--chunk=100 : Jumlah record per batch, 10 sampai 1000}';

    protected $description = 'Inventarisasi dan migrasi aman dokumen pengajuan dari public storage ke private storage.';

    private const REPORT_DIR = 'system/migration-reports';

    /**
     * @var array<string, int>
     */
    private array $summary = [
        'total' => 0,
        'already_private' => 0,
        'public_only' => 0,
        'available_both_identical' => 0,
        'available_both_different' => 0,
        'missing_both' => 0,
        'unsafe_path' => 0,
        'copied' => 0,
        'copy_failed' => 0,
        'verified' => 0,
        'verification_failed' => 0,
        'ready_for_cleanup' => 0,
        'cleanup_deleted' => 0,
        'cleanup_failed' => 0,
    ];

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $details = [];

    public function handle(): int
    {
        $mode = $this->resolveMode();

        if ($mode === null) {
            return self::FAILURE;
        }

        $chunk = $this->resolveChunk();

        if ($chunk === null) {
            return self::FAILURE;
        }

        if ($mode === 'cleanup' && ! $this->option('force')) {
            $this->error('Cleanup public ditolak. Jalankan dengan --cleanup-public --force jika sudah disetujui.');

            return self::FAILURE;
        }

        $lock = Cache::lock('noms:migrate-documents-to-private', 1800);

        if (! $lock->get()) {
            $this->error('Command migrasi dokumen sedang berjalan di proses lain.');

            return self::FAILURE;
        }

        try {
            $this->info('NOMS Document Migration');
            $this->line('Mode: '.$mode);
            $this->line('Batch: '.$chunk);

            ApplicationDocument::query()
                ->whereNotNull('file_path')
                ->orderBy('id')
                ->chunkById($chunk, function ($documents) use ($mode): void {
                    foreach ($documents as $document) {
                        $this->inspectDocument($document, $mode);
                    }
                });

            $reportPath = $this->writeReport($mode);
            $this->renderSummary($reportPath);

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    private function resolveMode(): ?string
    {
        $modes = array_filter([
            'copy' => (bool) $this->option('copy'),
            'verify' => (bool) $this->option('verify'),
            'cleanup' => (bool) $this->option('cleanup-public'),
        ]);

        if (count($modes) > 1) {
            $this->error('Pilih satu mode saja: --copy, --verify, atau --cleanup-public.');

            return null;
        }

        return array_key_first($modes) ?: 'dry-run';
    }

    private function resolveChunk(): ?int
    {
        $chunk = filter_var($this->option('chunk'), FILTER_VALIDATE_INT);

        if ($chunk === false || $chunk < 10 || $chunk > 1000) {
            $this->error('Nilai --chunk harus berupa angka 10 sampai 1000.');

            return null;
        }

        return $chunk;
    }

    private function inspectDocument(ApplicationDocument $document, string $mode): void
    {
        $this->summary['total']++;

        $path = $this->safeRelativePath($document->file_path);

        if ($path === null) {
            $this->summary['unsafe_path']++;
            $this->addDetail($document, null, 'unsafe_path', 'Path dokumen tidak aman.');

            return;
        }

        try {
            $privateExists = Storage::disk('private')->exists($path);
            $publicExists = Storage::disk('public')->exists($path);

            if ($this->isSymlink('private', $path) || $this->isSymlink('public', $path)) {
                $this->summary['unsafe_path']++;
                $this->addDetail($document, $path, 'unsafe_path', 'Path dokumen mengarah ke symbolic link.');

                return;
            }

            if ($privateExists && ! $publicExists) {
                $this->summary['already_private']++;
                $this->addDetail($document, $path, 'already_private', 'File hanya tersedia di private storage.');

                return;
            }

            if (! $privateExists && ! $publicExists) {
                $this->summary['missing_both']++;
                $this->addDetail($document, $path, 'missing_both', 'File tidak ditemukan di public maupun private.');

                return;
            }

            if ($privateExists && $publicExists) {
                $identical = $this->filesAreIdentical($path);

                if ($identical) {
                    $this->summary['available_both_identical']++;
                    $this->summary['verified']++;
                    $this->summary['ready_for_cleanup']++;
                    $this->cleanupIfRequested($document, $path, $mode);
                    $this->addDetail($document, $path, 'available_both', 'File tersedia pada kedua disk dan identik.');

                    return;
                }

                $this->summary['available_both_different']++;
                $this->summary['verification_failed']++;
                $this->addDetail($document, $path, 'available_both_different', 'File private dan public berbeda. Tidak ditimpa otomatis.');

                return;
            }

            $this->summary['public_only']++;

            if ($mode !== 'copy') {
                $this->addDetail($document, $path, 'public_only', 'File hanya tersedia di public dan siap disalin.');

                return;
            }

            $this->copyPublicToPrivate($document, $path);
        } catch (Throwable $exception) {
            $this->summary[$mode === 'copy' ? 'copy_failed' : 'verification_failed']++;
            $this->addDetail($document, $path, $mode === 'copy' ? 'copy_failed' : 'verification_failed', $this->safeMessage($exception));
        }
    }

    private function copyPublicToPrivate(ApplicationDocument $document, string $path): void
    {
        try {
            $source = Storage::disk('public')->readStream($path);

            if ($source === false) {
                throw new \RuntimeException('File sumber public tidak dapat dibaca.');
            }

            try {
                $written = Storage::disk('private')->writeStream($path, $source);
            } finally {
                if (is_resource($source)) {
                    fclose($source);
                }
            }

            if ($written === false) {
                throw new \RuntimeException('File tujuan private tidak dapat ditulis.');
            }

            if (! $this->filesAreIdentical($path)) {
                $this->summary['verification_failed']++;
                $this->addDetail($document, $path, 'verification_failed', 'Salinan dibuat tetapi verifikasi ukuran/hash gagal.');

                return;
            }

            $this->summary['copied']++;
            $this->summary['verified']++;
            $this->summary['ready_for_cleanup']++;
            $this->addDetail($document, $path, 'copied', 'File berhasil disalin dan diverifikasi.');
        } catch (Throwable $exception) {
            $this->summary['copy_failed']++;
            Storage::disk('private')->delete($path);
            $this->addDetail($document, $path, 'copy_failed', $this->safeMessage($exception));
        }
    }

    private function cleanupIfRequested(ApplicationDocument $document, string $path, string $mode): void
    {
        if ($mode !== 'cleanup') {
            return;
        }

        try {
            if (Storage::disk('public')->delete($path)) {
                $this->summary['cleanup_deleted']++;

                return;
            }

            $this->summary['cleanup_failed']++;
            $this->addDetail($document, $path, 'cleanup_failed', 'File public gagal dihapus.');
        } catch (Throwable $exception) {
            $this->summary['cleanup_failed']++;
            $this->addDetail($document, $path, 'cleanup_failed', $this->safeMessage($exception));
        }
    }

    private function filesAreIdentical(string $path): bool
    {
        $publicSize = Storage::disk('public')->size($path);
        $privateSize = Storage::disk('private')->size($path);

        if ($publicSize !== $privateSize) {
            return false;
        }

        return $this->sha256('public', $path) === $this->sha256('private', $path);
    }

    private function sha256(string $disk, string $path): string
    {
        $stream = Storage::disk($disk)->readStream($path);

        if ($stream === false) {
            throw new \RuntimeException('File tidak dapat dibaca untuk verifikasi hash.');
        }

        $context = hash_init('sha256');
        hash_update_stream($context, $stream);

        if (is_resource($stream)) {
            fclose($stream);
        }

        return hash_final($context);
    }

    private function safeRelativePath(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '' || str_contains($path, "\0")) {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', trim($path)), '/');

        if (preg_match('/^[A-Za-z]:/', $path) === 1) {
            return null;
        }

        $segments = explode('/', $path);

        if (in_array('..', $segments, true) || in_array('', $segments, true)) {
            return null;
        }

        return $path;
    }

    private function isSymlink(string $disk, string $path): bool
    {
        try {
            $absolute = Storage::disk($disk)->path($path);

            return is_link($absolute);
        } catch (Throwable) {
            return false;
        }
    }

    private function addDetail(ApplicationDocument $document, ?string $path, string $status, string $message): void
    {
        $this->details[] = [
            'document_id' => $document->id,
            'file_application_id' => $document->file_application_id,
            'path' => $path,
            'status' => $status,
            'message' => $message,
        ];
    }

    private function writeReport(string $mode): string
    {
        $timestamp = now()->format('Ymd-His');
        $path = self::REPORT_DIR.'/document-migration-'.$mode.'-'.$timestamp.'.json';

        Storage::disk('private')->put($path, json_encode([
            'generated_at' => now()->toIso8601String(),
            'mode' => $mode,
            'summary' => $this->summary,
            'details' => $this->details,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $path;
    }

    private function renderSummary(string $reportPath): void
    {
        $this->newLine();
        $this->table(['Status', 'Jumlah'], [
            ['Total record diperiksa', $this->summary['total']],
            ['Sudah tersedia di private', $this->summary['already_private']],
            ['Hanya tersedia di public', $this->summary['public_only']],
            ['Kedua disk identik', $this->summary['available_both_identical']],
            ['Kedua disk berbeda', $this->summary['available_both_different']],
            ['Tidak ditemukan di kedua disk', $this->summary['missing_both']],
            ['Path tidak aman', $this->summary['unsafe_path']],
            ['Berhasil disalin', $this->summary['copied']],
            ['Gagal disalin', $this->summary['copy_failed']],
            ['Berhasil diverifikasi', $this->summary['verified']],
            ['Gagal diverifikasi', $this->summary['verification_failed']],
            ['Siap dibersihkan dari public', $this->summary['ready_for_cleanup']],
            ['Public berhasil dihapus', $this->summary['cleanup_deleted']],
            ['Public gagal dihapus', $this->summary['cleanup_failed']],
        ]);

        $this->line('Laporan private: '.$reportPath);
    }

    private function safeMessage(Throwable $exception): string
    {
        return str($exception->getMessage())
            ->replaceMatches('/[A-Za-z]:[^\s]+/', '[path]')
            ->replace(storage_path(), '[storage]')
            ->limit(180)
            ->toString();
    }
}
