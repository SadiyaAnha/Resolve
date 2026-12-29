<?php
namespace Database\Seeders;
use App\Models\SlaPolicy;
use Illuminate\Database\Seeder;
class SlaPolicySeeder extends Seeder { public function run(): void { foreach ([[1,1440,10080],[2,480,4320],[3,120,1440],[4,30,360]] as [$tier,$response,$resolution]) SlaPolicy::updateOrCreate(['priority_tier'=>$tier,'is_default'=>true],['category_text'=>null,'response_minutes'=>$response,'resolution_minutes'=>$resolution]); } }
