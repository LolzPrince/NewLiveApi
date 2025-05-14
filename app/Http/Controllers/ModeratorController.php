<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Comments;
use App\Models\StatusAnnouncement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModeratorController extends Controller
{
    // Получение списка объявлений на модерации
    public function getPendingAnnouncements()
    {
        $moderationStatus = StatusAnnouncement::where('code', 'moderation')->firstOrFail();

        $announcements = Announcement::with([
            'animal',
            'typeAnnouncement',
            'user',
            'images',
            'icons',
            'status'
        ])
            ->where('status_id', $moderationStatus->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($announcement) {
                return [
                    'id' => $announcement->id,
                    'type' => $announcement->typeAnnouncement->code,
                    'type_name' => $announcement->typeAnnouncement->name,
                    'animal' => $announcement->animal->name,
                    'gender' => $announcement->gender,
                    'date' => $announcement->date,
                    'location' => $announcement->address,
                    'coordinates' => $announcement->coordinates,
                    'description' => $announcement->description,
                    'images' => $announcement->images->map->path,
                    'icons' => $announcement->icons->map(function ($icon) {
                        return [
                            'symbol' => $icon->icon_symbol,
                            'description' => $icon->icon_description
                        ];
                    }),
                    'author' => $announcement->user->name,
                    'created_at' => $announcement->created_at->format('Y-m-d H:i:s'),
                    'status' => $announcement->status->code
                ];
            });

        return response()->json($announcements);
    }

    // Одобрение объявления (переводим в активные)
    public function approveAnnouncement(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $activeStatus = StatusAnnouncement::where('code', 'actived')->firstOrFail();
            $announcement = Announcement::findOrFail($id);

            $announcement->status_id = $activeStatus->id;
            $announcement->save();

            DB::commit();
            return response()->json(['message' => 'Объявление успешно одобрено и активировано']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Ошибка при одобрении объявления: ' . $e->getMessage()], 500);
        }
    }

    // Отклонение объявления (переводим в архив)
    public function rejectAnnouncement(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $archivedStatus = StatusAnnouncement::where('code', 'archived')->firstOrFail();
            $announcement = Announcement::findOrFail($id);

            $announcement->status_id = $archivedStatus->id;
            //$announcement->rejection_reason = $request->input('reason', '');
            $announcement->save();

            DB::commit();
            return response()->json(['message' => 'Объявление отклонено и перемещено в архив']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Ошибка при отклонении объявления: ' . $e->getMessage()], 500);
        }
    }

    // Получение списка отзывов на модерации
    public function getPendingReviews()
    {
        $reviews = Comments::with(['user'])
            ->where('publish', false)
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($review) {
                return [
                    'id' => $review->id,
                    'author' => $review->user->name,
                    'rating' => $review->rate,
                    'text' => $review->comment,
                    'date' => $review->date,
                    'advantages' => $review->advantages ?? '',
                    'disadvantages' => $review->disadvantages ?? ''
                ];
            });

        return response()->json($reviews);
    }

    // Одобрение отзыва
    public function approveReview(Request $request, $id)
    {
        try {
            $review = Comments::findOrFail($id);
            $review->publish = true;
            $review->save();

            return response()->json(['message' => 'Отзыв опубликован']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Ошибка при публикации отзыва: ' . $e->getMessage()], 500);
        }
    }

    // Отклонение отзыва
    public function rejectReview(Request $request, $id)
    {
        try {
            $review = Comments::findOrFail($id);
            $review->delete();

            return response()->json(['message' => 'Отзыв отклонен и удален']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Ошибка при отклонении отзыва: ' . $e->getMessage()], 500);
        }
    }
}
