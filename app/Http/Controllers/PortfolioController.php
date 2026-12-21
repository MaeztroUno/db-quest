<?php

namespace App\Http\Controllers;

use App\Models\DeveloperProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortfolioController extends Controller
{
    public function index(): View
    {
        $projects = DeveloperProject::where('is_published', true)
            ->latest()
            ->get();

        return view('portfolio.index', compact('projects'));
    }

    public function download(DeveloperProject $project): StreamedResponse|RedirectResponse
    {
        abort_unless($project->is_published, 404);

        $project->increment('download_count');

        if ($project->file_path && Storage::disk('public')->exists($project->file_path)) {
            return Storage::disk('public')->download(
                $project->file_path,
                $project->file_name ?: "{$project->slug}.zip"
            );
        }

        if ($project->external_zip_url) {
            return redirect()->away($project->external_zip_url);
        }

        return back()->withErrors(['download' => 'Project archive file is currently unavailable.']);
    }
}
