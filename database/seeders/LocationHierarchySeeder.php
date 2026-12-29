<?php
namespace Database\Seeders;
use App\Models\{Campus,Building,Floor,Room};
use Illuminate\Database\Seeder;
class LocationHierarchySeeder extends Seeder { public function run(): void { foreach ([['Main Campus',['Academic Building'=>['Ground Floor'=>['101','102','Lab 1'],'First Floor'=>['201','202']],'Student Center'=>['Ground Floor'=>['Auditorium','Cafeteria']]]],['Residential Campus',['Hall A'=>['Ground Floor'=>['Lobby','Common Room'],'First Floor'=>['101','102']]]]] as [$campusName,$buildings]) { $campus=Campus::firstOrCreate(['name'=>$campusName]); foreach($buildings as $bn=>$floors){$building=Building::firstOrCreate(['campus_id'=>$campus->id,'name'=>$bn]);foreach($floors as $fn=>$rooms){$floor=Floor::firstOrCreate(['building_id'=>$building->id,'name'=>$fn]);foreach($rooms as $rn) Room::firstOrCreate(['floor_id'=>$floor->id,'name'=>$rn]);}} } } }
