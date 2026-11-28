<?php

namespace App\Http\Controllers;

use App\Models\Child;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoachController extends Controller
{
    public function index(Request $request): View
    {
        $athletes = Child::visibleToCoach($request->user())->with('currentEnrollment.trainingGroup')
            ->orderBy('lastname')->orderBy('firstname')->paginate(25);

        return view('coach.index', compact('athletes'));
    }

    public function show(Request $request, Child $child): View
    {
        $child = Child::visibleToCoach($request->user())->with('currentEnrollment.trainingGroup.lessons')->findOrFail($child->id);
        $measurements = $child->measurements()->paginate(10);

        return view('coach.show', ['child' => $child, 'measurements' => $measurements, 'canMeasure' => true]);
    }
}
