<?php
namespace App\Http\Controllers;
use App\Models\{Building,Campus,Floor};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class LocationController extends Controller {
 public function children(Request $request): JsonResponse { $data=$request->validate(['level'=>['required','in:buildings,floors,rooms'],'parent_id'=>['required','integer']]); $items=match($data['level']) { 'buildings'=>Building::where('campus_id',$data['parent_id']), 'floors'=>Floor::where('building_id',$data['parent_id']), 'rooms'=>\App\Models\Room::where('floor_id',$data['parent_id']) }; return response()->json($items->orderBy('name')->get(['id','name'])); }
}
