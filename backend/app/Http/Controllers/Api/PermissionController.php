<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;

class PermissionController extends Controller
{
    /**
     * قائمة كل الصلاحيات المتاحة في النظام (لعرضها عند تعديل صلاحيات دور معيّن)
     */
    public function index()
    {
        return response()->json(Permission::orderBy('group')->orderBy('name')->get());
    }
}
