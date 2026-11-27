<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdminContact extends Model {use \Illuminate\Database\Eloquent\SoftDeletes;protected $guarded=['id'];protected function casts():array{return ['active'=>'boolean'];}}
