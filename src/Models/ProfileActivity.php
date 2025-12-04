<?php
namespace Models;

class ProfileActivity extends BaseModel {
    protected $table = 'profile_activities';
    
    protected $fillable = [
        'profile_id', 'activity_id'
    ];
    
    /**
     * Relación con el perfil (SIMPLIFICADA)
     */
    public function profile() {
        return $this->belongsTo(Profile::class, 'profile_id');
    }
    
    /**
     * Relación con la actividad (SIMPLIFICADA)
     */
    public function activity() {
        return $this->belongsTo(Activity::class, 'activity_id');
    }
    
    /**
     * Scope para un perfil específico
     */
    public function scopeForProfile($query, $profileId) {
        return $query->where('profile_id', $profileId);
    }
    
    /**
     * Scope para una actividad específica
     */
    public function scopeForActivity($query, $activityId) {
        return $query->where('activity_id', $activityId);
    }
}