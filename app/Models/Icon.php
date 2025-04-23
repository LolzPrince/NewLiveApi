<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Icon extends Model
{
    use HasFactory;
    protected $table = "icons";
    protected $fillable = [
        "icon_name",
        "icon_description",
        "icon_symbol"
    ];
    public $timestamps = false;
}
