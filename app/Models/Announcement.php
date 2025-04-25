<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Announcement extends Model
{
    use HasFactory;
    protected $table = 'announcements';
    protected $primaryKey = 'id';
    public $timestamps = true;

    protected $fillable = [
        'animal_id',
        'description',
        'address',
        'coordinates',
        'date',
        'type_id',
        'user_id',
        'status_id'
    ];

    public function type()
    {
        return $this->belongsTo(TypeAnnouncement::class, 'type_id');
    }
    public function images()
    {
        return $this->hasMany(Image::class, 'ads_id');
    }
    public function animal()
    {
        return $this->belongsTo(Animal::class, 'animal_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function status() {
        return $this->belongsTo(StatusAnnouncement::class, 'status_id');
    }
    public function typeAnnouncement() {
        return $this->belongsTo(TypeAnnouncement::class, 'type_id');
    }
    public function announcementIcons()
    {
        return $this->hasMany(AnnouncementIcon::class, 'announcement_id');
    }
    public function icons()
    {
        return $this->belongsToMany(Icon::class, 'announcement_icons', 'announcement_id', 'icon_id');
    }
}
