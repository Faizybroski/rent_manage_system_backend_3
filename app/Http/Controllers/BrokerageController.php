<?php

namespace App\Http\Controllers;

use App\Models\Brokerage;
use Illuminate\Http\Request;

class BrokerageController extends Controller
{
    public function index(Request $request)
    {
        $query = Brokerage::query();

        foreach (['short_name','mls_number','organization_id','name','address','phone','fax','website','designation'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, 'like', '%' . $request->$filter . '%');
            }
        }

        if ($request->filled('orderby')) {
            [$column, $dir] = explode(' ', $request->orderby);
            $query->orderBy($column, $dir);
        } else {
            $query->orderBy('id', 'desc');
        }

        $perPage = $request->get('pagesize', 20);
        $data = $query->paginate($perPage);

        return response()->json($data);
    }
}
