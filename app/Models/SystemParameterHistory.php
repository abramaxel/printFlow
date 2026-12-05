<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemParameterHistory extends Model
{
    protected $table = 'system_parameter_histories';

    protected $fillable = [
        'system_parameter_id', 'key', 'old_value', 'new_value', 'changed_by', 'reason',
    ];

    public function parameter()
    {
        return $this->belongsTo(SystemParameter::class, 'system_parameter_id');
    }
}