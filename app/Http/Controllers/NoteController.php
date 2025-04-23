<?php

namespace App\Http\Controllers;

use App\Models\Icon;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function get_notes(Request $request){
        return response()->json(["notes"=>Icon::all()]);
    }
}
