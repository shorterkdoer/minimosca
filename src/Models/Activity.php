<?php
namespace Models;

class Activity extends BaseModel {
    protected $table = 'activities';
    
    protected $fillable = [
        'name', 'code', 'description', 'group', 'is_active', 'tenant_id'
    ];
    
    public function profiles() {
        return $this->belongsToMany(Profile::class, 'profile_activities', 'activity_id', 'profile_id');
    }
}