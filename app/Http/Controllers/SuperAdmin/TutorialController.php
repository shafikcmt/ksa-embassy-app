<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tutorial;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Super Admin → Tutorials: video links and the pages they appear on. */
class TutorialController extends Controller
{
    public function index()
    {
        $tutorials = Tutorial::orderBy('sort_order')->orderBy('id')->get();

        return view('super-admin.tutorials.index', [
            'tutorials' => $tutorials,
            'extensionReady' => $tutorials->contains(fn ($t) => $t->is_active && in_array(Tutorial::EXTENSION, $t->placements ?? [], true)),
        ]);
    }

    public function create(Request $request)
    {
        $placement = (string) $request->query('placement');

        return view('super-admin.tutorials.form', ['tutorial' => new Tutorial([
            'title' => $placement === Tutorial::EXTENSION ? 'How to install the browser extension' : null,
            'placements' => isset(Tutorial::PLACEMENTS[$placement]) ? [$placement] : [],
            'is_active' => true,
        ])]);
    }

    public function store(Request $request)
    {
        Tutorial::create($this->validated($request));

        return redirect()->route('super-admin.tutorials.index')->with('success', 'Tutorial added.');
    }

    public function edit(Tutorial $tutorial)
    {
        return view('super-admin.tutorials.form', compact('tutorial'));
    }

    public function update(Request $request, Tutorial $tutorial)
    {
        $tutorial->update($this->validated($request));

        return redirect()->route('super-admin.tutorials.index')->with('success', 'Tutorial saved.');
    }

    public function destroy(Tutorial $tutorial)
    {
        $tutorial->delete();

        return redirect()->route('super-admin.tutorials.index')->with('success', 'Tutorial deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'        => 'required|string|max:150',
            'description'  => 'nullable|string|max:500',
            'video_url'    => 'required|url:http,https|max:500',
            'placements'   => 'nullable|array',
            'placements.*' => ['string', Rule::in(array_keys(Tutorial::PLACEMENTS))],
            'sort_order'   => 'nullable|integer|min:0|max:9999',
        ]);

        // Unticked boxes send nothing.
        return ['placements' => array_values($data['placements'] ?? []), 'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active')] + $data;
    }
}
