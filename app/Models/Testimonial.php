<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Testimonial extends Model {use \Illuminate\Database\Eloquent\SoftDeletes;protected $guarded=['id'];protected function casts():array{return ['approved'=>'boolean'];}public function user(){return $this->belongsTo(User::class);}public function order(){return $this->belongsTo(Order::class);}}
