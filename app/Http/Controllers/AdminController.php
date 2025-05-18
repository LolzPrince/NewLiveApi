<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Comments;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    // Методы для управления модераторами
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|max:20|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        try {
            $moderator = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role_id' => 8,
                'email_verified' => true,
                'email_verified_at' => now(),
                'token' => Str::random(60),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Модератор успешно добавлен',
                'moderator' => $moderator->makeHidden(['password', 'verification_code'])
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при добавлении модератора',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function index()
    {
        $moderators = User::where('role_id', 8)
            ->select(['id', 'name', 'email', 'phone', 'created_at'])
            ->get();

        return response()->json($moderators);
    }

    public function show($id)
    {
        $moderator = User::where('role_id', 8)
            ->select(['id', 'name', 'email', 'phone', 'created_at'])
            ->findOrFail($id);

        return response()->json($moderator);
    }

    public function destroy($id)
    {
        $moderator = User::where('role_id', 8)->findOrFail($id);
        $moderator->delete();

        return response()->json([
            'success' => true,
            'message' => 'Модератор успешно удален'
        ]);
    }

    // Управление пользователями
    public function getUsers(Request $request)
    {
        $perPage = $request->input('per_page', 15);

        $users = User::where('role_id', '!=', 9)
            ->select(['id', 'name', 'email', 'phone', 'role_id', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($users);
    }

    public function deleteUser($id)
    {
        $user = User::where('role_id', '!=', 9)->findOrFail($id);

        // Удаляем связанные данные
        Comments::where('user_id', $id)->delete();
        Announcement::where('user_id', $id)->delete();

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Пользователь и все связанные данные успешно удалены'
        ]);
    }

    // Управление отзывами
    public function getReviews(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $publishStatus = $request->input('publish');

        $reviews = Comments::with(['user:id,name'])
            ->when(isset($publishStatus), function($query) use ($publishStatus) {
                return $query->where('publish', $publishStatus);
            })
            ->orderBy('date', 'desc')
            ->paginate($perPage);

        return response()->json($reviews);
    }

    public function deleteReview($id)
    {
        $review = Comments::findOrFail($id);
        $review->delete();

        return response()->json([
            'success' => true,
            'message' => 'Отзыв успешно удален'
        ]);
    }

    // Управление объявлениями
    public function getAdvertisements(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $typeId = $request->input('type_id');
        $statusId = $request->input('status_id');

        $ads = Announcement::with([
            'user:id,name',
            'animal',
            'typeAnnouncement',
            'status',
            'images'
        ])
            ->when($typeId, function($query) use ($typeId) {
                return $query->where('type_id', $typeId);
            })
            ->when($statusId, function($query) use ($statusId) {
                return $query->where('status_id', $statusId);
            })
            ->orderBy('date', 'desc')
            ->paginate($perPage);

        return response()->json($ads);
    }

    public function deleteAdvertisement($id)
    {
        $ad = Announcement::with('images')->findOrFail($id);

        // Удаляем связанные изображения
        foreach ($ad->images as $image) {
            Storage::delete($image->path); // Предполагаем, что есть поле path
            $image->delete();
        }

        // Удаляем связанные иконки
        $ad->announcementIcons()->delete();

        $ad->delete();

        return response()->json([
            'success' => true,
            'message' => 'Объявление и все связанные файлы успешно удалены'
        ]);
    }
}
