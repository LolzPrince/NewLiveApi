<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TypeAnnouncement extends Model
{
    use HasFactory;
    protected $table = 'type_announcements';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'code',
    ];

    public function announcements()
    {
        return $this->hasMany(Announcement::class, 'type_id');
    }
}
