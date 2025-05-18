<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementIcon;
use App\Models\Image;
use App\Models\TypeAnnouncement;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Http\Controllers\UserController;
use Illuminate\Support\Str;

class AnnouncementsController extends Controller
{
    function main_ann(Request $request)
    {
        // Получаем пользователя
        $user = User::where("token", $request->bearerToken())->first();

        // Базовый запрос с условиями фильтрации
        $baseQuery = Announcement::where('user_id', $user->id)
            ->whereHas('status', fn($q) => $q->where('code', $request->status))
            ->with([
                'images:ads_id,path',
                'typeAnnouncement:id,code',
                'animal:id,code',
                'announcementIcons.icon:id,icon_description,icon_symbol'
            ]);

        // Получаем записи с пагинацией
        $announcements = $baseQuery->clone()
            ->skip($request->start)
            ->take(12)
            ->get()
            ->map(function ($item) {
                // Добавляем type_code
                $item->type_code = $item->typeAnnouncement->code ?? null;
                unset($item->typeAnnouncement, $item->type_id);

                // Добавляем animal_code
                $item->animal_code = $item->animal->code ?? null;
                unset($item->animal, $item->animal_id);

                // Формируем notes с иконками
                $item->notes = $item->announcementIcons->map(function ($ai) {
                    return [
                        'icon_id' => $ai->icon->id,
                        'description' => $ai->icon->icon_description,
                        'icon_symbol' => $ai->icon->icon_symbol
                    ];
                });
                unset($item->announcementIcons);

                return $item;
            });

        // Считаем общее количество записей
        $totalCount = $baseQuery->count();

        return response()->json([
            'ann' => $announcements,
            'count' => $totalCount
        ]);
    }
    function all(Request $request){
        return response(null);
    }
    function search(Request $request) {
        // Получаем параметры запроса
        $filters = $request->get('filters', []);
        $start = $request->get('start', 0);
        $count = $request->get('count', 10);

        // Извлекаем отдельные фильтры
        $address = $filters['address'] ?? null;
        $search = $filters['search'] ?? null;
        $animal_id = $filters['animal_id'] ?? null;
        $type_id = $filters['type_id'] ?? null;
        $gender = $filters['gender'] ?? null;
        $date = $filters['date'] ?? null;
        $location = $filters['location'] ?? null;

        // Базовый запрос с условиями
        $query = Announcement::where('status_id', '1')
            ->when($address, function ($query, $address) {
                return $query->where('address', 'LIKE', '%' . $address . '%');
            })
            ->when($search, function ($query, $search) {
                return $query->where(function ($query) use ($search) {
                    $query->where('description', 'LIKE', '%' . $search . '%')
                        ->orWhere('address', 'LIKE', '%' . $search . '%');
                });
            })
            ->when($animal_id, function ($query, $animal_id) {
                return $query->where('animal_id', $animal_id);
            })
            ->when($type_id, function ($query, $type_id) {
                return $query->where('type_id', $type_id);
            })
            ->when($gender, function ($query, $gender) {
                return $query->where('gender', $gender);
            })
            ->when($date, function ($query, $date) {
                return $query->whereDate('date', $date);
            });

        // Фильтрация по координатам (если указаны)
        if ($location && isset($location['coordinates'])){
            $centerLat = $location['coordinates'][0];
            $centerLng = $location['coordinates'][1];
            $radius = $location['radius'] ?? 1; // по умолчанию 1 км

            $query->where(function($query) use ($centerLat, $centerLng, $radius) {
                $query->whereNotNull('coordinates')
                    ->where('coordinates', '!=', '');
            });

            // Клонируем запрос для дальнейшей обработки
            $filteredQuery = clone $query;
            $announcements = $filteredQuery->get();

            // Фильтруем по расстоянию в PHP
            $announcements = $announcements->filter(function($announcement) use ($centerLat, $centerLng, $radius) {
                $coords = explode(',', $announcement->coordinates);
                if (count($coords) !== 2) return false;

                $lat = trim($coords[0]);
                $lng = trim($coords[1]);

                if (!is_numeric($lat) || !is_numeric($lng)) return false;

                $distance = $this->calculateDistance($centerLat, $centerLng, $lat, $lng);
                return $distance <= $radius;
            });

            // Получаем ID подходящих объявлений
            $filteredIds = $announcements->pluck('id')->toArray();

            // Применяем фильтр по ID к основному запросу
            $query->whereIn('id', $filteredIds);
        }

        // Клонируем запрос для подсчета общего количества
        $countQuery = clone $query;

        // Получаем результаты с пагинацией
        $announcements = $query
            ->when($search, function ($query, $search) {
                return $query->orderByRaw('
                CASE WHEN description LIKE ? THEN 1 ELSE 0 END +
                CASE WHEN address LIKE ? THEN 1 ELSE 0 END DESC',
                    [$search, $search]);
            })
            ->orderBy('date', 'desc')
            ->skip($start)
            ->take($count)
            ->with([
                'images:ads_id,path',
                'typeAnnouncement:id,code',
                'animal:id,code',
                'announcementIcons.icon:id,icon_description,icon_symbol'
            ])
            ->get()
            ->map(function ($item) {
                // Добавляем type_code к результату
                $item->type_code = $item->typeAnnouncement->code ?? null;
                unset($item->typeAnnouncement, $item->type_id);

                // Добавляем animal_code к результату
                $item->animal_code = $item->animal->code ?? null;
                unset($item->animal, $item->animal_id);

                // Формируем notes с иконками
                $item->notes = $item->announcementIcons->map(function ($ai) {
                    return [
                        'icon_id' => $ai->icon->id,
                        'description' => $ai->icon->icon_description,
                        'icon_symbol' => $ai->icon->icon_symbol
                    ];
                });
                unset($item->announcementIcons);

                return $item;
            });

        // Получаем общее количество
        $totalCount = $countQuery->count();

        return response([
            'ann' => $announcements,
            'count' => $totalCount
        ]);
    }

    /**
     * Вычисляет расстояние между двумя точками на Земле (в км)
     * Использует формулу гаверсинусов
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371; // радиус Земли в км

        $lat1 = floatval($lat1);
        $lon1 = floatval($lon1);
        $lat2 = floatval($lat2);
        $lon2 = floatval($lon2);

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    function get(Request $request, $id){
        $user = User::where("token", $request->bearerToken())->first();
        $ann = Announcement::with(['images:id,ads_id,path', 'user:id,name,phone', 'status'])
            ->findOrFail($id);

        // Проверяем, что объявление активно или пользователь - владелец
        if ($ann->status->code !== 'actived') {
            $currentUserId = $user->id; // Получаем ID текущего пользователя

            if ($ann->user_id !== $currentUserId) {
                return response()->json([
                    'error' => 'У вас нет прав на просмотр этого объявления',
                    'reason' => 'Объявление не активно и вы не являетесь его владельцем'
                ], 403);
            }
        }

        return response()->json(['ann' => $ann]);
    }
    function add(Request $request) {
        $validate = Validator::make($request->all(), [
            "animal_id" => 'required|exists:animals,id',
            "description" => 'required|string|max:1000',
            'images.*' => 'image|mimes:jpeg,png,jpg|max:2048', // Проверка на изображение и ограничение размера до 2MB
            'images' => 'required|max:5', // Ограничение количества файлов до 5
            "address" => 'required|string',
            "date" => 'required|date',
            "notes.*"=>'exists:icons,id',
            "type_id" => 'required|exists:type_announcements,id', // Убедитесь, что type_id передан
        ]);
        if ($validate->fails()) {
            return response()->json(["error"=>["errors"=>$validate->errors()]], 400);
        }

        $data = $request->all();
        $data['user_id'] = User::where('token', $request->bearerToken())->first()->id;

        // Создаем запись объявления
        $announcement = Announcement::create($data);
        if (!empty($data['notes'])) {
            $announcement->icons()->attach($data['notes']);
        }

        // Получаем код из таблицы type_announcements
        $typeAnnouncement = TypeAnnouncement::find($data['type_id']);
        $code = $typeAnnouncement->code;

        // Проверяем, есть ли изображения
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $key=>$image) {
                // Генерируем случайную строку длиной 5 символов
                $randomString = Str::random(5);
                // Формируем новое имя файла
                $filename = "{$code}_{$announcement->id}_{$randomString}." . $image->getClientOriginalExtension();
                // Сохраняем изображение в storage и получаем путь
                $path = $image->storeAs("announcements/{$code}", $filename, 'public'); // Папка с кодом
                Image::create(['ads_id'=>$announcement->id, 'path'=>"/storage/".$path, 'code'=>"IMG_{$announcement->id}_{$key}_" . Str::random(3)]);
            }

        }

        return response()->json([
            'id' => $announcement->id,
        ]);
    }
    function delite_ann(Request $request){
        if(User::where('token', $request->bearerToken())->first()->id){
            $ann = Announcement::find($request->get('ann_id'));
            if($ann){
                $ann['status_id'] = 4;
                $ann->save();
                return response()->json($request->get('ann_id'), 204);
            }
            return response()->json(['message' => 'Объявление не найдено'], 404);
        }
        return response()->json(['message' => 'Неверный пользователь'], 401);
    }
    function get_types(Request $request){
        return response()->json(TypeAnnouncement::all());
    }
    public function editAnnouncement(Request $request)
    {
        $user = User::where('token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Неверный пользователь'], 401);
        }

        $validate = Validator::make($request->all(), [
            'id' => 'required|exists:announcements,id',
            'description' => 'required|string|max:1000',
            'address' => 'required|string',
            'date' => 'required|date',
            'coordinates' => 'nullable|string',
        ]);

        if ($validate->fails()) {
            return response()->json(["error" => ["errors" => $validate->errors()]], 400);
        }

        $ann = Announcement::find($request->get('id'));
        if ($ann->user_id != $user->id) {
            return response()->json(['message' => 'Нет прав на редактирование'], 403);
        }

        $ann->update([
            'date' => $request->get('date'),
            'description' => $request->get('description'),
            'address' => $request->get('address'),
            'coordinates' => $request->get('coordinates'),
        ]);

        return response()->json([
            'id' => $ann->id,
            'ann' => $ann
        ], 200);
    }
    public function updatePhotos(Request $request)
    {
        $user = User::where('token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Неверный пользователь'], 401);
        }

        $validate = Validator::make($request->all(), [
            'ann_id' => 'required|exists:announcements,id',
            'new_images.*' => 'image|mimes:jpeg,png,jpg|max:10240',
            'deleted_images.*' => 'numeric',
        ]);

        if ($validate->fails()) {
            return response()->json(["error" => ["errors" => $validate->errors()]], 400);
        }

        $ann = Announcement::find($request->get('ann_id'));
        if ($ann->user_id != $user->id) {
            return response()->json(['message' => 'Нет прав на редактирование'], 403);
        }

        // Удаление фото
        if ($request->has('deleted_images')) {
            $deletedImages = $request->get('deleted_images');
            $imagesToDelete = Image::whereIn('id', $deletedImages)
                ->where('ads_id', $ann->id)
                ->get();

            // Физическое удаление файлов
            foreach ($imagesToDelete as $image) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $image->path));
            }

            // Удаление записей из БД
            Image::whereIn('id', $deletedImages)
                ->where('ads_id', $ann->id)
                ->delete();
        }

        // Добавление новых фото
        $newImages = [];
        if ($request->hasFile('new_images')) {
            $typeAnnouncement = TypeAnnouncement::find($ann->type_id);
            $code = $typeAnnouncement->code;

            foreach ($request->file('new_images') as $key => $image) {
                $randomString = Str::random(5);
                $filename = "{$code}_{$ann->id}_{$randomString}." . $image->getClientOriginalExtension();
                $path = $image->storeAs("announcements/{$code}", $filename, 'public');

                $newImage = Image::create([
                    'ads_id' => $ann->id,
                    'path' => "/storage/" . $path,
                    'code' => "IMG_{$ann->id}_" . Str::random(8)
                ]);

                $newImages[] = $newImage;
            }
        }

        // Получаем обновленный список изображений
        $updatedImages = Image::where('ads_id', $ann->id)->get();

        return response()->json([
            'success' => true,
            'images' => $updatedImages
        ], 200);
    }
}
