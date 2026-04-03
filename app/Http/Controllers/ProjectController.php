<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    private $storageFile = 'projects.json';

   private function getProjects()
{
    $seed = [
        [
            'id' => (string) Str::uuid(),
            'title_fr' => 'Pergola en Aluminium',
            'title_en' => 'Aluminum Pergola',
            'title_ar' => 'برجولة ألمنيوم',
            'type' => 'pergola',
            'image' => '/images/pergola1.jpg',
        ],
        [
            'id' => (string) Str::uuid(),
            'title_fr' => "Garde-corps en verre",
            'title_en' => 'Glass Railing',
            'title_ar' => 'حاجز زجاجي',
            'type' => 'glass_railing',
            'image' => '/images/pergola6.jpg',
        ],
        [
            'id' => (string) Str::uuid(),
            'title_fr' => 'Vitrine en aluminium',
            'title_en' => 'Aluminum Showcase',
            'title_ar' => 'واجهة ألمنيوم',
            'type' => 'showcase',
            'image' => '/images/pergola3.jpg',
        ],
        [
            'id' => (string) Str::uuid(),
            'title_fr' => "Voile d'ombrage",
            'title_en' => 'Shade Sail',
            'title_ar' => 'قماش التظليل',
            'type' => 'shade_sail',
            'image' => '/images/voile2.jpg',
        ],
        [
            'id' => (string) Str::uuid(),
            'title_fr' => 'Toiture et pergola rétractable',
            'title_en' => 'Retractable roof and pergola',
            'title_ar' => 'سقف قابل للسحب وبرجولة',
            'type' => 'retractable_roof',
            'image' => '/images/voile4.jpg',
        ],
    ];

    if (!Storage::disk('local')->exists($this->storageFile)) {
        Storage::disk('local')->put(
            $this->storageFile,
            json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        return $seed;
    }

    $content = Storage::disk('local')->get($this->storageFile);
    $projects = json_decode($content, true);

    if (!is_array($projects) || count($projects) === 0) {
        Storage::disk('local')->put(
            $this->storageFile,
            json_encode($seed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        return $seed;
    }

    return $projects;
}

    private function saveProjects($projects)
    {
        Storage::put(
            $this->storageFile,
            json_encode(array_values($projects), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    public function index()
    {
        return response()->json($this->getProjects());
    }

    public function store(Request $request)
    {
        if (!$request->bearerToken()) {
            return response()->json(['error' => 'Unauthorized'], 401);
}
        $request->validate([
            'title_fr' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'type' => 'required|string|max:100',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $projects = $this->getProjects();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('projects', 'public');
        }

        $newProject = [
            'id' => (string) Str::uuid(),
            'title_fr' => $request->input('title_fr'),
            'title_en' => $request->input('title_en', $request->input('title_fr')),
            'title_ar' => $request->input('title_ar', $request->input('title_fr')),
            'type' => $request->input('type'),
            'image' => $imagePath,
        ];

        $projects[] = $newProject;
        $this->saveProjects($projects);

        return response()->json($newProject, 201);
    }

    public function update(Request $request, $id)
{
    $request->validate([
        'title_fr' => 'required|string|max:255',
        'title_en' => 'required|string|max:255',
        'title_ar' => 'required|string|max:255',
        'type' => 'required|string|max:100',
        'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
    ]);

    $projects = $this->getProjects();

    foreach ($projects as &$project) {
        if ($project['id'] === $id) {
            $project['title_fr'] = $request->input('title_fr');
            $project['title_en'] = $request->input('title_en');
            $project['title_ar'] = $request->input('title_ar');
            $project['type'] = $request->input('type');
            $project['cssClass'] = $request->input('cssClass', $project['cssClass'] ?? 'pergola');

            if ($request->hasFile('image')) {
                if (!empty($project['image']) && Storage::disk('public')->exists($project['image'])) {
                    Storage::disk('public')->delete($project['image']);
                }

                $project['image'] = $request->file('image')->store('projects', 'public');
            }

            $this->saveProjects($projects);
            return response()->json($project);
        }
    }

    return response()->json(['error' => 'Not found'], 404);
}

   public function destroy($id)
{
    $projects = $this->getProjects();
    $projectToDelete = null;

    foreach ($projects as $project) {
        if ($project['id'] === $id) {
            $projectToDelete = $project;
            break;
        }
    }

    if (!$projectToDelete) {
        return response()->json(['error' => 'Not found'], 404);
    }

    if (!empty($projectToDelete['image']) && Storage::disk('public')->exists($projectToDelete['image'])) {
        Storage::disk('public')->delete($projectToDelete['image']);
    }

    $filtered = array_filter($projects, function ($p) use ($id) {
        return $p['id'] !== $id;
    });

    $this->saveProjects($filtered);

    return response()->json(['message' => 'Deleted']);
}

    public function login(Request $request)
    {
        $email = $request->input('email');
        $password = $request->input('password');

        if ($email === 'admin@prometo.com' && $password === 'password') {
            return response()->json(['token' => 'secret-admin-token']);
        }

        return response()->json(['error' => 'Invalid credentials'], 401);
    }
}