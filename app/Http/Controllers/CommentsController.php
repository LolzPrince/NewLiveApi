<?php

namespace App\Http\Controllers;

use App\Models\Comments;
use App\Models\User;
use Illuminate\Http\Request;

class CommentsController extends Controller
{
    public function get_all(Request $request)
    {
        $request->validate([
            'start' => 'required|integer'
        ]);

        // Базовый запрос с сортировкой по дате (сначала новые)
        $query = Comments::with('user:id,name')
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc'); // Дополнительная сортировка по ID для одинаковых дат

        // Получаем общее количество записей
        $totalCount = $query->count();

        // Получаем и обрабатываем данные с пагинацией
        $comments = $query->skip($request->start)
            ->take(3)
            ->get()
            ->map(function ($comment) {
                return [
                    'id' => $comment->id,
                    'comment' => $comment->comment,
                    'rate' => $comment->rate,
                    'date' => $comment->date,
                    'user_id' => $comment->user_id,
                    'user_name' => $comment->user->name
                ];
            });

        return response()->json([
            "comments" => $comments,
            "total" => $totalCount
        ]);
    }
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'comment' => 'required|string',
            'rate' => 'required|numeric|min:1|max:5',
            'date' => 'required|date',
            'publish' => 'sometimes|boolean'
        ]);
        $data = $validatedData;
        $data['user_id'] = User::where('token', $request->bearerToken())->first()->id;
        $comment = Comments::create($data);

        return response()->json([
            'message' => 'Comment added successfully',
            'data' => $comment
        ], 201);
    }
}
