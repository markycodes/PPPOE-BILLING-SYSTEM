<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PonDevice extends Model
{
    protected $fillable = ['name', 'vendor', 'model', 'management_ip', 'location', 'port_count', 'status'];
}
