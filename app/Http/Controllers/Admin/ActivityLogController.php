<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Screen;
use App\Models\ScreenBooking;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = Activity::with(['causer', 'subject'])
            ->where('subject_type', ScreenBooking::class)
            ->orderBy('created_at', 'desc');

        if ($request->filled('screen_id')) {
            $screenId = (int) $request->screen_id;
            $query->whereHasMorph('subject', [ScreenBooking::class], function ($q) use ($screenId) {
                $q->where('screen_id', $screenId);
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $activities = $query->paginate(50);
        $screens = Screen::orderBy('name')->get(['id', 'name']);

        return view('admin.activity-log.index', compact('activities', 'screens'));
    }

    public function show(Activity $activity)
    {
        $activity->load(['causer', 'subject']);
        return view('admin.activity-log.show', compact('activity'));
    }

    public function export(Request $request)
    {
        $query = Activity::with(['causer', 'subject'])
            ->where('subject_type', ScreenBooking::class)
            ->orderBy('created_at', 'desc');

        if ($request->filled('screen_id')) {
            $screenId = (int) $request->screen_id;
            $query->whereHasMorph('subject', [ScreenBooking::class], function ($q) use ($screenId) {
                $q->where('screen_id', $screenId);
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $activities = $query->get();

        $filename = 'activity_log_' . now()->format('Y-m-d_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($activities) {
            $file = fopen('php://output', 'w');
            
            fputcsv($file, [
                'ID',
                'Дата и время',
                'Пользователь',
                'Действие',
                'Тип объекта',
                'ID объекта',
                'Описание',
                'Изменения',
            ], ';');

            foreach ($activities as $activity) {
                $changes = '';
                if ($activity->properties) {
                    $props = $activity->properties->toArray();
                    if (isset($props['attributes']) && isset($props['old'])) {
                        $changes = [];
                        foreach ($props['attributes'] as $key => $value) {
                            if (isset($props['old'][$key]) && $props['old'][$key] != $value) {
                                $changes[] = "{$key}: {$props['old'][$key]} → {$value}";
                            }
                        }
                        $changes = implode('; ', $changes);
                    }
                }

                fputcsv($file, [
                    $activity->id,
                    $activity->created_at->format('d.m.Y H:i:s'),
                    $activity->causer ? $activity->causer->name . ' (' . $activity->causer->email . ')' : 'Система',
                    $activity->event,
                    $this->getSubjectTypeLabel($activity->subject_type),
                    $activity->subject_id,
                    $activity->description,
                    $changes,
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getSubjectTypeLabel(?string $type): string
    {
        if (!$type) return '—';

        $labels = [
            'App\\Models\\Event' => 'Мероприятие',
            'App\\Models\\ScreenBooking' => 'Бронирование экрана',
            'App\\Models\\ZoneBooking' => 'Бронирование зоны',
            'App\\Models\\MediaFile' => 'Медиафайл',
            'App\\Models\\Payment' => 'Платёж',
        ];

        return $labels[$type] ?? class_basename($type);
    }
}
