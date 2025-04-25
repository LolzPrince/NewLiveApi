<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnnouncementIcon extends Model
{
    use HasFactory;
    protected $table = "announcement_icons";
    protected $fillable = [
        'announcement_id',
        'icon_id'
    ];
    public $timestamps = false;
    public function icon()
    {
        return $this->belongsTo(Icon::class, 'icon_id');
    }
}
