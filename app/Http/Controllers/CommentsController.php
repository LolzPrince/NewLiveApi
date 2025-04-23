<?php

namespace App\Http\Controllers;

use App\Models\Comments;
use Illuminate\Http\Request;

class CommentsController extends Controller
{
    public function get_all(Request $request)
    {
        $request->validate([
            'start' => 'required|integer'
        ]);

        // Сначала получаем базовый запрос
        $query = Comments::with('user:id,name');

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
}
