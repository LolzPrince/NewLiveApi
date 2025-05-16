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
    public function search(Request $request) {
        $data = $request->all();
        $start = $data['start'] ?? 0;
        $count = $data['count'] ?? 12;
        $filters = $data['filters'] ?? [];

        // Логируем полученные фильтры для отладки
        Log::info('Received filters:', $filters);

        $query = Announcement::where('status_id', '1')
            ->when($filters['address'] ?? null, function ($query, $address) {
                return $query->where('address', 'LIKE', '%' . $address . '%');
            })
            ->when($filters['search'] ?? null, function ($query, $search) {
                return $query->where(function ($query) use ($search) {
                    $query->where('description', 'LIKE', '%' . $search . '%')
                        ->orWhere('address', 'LIKE', '%' . $search . '%');
                });
            })
            ->when($filters['animal_id'] ?? null, function ($query, $animal_id) {
                return $query->where('animal_id', $animal_id);
            })
            ->when($filters['type_id'] ?? null, function ($query, $type_id) {
                return $query->where('type_id', $type_id);
            })
            ->when($filters['gender'] ?? null, function ($query, $gender) {
                return $query->where('gender', $gender);
            })
            ->when($filters['date'] ?? null, function ($query, $date) {
                return $query->whereDate('date', $date);
            })
            ->when(isset($filters['location']['coordinates']) && isset($filters['location']['radius']),
                function ($query) use ($filters) {
                    $location = $filters['location'];
                    $lat = (float)$location['coordinates'][0];
                    $lng = (float)$location['coordinates'][1];
                    $radius = (float)$location['radius'];

                    Log::info("Applying location filter - Lat: $lat, Lng: $lng, Radius: $radius km");

                    // Убедимся, что в таблице есть latitude и longitude
                    return $query->where(function($q) use ($lat, $lng, $radius) {
                        $q->whereNotNull('latitude')
                            ->whereNotNull('longitude')
                            ->whereRaw("
                        (6371 * acos(
                            cos(radians(?)) *
                            cos(radians(latitude)) *
                            cos(radians(longitude) - radians(?)) +
                            sin(radians(?)) *
                            sin(radians(latitude))
                        ) <= ?
                      ", [$lat, $lng, $lat, $radius]);
                    });
                });

        // Логируем SQL запрос для отладки
        $sql = $query->toSql();
        $bindings = $query->getBindings();
        Log::info('SQL Query:', ['sql' => $sql, 'bindings' => $bindings]);

        $countQuery = clone $query;
        $totalCount = $countQuery->count();

        $announcements = $query
            ->when($filters['search'] ?? null, function ($query, $search) {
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
                $item->type_code = $item->typeAnnouncement->code ?? null;
                unset($item->typeAnnouncement, $item->type_id);

                $item->animal_code = $item->animal->code ?? null;
                unset($item->animal, $item->animal_id);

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

        return response([
            'ann' => $announcements,
            'count' => $totalCount,
            'debug' => [
                'applied_filters' => $filters,
                'sql_query' => $sql,
                'sql_bindings' => $bindings,
                'location_filter_applied' => isset($filters['location']['coordinates']) && isset($filters['location']['radius']),
                'location_params' => isset($filters['location']) ? [
                    'lat' => $filters['location']['coordinates'][0] ?? null,
                    'lng' => $filters['location']['coordinates'][1] ?? null,
                    'radius' => $filters['location']['radius'] ?? null
                ] : null
            ]
        ]);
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
    function edit_ann(Request $request) {
        $user = User::where('token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Неверный пользователь'], 401);
        }

        $ann = Announcement::find($request->get('id'));

        if (!$ann) {
            return response()->json(['message' => 'Объявление не найдено'], 404);
        }

        $ann->update([
            'date' => $request->get('date'),
            'description' => $request->get('description'),
            'address' => $request->get('address'),
            'status_id' => 2
        ]);

        return response()->json(['id' => $ann->id], 200);
    }
}
