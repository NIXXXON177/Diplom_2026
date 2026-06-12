<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\MediaStatus;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\VideoImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Импорт одобренных роликов из служебной папки approved_videos:
 * приём «пакета показа» playlist.json от смежной системы и обратная
 * совместимость с упрощённым manifest.json.
 */
class VideoImportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        Role::create(['name' => 'operator', 'description' => 'Оператор']);
        $user = User::factory()->create();
        Tenant::create([
            'user_id' => $user->id,
            'company_name' => 'ООО «Тестовый рекламодатель»',
        ]);
        MediaStatus::create(['name' => 'Одобрено']);
    }

    public function test_imports_show_package_from_playlist_json(): void
    {
        // Видеофайл лежит в подпапке вида {id экрана}-{слаг экрана}.
        Storage::disk('local')->put('approved_videos/12-glavnyy-vhod/promo_sale.mp4', 'fake-mp4-bytes');
        Storage::disk('local')->put('approved_videos/playlist.json', json_encode([
            'version' => '1.0',
            'screens' => [
                [
                    'screen_id' => 12,
                    'screen_name' => 'Главный вход',
                    'screen_slug' => 'glavnyy-vhod',
                    'folder' => '12-glavnyy-vhod',
                    'videos' => [
                        [
                            'file' => 'promo_sale.mp4',
                            'original_name' => 'Летняя распродажа.mp4',
                            'duration_sec' => 15,
                            'width_px' => 1920,
                            'height_px' => 1080,
                            'fps' => 25,
                            'codec' => 'H264',
                        ],
                    ],
                ],
            ],
        ]));

        $result = app(VideoImportService::class)->import();

        $this->assertSame(1, $result['imported']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame(1, $result['screens']);

        $media = MediaFile::query()->where('file_name', 'promo_sale.mp4')->firstOrFail();
        $this->assertSame('Летняя распродажа.mp4', $media->original_name);
        $this->assertSame(15, $media->duration_sec);
        $this->assertSame(1920, $media->width_px);
        // Экран из пакета сохранён как подсказка, а не как жёсткая привязка.
        $this->assertSame('Главный вход', $media->recommended_zone);
        $this->assertSame('Одобрено', $media->status->name);

        // Файл скопирован в публичное хранилище приложения.
        Storage::disk('public')->assertExists($media->file_path);
    }

    public function test_locates_file_recursively_when_folder_layout_differs(): void
    {
        // Файл лежит не в ожидаемой подпапке — парсер должен найти его по имени.
        Storage::disk('local')->put('approved_videos/misc/clip.mp4', 'fake-mp4-bytes');
        Storage::disk('local')->put('approved_videos/playlist.json', json_encode([
            'screens' => [
                [
                    'screen_id' => 7,
                    'screen_name' => 'Атриум',
                    'videos' => [['file' => 'clip.mp4']],
                ],
            ],
        ]));

        $result = app(VideoImportService::class)->import();

        $this->assertSame(1, $result['imported']);
        $this->assertDatabaseHas('videos', [
            'file_name' => 'clip.mp4',
            'recommended_zone' => 'Атриум',
        ]);
    }

    public function test_falls_back_to_legacy_manifest_json(): void
    {
        Storage::disk('local')->put('approved_videos/legacy.mp4', 'fake-mp4-bytes');
        Storage::disk('local')->put('approved_videos/manifest.json', json_encode([
            'items' => [
                ['file' => 'legacy.mp4', 'duration_sec' => 20],
            ],
        ]));

        $result = app(VideoImportService::class)->import();

        $this->assertSame(1, $result['imported']);
        $this->assertDatabaseHas('videos', [
            'file_name' => 'legacy.mp4',
            'duration_sec' => 20,
        ]);
    }

    public function test_reports_missing_manifest(): void
    {
        Storage::disk('local')->makeDirectory('approved_videos');

        $result = app(VideoImportService::class)->import();

        $this->assertSame(0, $result['imported']);
        $this->assertStringContainsString('playlist.json', $result['message']);
    }
}
