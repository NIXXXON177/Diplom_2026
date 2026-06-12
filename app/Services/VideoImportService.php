<?php

namespace App\Services;

use App\Models\MediaFile;
use App\Models\MediaStatus;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Импорт одобренных роликов из служебной папки storage/app/approved_videos
 * (связка со смежной системой подготовки и проверки контента).
 *
 * Поддерживаются два формата манифеста:
 *  1. playlist.json — пакет показа смежной системы: ролики сгруппированы по
 *     экранам ({ screens: [ { screen_id, screen_name, videos: [...] } ] }).
 *     Файлы лежат в подпапках вида {id экрана}-{слаг экрана}. В режиме «пул
 *     роликов» экран из пакета сохраняется как подсказка (recommended_zone),
 *     а планирование выполняет оператор АПРТ.
 *  2. manifest.json — упрощённый плоский список ({ items: [...] }); оставлен
 *     для обратной совместимости и демонстрации без привязки к экранам.
 *
 * Если в папке лежит ZIP-архив, он автоматически распаковывается перед чтением.
 */
class VideoImportService
{
    public function import(): array
    {
        $base = Storage::disk('local')->path('approved_videos');

        if (! File::isDirectory($base)) {
            return $this->result(0, 0, 0, 'Папка storage/app/approved_videos отсутствует. Создайте её и добавьте пакет показа (playlist.json) или manifest.json.');
        }

        $this->extractArchives($base);

        $playlistPath = $base.'/playlist.json';
        $manifestPath = $base.'/manifest.json';

        if (File::exists($playlistPath)) {
            $rows = $this->rowsFromPlaylist(File::get($playlistPath), $base);
        } elseif (File::exists($manifestPath)) {
            $rows = $this->rowsFromManifest(File::get($manifestPath));
        } else {
            return $this->result(0, 0, 0, 'В папке storage/app/approved_videos нет ни playlist.json (пакет показа смежной системы), ни manifest.json.');
        }

        if ($rows === null) {
            return $this->result(0, 0, 0, 'Манифест имеет некорректный формат. Ожидался playlist.json со списком screens или manifest.json со списком items.');
        }

        $tenantId = Tenant::query()->orderBy('id')->value('id');
        if (! $tenantId) {
            return $this->result(0, 0, 0, 'Нет записи арендатора: создайте арендатора перед импортом.');
        }

        $approvedId = MediaStatus::query()->where('name', 'Одобрено')->value('id');
        if (! $approvedId) {
            return $this->result(0, 0, 0, 'В справочнике нет статуса «Одобрено».');
        }

        $imported = 0;
        $skipped = 0;
        $screens = [];

        foreach ($rows as $row) {
            $fname = $row['file'] ?? null;
            if (! is_string($fname) || $fname === '') {
                $skipped++;

                continue;
            }

            $src = $this->locateFile($base, $row);
            if ($src === null) {
                $skipped++;

                continue;
            }

            $destDir = 'media/imported/'.$tenantId;
            Storage::disk('public')->makeDirectory($destDir);
            $destRelative = $destDir.'/'.basename($fname);
            $destFull = Storage::disk('public')->path($destRelative);
            File::ensureDirectoryExists(dirname($destFull));
            File::copy($src, $destFull);

            $mime = File::mimeType($src) ?: '';

            MediaFile::query()->updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'file_name' => basename($fname),
                    'original_name' => $row['original_name'] ?? basename($fname),
                ],
                [
                    'file_path' => $destRelative,
                    'duration_sec' => max(1, (int) ($row['duration_sec'] ?? 15)),
                    'width_px' => max(1, (int) ($row['width_px'] ?? 1920)),
                    'height_px' => max(1, (int) ($row['height_px'] ?? 1080)),
                    'file_size_mb' => max(0, (int) round(File::size($src) / 1048576)),
                    'codec' => $row['codec'] ?? ($mime ? (str_contains((string) $mime, 'webm') ? 'VP9' : 'H264') : 'H264'),
                    'fps' => max(1, (int) ($row['fps'] ?? 25)),
                    'status_id' => $approvedId,
                    'recommended_zone' => $row['recommended_zone'] ?? null,
                    'approved_at' => isset($row['approved_at']) ? Carbon::parse($row['approved_at']) : now(),
                    'reviewed_at' => now(),
                    'rejection_reason' => null,
                ]
            );

            if (isset($row['recommended_zone']) && $row['recommended_zone'] !== null) {
                $screens[$row['recommended_zone']] = true;
            }

            $imported++;
        }

        return $this->result($imported, $skipped, count($screens), 'Импорт завершён.');
    }

    /**
     * Распаковать все ZIP-архивы, найденные в папке импорта, в неё же.
     */
    private function extractArchives(string $base): void
    {
        if (! class_exists(\ZipArchive::class)) {
            return;
        }

        foreach (File::glob($base.'/*.zip') as $archivePath) {
            $zip = new \ZipArchive;
            if ($zip->open($archivePath) === true) {
                $zip->extractTo($base);
                $zip->close();
            }
        }
    }

    /**
     * Нормализовать пакет показа playlist.json в плоский список записей роликов.
     * Каждая запись несёт метаданные ролика и подсказку экрана (recommended_zone).
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function rowsFromPlaylist(string $json, string $base): ?array
    {
        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return null;
        }

        $screens = $decoded['screens'] ?? null;
        if (! is_array($screens)) {
            return null;
        }

        $rows = [];

        foreach ($screens as $screen) {
            if (! is_array($screen)) {
                continue;
            }

            $screenId = $screen['screen_id'] ?? $screen['id'] ?? null;
            $screenName = $screen['screen_name'] ?? $screen['name'] ?? null;
            $screenSlug = $screen['screen_slug'] ?? $screen['slug'] ?? null;
            $folder = $screen['folder'] ?? $this->screenFolder($screenId, $screenSlug);
            $hint = $screenName ?? $screenSlug ?? $folder;

            // Разрешение экрана из пакета (например «2176x1108») — запасной
            // источник размеров, если у самого ролика они не указаны.
            [$screenW, $screenH] = $this->parseResolution($screen['resolution'] ?? null);

            $videos = $screen['videos'] ?? $screen['items'] ?? [];
            if (! is_array($videos)) {
                continue;
            }

            foreach ($videos as $video) {
                if (! is_array($video)) {
                    continue;
                }

                $file = $this->fileName($video);

                $rows[] = [
                    'file' => $file,
                    'path' => $video['path'] ?? null,
                    'folder' => $folder,
                    'original_name' => $this->displayName($video, $file),
                    'duration_sec' => $video['duration_sec'] ?? $video['duration'] ?? null,
                    'width_px' => $video['width_px'] ?? $video['width'] ?? $screenW,
                    'height_px' => $video['height_px'] ?? $video['height'] ?? $screenH,
                    'fps' => $video['fps'] ?? null,
                    'codec' => $video['codec'] ?? null,
                    'approved_at' => $video['approved_at'] ?? null,
                    'recommended_zone' => $hint !== null ? (string) $hint : null,
                ];
            }
        }

        return $rows;
    }

    /**
     * Прочитать упрощённый плоский манифест manifest.json (обратная совместимость).
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function rowsFromManifest(string $json): ?array
    {
        $decoded = json_decode($json, true);
        $items = $decoded['items'] ?? $decoded;

        if (! is_array($items)) {
            return null;
        }

        $rows = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $file = $this->fileName($item);

            $rows[] = [
                'file' => $file,
                'path' => $item['path'] ?? null,
                'folder' => null,
                'original_name' => $this->displayName($item, $file),
                'duration_sec' => $item['duration_sec'] ?? null,
                'width_px' => $item['width_px'] ?? null,
                'height_px' => $item['height_px'] ?? null,
                'fps' => $item['fps'] ?? null,
                'codec' => $item['codec'] ?? null,
                'approved_at' => $item['approved_at'] ?? null,
                'recommended_zone' => isset($item['recommended_zone']) ? (string) $item['recommended_zone'] : null,
            ];
        }

        return $rows;
    }

    /**
     * Найти физический файл ролика. Порядок поиска: явный путь из манифеста →
     * подпапка экрана {id}-{slug} → корень папки импорта → рекурсивный поиск
     * по имени файла (на случай иной раскладки архива).
     */
    private function locateFile(string $base, array $row): ?string
    {
        $fname = basename((string) $row['file']);

        $candidates = [];
        if (! empty($row['path'])) {
            $candidates[] = $base.'/'.ltrim(str_replace('\\', '/', (string) $row['path']), '/');
        }
        if (! empty($row['folder'])) {
            $candidates[] = $base.'/'.$row['folder'].'/'.$fname;
        }
        $candidates[] = $base.'/'.$fname;

        foreach ($candidates as $candidate) {
            if (File::exists($candidate) && ! File::isDirectory($candidate)) {
                return $candidate;
            }
        }

        foreach (File::allFiles($base) as $file) {
            if ($file->getFilename() === $fname) {
                return $file->getPathname();
            }
        }

        return null;
    }

    private function fileName(array $item): ?string
    {
        $name = $item['file'] ?? $item['file_name'] ?? $item['filename'] ?? $item['path'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * Человекочитаемое имя ролика для original_name. Приоритет: явное
     * original_name → title из пакета (с добавлением расширения файла, если
     * его нет) → имя файла как запасной вариант.
     */
    private function displayName(array $video, ?string $file): ?string
    {
        if (! empty($video['original_name']) && is_string($video['original_name'])) {
            return $video['original_name'];
        }

        $title = $video['title'] ?? null;
        if (! is_string($title) || trim($title) === '') {
            return $file !== null ? basename($file) : null;
        }

        $title = trim($title);
        $ext = $file !== null ? pathinfo($file, PATHINFO_EXTENSION) : '';

        if ($ext !== '' && ! str_ends_with(mb_strtolower($title), '.'.mb_strtolower($ext))) {
            return $title.'.'.$ext;
        }

        return $title;
    }

    /**
     * Разобрать строку разрешения вида «1920x1080» / «1920×1080» / «1920 x 1080».
     *
     * @return array{0:?int, 1:?int}
     */
    private function parseResolution(mixed $resolution): array
    {
        if (! is_string($resolution)) {
            return [null, null];
        }

        if (preg_match('/(\d+)\s*[x×х]\s*(\d+)/iu', $resolution, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }

        return [null, null];
    }

    private function screenFolder(mixed $id, mixed $slug): ?string
    {
        if ($id === null && $slug === null) {
            return null;
        }

        return trim(implode('-', array_filter([$id, $slug], fn ($v) => $v !== null && $v !== '')), '-');
    }

    /**
     * @return array{imported:int, skipped:int, screens:int, message:string}
     */
    private function result(int $imported, int $skipped, int $screens, string $message): array
    {
        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'screens' => $screens,
            'message' => $message,
        ];
    }
}
