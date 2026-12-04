<?php

namespace App\Http\Controllers;

use App\Models\AthleteInvitation;
use App\Models\AuditLog;
use App\Models\Child;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AthleteInvitationController extends Controller
{
    public function store(Request $request, Child $child): RedirectResponse
    {
        $actor = $request->user();
        $claim = $child->user_id === null && $actor->canManageClub();
        abort_unless($claim || $child->user_id === $actor->id, 404);
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower($data['email']);
        if ($email === Str::lower($actor->email)) {
            throw ValidationException::withMessages(['email' => 'Укажите адрес спортсмена.']);
        }

        $token = Str::random(64);
        $invitation = DB::transaction(function () use ($actor, $child, $email, $token, $claim): AthleteInvitation {
            $child = Child::lockForUpdate()->findOrFail($child->id);
            abort_unless($claim ? $child->user_id === null : $child->user_id === $actor->id && $child->isAdult(), 403);
            abort_if($child->athlete_user_id || $child->archived_at, 403);
            $child->invitations()->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $invitation = $child->invitations()->create([
                'purpose' => $claim ? ($child->isAdult() ? 'claim_adult' : 'claim_minor') : 'transfer',
                'email' => $email,
                'invited_by' => $actor->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(7),
            ]);
            AuditLog::record($claim ? 'athlete.claim_invited' : 'athlete.transfer_invited', 'child', $child->id, ['invitation_id' => $invitation->id]);

            return $invitation;
        });

        try {
            $link = route('athlete-invitation.show', $token);
            Mail::raw("Вас пригласили получить доступ к карточке спортсмена ТАИР. Ссылка действует семь дней.\n\n".$link, function ($message) use ($email): void {
                $message->to($email)->subject('Приглашение в личный кабинет ТАИР');
            });
        } catch (Throwable $exception) {
            $invitation->update(['revoked_at' => now()]);
            report($exception);

            return back()->withErrors(['email' => 'Приглашение не удалось доставить. Попробуйте отправить его позже.']);
        }

        return back()->with('status', 'Приглашение отправлено.');
    }

    public function show(Request $request, string $token): RedirectResponse|Response
    {
        $invitation = $this->invitation($token);
        if (! $request->user()) {
            $request->session()->put('url.intended', route('athlete-invitation.show', $token));

            return redirect()->route(config('auth.email_verification_required') ? 'email-code.create' : 'login');
        }
        $recipient = $request->user();
        if (! $recipient->hasVerifiedEmail() && Str::lower($recipient->email) === $invitation->email) {
            $request->session()->put('url.intended', route('athlete-invitation.show', $token));

            return redirect()->route('verification.notice');
        }

        $this->authorizeRecipient($recipient, $invitation);

        $athlete = Child::findOrFail($invitation->child_id);
        $representativeClaim = $invitation->purpose === 'claim_minor';

        return response()->view('auth.athlete-invitation', compact('token', 'representativeClaim'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->invitation($token);
        $request->validate(['agreement' => ['accepted']]);
        $athlete = DB::transaction(function () use ($request, $invitation): Child {
            $recipient = User::lockForUpdate()->findOrFail($request->user()->id);
            $athlete = Child::lockForUpdate()->findOrFail($invitation->child_id);
            $invitation = AthleteInvitation::lockForUpdate()->findOrFail($invitation->id);
            abort_unless($invitation->canBeAccepted(), 404);
            $this->authorizeRecipient($recipient, $invitation);
            $claim = $invitation->purpose !== 'transfer';
            abort_if($athlete->archived_at || $athlete->athlete_user_id, 409);
            abort_unless($claim ? $athlete->user_id === null : $athlete->isAdult() && $athlete->user_id === $invitation->invited_by, 409);
            $ownCard = $athlete->isAdult();
            abort_if($claim && ($invitation->purpose === 'claim_adult') !== $ownCard, 409);
            if ($ownCard && $recipient->athleteCard()->exists()) {
                throw ValidationException::withMessages(['agreement' => 'У вас уже есть карточка спортсмена. Обратитесь в клуб, чтобы сохранить обе истории.']);
            }

            $athlete->forceFill([
                'user_id' => $recipient->id,
                'athlete_user_id' => $ownCard ? $recipient->id : null,
                'representation_confirmed_at' => $ownCard ? $athlete->representation_confirmed_at : now(),
            ])->save();
            $invitation->update(['accepted_at' => now()]);
            AuditLog::record($claim ? 'athlete.claim_accepted' : 'athlete.transfer_accepted', 'child', $athlete->id, [
                'invited_by' => $invitation->invited_by, 'invitation_id' => $invitation->id,
            ]);

            return $athlete;
        });

        return redirect()->route('children.edit', $athlete)->with('status', 'Карточка спортсмена передана.');
    }

    private function invitation(string $token): AthleteInvitation
    {
        $invitation = AthleteInvitation::where('token_hash', hash('sha256', $token))->firstOrFail();
        abort_unless($invitation->canBeAccepted(), 404);

        return $invitation;
    }

    private function authorizeRecipient(User $recipient, AthleteInvitation $invitation): void
    {
        abort_unless(! $recipient->blocked_at && $recipient->hasVerifiedEmail() && Str::lower($recipient->email) === $invitation->email
            && $recipient->birthdate <= Child::majorityCutoff(), 403);
    }
}
