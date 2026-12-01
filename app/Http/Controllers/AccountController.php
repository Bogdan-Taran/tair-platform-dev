<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\DocumentTemplate;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function dashboard()
    {
        $current_user = auth()->user();
        if ($current_user->canManageClub()) {
            return redirect()->route('admin.dashboard');
        }
        if ($current_user->hasRole('trainer')) {
            return redirect()->route('coach.athletes');
        }
        if (! $current_user->can('show my children')) {
            abort(403, 'У вас нет прав для просмотра списка детей');
        }
        $user_children = $current_user->children()->whereNull('athlete_user_id')->get();
        $athleteCard = $current_user->athleteCard()->with('currentEnrollment.trainingGroup.lessons')->first();

        return view('dashboard', compact('current_user', 'user_children', 'athleteCard'));
    }

    public function documents()
    {
        $user = auth()->user();
        $user_contracts = $user->contracts;

        return view('documents', compact('user', 'user_contracts'));
    }

    public function signContract()
    {
        $template = DocumentTemplate::where('kind', 'contract')->whereNotNull('published_at')->latest('id')->first();

        return $template ? redirect()->route('documents.preview', $template) : view('documents.unavailable');
    }

    public function addChild(Request $request)
    {
        return view('add-child');
    }

    public function storeChild(Request $request)
    {
        $validateData = $request->validate([
            'firstname' => 'required|string|max:255|min:3',
            'lastname' => 'required|string|max:255|min:3',
            'patronymic' => 'required|string|max:255|min:3',
            'birthdate' => 'required|date|before:today|',
            'branch_id' => 'required|integer',
        ]);

        //        Child::create($request->all());
        auth()->user()->children()->create($validateData);

        return redirect()->route('dashboard')->with('status', 'Ребёнок добавлен!');
    }
}
