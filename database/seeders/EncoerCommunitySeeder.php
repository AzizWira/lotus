<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\AdminContact;
class EncoerCommunitySeeder extends Seeder {public function run():void{foreach([['Tim Jajanan Lotus','Semua negara','Teman diskusi untuk wishlist, pembayaran, dan kabar paketmu.'],['Tim Korea','Korea Selatan','Bantu temukan album dan merchandise dari Korea.'],['Tim Jepang & China','Jepang dan China','Titip barang incaran dari Jepang dan China di sini.']] as [$name,$specialty,$bio])AdminContact::firstOrCreate(['name'=>$name],compact('specialty','bio'));}}
