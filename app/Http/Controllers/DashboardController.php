<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        $totalDocuments = 0;
        $documentCounts = [];
        $recentDocuments = new Collection();

        foreach (config('cmf.documents', []) as $type => $meta) {
            $model = $meta['model'];
            $documentCounts[$type] = $model::count();
            $totalDocuments += $documentCounts[$type];

            foreach ($model::orderByDesc('created_at')->limit(5)->get() as $document) {
                $document->module_type = $type;
                $document->module_title = $meta['short_title'];
                $recentDocuments->push($document);
            }
        }

        $recentDocuments = $recentDocuments->sortByDesc('created_at')->take(5)->values();
        $activeMembers = User::where('status_hapus', false)->where('freeze', false)->count();

        return view('dashboard.index', compact('totalDocuments', 'documentCounts', 'recentDocuments', 'activeMembers'));
    }
}

