<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoachingSession extends Model
{
    protected $fillable = [
        'follow_up_id',
        'business_id',
        'assistance_program_id',
        'recorded_by',
        'title',
        'held_on',
        'description',
        'outcome',
        'status',
    ];

    protected $casts = [
        'held_on' => 'datetime',
    ];

    public function followUp()
    {
        return $this->belongsTo(FollowUp::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class)->withTrashed();
    }

    public function assistanceProgram()
    {
        return $this->belongsTo(AssistanceProgram::class)->withTrashed();
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
