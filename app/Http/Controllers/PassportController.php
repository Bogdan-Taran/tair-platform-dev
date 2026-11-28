<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PassportController extends Controller
{
    public function edit()
    {
        $passport = auth()->user()->passportDetail;

        return view('passport.edit', compact('passport'));
    }

    public function showForStaff(User $user): Response
    {
        $passport = $user->passportDetail;
        abort_unless($passport, 404);
        AuditLog::record('passport.viewed', 'user', $user->id);

        return response()->view('admin.users.passport', ['person' => $user, 'passport' => $passport])
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'series' => 'required|string|max:4|min:4|regex:/^[0-9]{4}$/',
            'number' => 'required|string|max:6|min:6|regex:/^[0-9]{6}$/',
            'issue_date' => 'required|date',
            'issue_by' => 'required|string|max:500|min:10',
            'address' => 'required|string|max:500|min:10',
        ],
            [
                'series.regex' => 'Серия паспорта должна состоять из 4 цифр.',
                'number.regex' => 'Номер паспорта должен состоять из 6 цифр.',
            ]
        );
        auth()->user()->passportDetail()->updateOrCreate(
            ['user_id' => auth()->id()],
            $validated
        );

        return redirect()->route('documents')->with('status', 'Паспортные данные успешно сохранены!');
    }
}
