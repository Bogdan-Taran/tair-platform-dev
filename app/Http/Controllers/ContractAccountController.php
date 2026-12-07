<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Contract;
use App\Models\User;
use App\Support\ConsentText;
use App\Support\ContractInput;
use App\Support\ContractText;
use App\Support\EmailCodes;
use Dompdf\Dompdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

class ContractAccountController extends Controller
{
    public function __construct(private EmailCodes $codes) {}

    public function dashboard(Request $request): RedirectResponse
    {
        return to_route($request->user()->isAdmin() ? 'admin.documents' : 'profile.edit');
    }

    public function profile(Request $request): View
    {
        return view('contracts.profile', [
            'user' => $request->user(), 'emailFlow' => $this->codes->flow($request, 'email_change'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        ContractInput::normalize($request);
        $data = ContractInput::validate($request, [
            ...ContractInput::contactRules($user), 'full_name' => ContractInput::nameRules(),
            'birth_date' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after_or_equal:1900-01-01'],
        ]);
        $updates = [...ContractInput::name($data['full_name']), 'phone' => $data['phone'], 'birth_date' => $data['birth_date'] ?? null];
        if ($data['email'] !== $user->email) {
            $this->codes->begin($request, 'email_change', $data['email'], [
                'user_id' => $user->id, 'updates' => $updates, 'old_email' => $user->email,
            ]);

            return to_route('profile.edit')->with('status', 'Подтвердите новый адрес кодом из письма.');
        }

        $request->session()->forget('contracts.codes.email_change');
        $this->saveUser($user, $updates);

        return to_route('profile.edit')->with('status', 'Профиль обновлён.');
    }

    public function confirmEmail(Request $request): RedirectResponse
    {
        $this->codes->confirm($request, 'email_change', function (array $data, string $email) use ($request): void {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->id === $data['user_id'], 403);
            if ($data['old_email'] !== $user->email) {
                throw ValidationException::withMessages(['code' => 'Почта уже изменилась. Откройте редактирование профиля заново.']);
            }

            try {
                $user->update([...$data['updates'], 'email' => $email, 'email_verified_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['code' => 'Телефон или почта уже используются другим аккаунтом.']);
            }

            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        });

        return to_route('profile.edit')->with('status', 'Профиль и электронная почта обновлены.');
    }

    public function resendEmail(Request $request): RedirectResponse
    {
        abort_unless(($this->codes->flow($request, 'email_change')['data']['user_id'] ?? null) === $request->user()->id, 404);
        $this->codes->resend($request, 'email_change');

        return to_route('profile.edit')->with('status', 'Мы отправили новый код подтверждения.');
    }

    public function cancelEmail(Request $request): RedirectResponse
    {
        $request->session()->forget('contracts.codes.email_change');

        return to_route('profile.edit');
    }

    public function children(Request $request, ?Child $child = null): View
    {
        abort_if($child && $child->parent_id !== $request->user()->id, 404);

        return view('contracts.children', ['children' => $request->user()->children()->orderBy('lastname')->orderBy('firstname')->get(), 'editing' => $child]);
    }

    public function saveChild(Request $request, ?Child $child = null): RedirectResponse
    {
        $user = $request->user();
        abort_if($child && $child->parent_id !== $user->id, 404);
        if ($child && $child->birth_date->age >= 18) {
            throw ValidationException::withMessages(['child_birth_date' => 'Редактирование карточки совершеннолетнего спортсмена недоступно.']);
        }

        ContractInput::normalize($request);
        $data = ContractInput::validate($request, [
            'child_name' => ContractInput::nameRules(),
            'child_birth_date' => ['bail', 'required', 'date_format:Y-m-d', 'after:'.now()->subYears(18)->toDateString(), 'before_or_equal:today'],
        ]);
        $attributes = [...ContractInput::name($data['child_name']), 'birth_date' => $data['child_birth_date']];
        try {
            if ($child) {
                $child->update($attributes);
            } else {
                $user->children()->create($attributes);
            }
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['child_name' => 'Карточка ребёнка с таким ФИО и датой рождения уже есть.']);
        }

        return to_route('children.index')->with('status', $child ? 'Карточка ребёнка обновлена.' : 'Карточка ребёнка добавлена.');
    }

    public function documents(Request $request): View
    {
        $user = $request->user();
        $signed = DB::table('contracts')->where('signer_id', $user->id)->whereNotNull('signed_at')
            ->join('contract_template_versions as version', 'version.id', '=', 'contracts.template_version_id')
            ->join('contract_details as details', 'details.contract_id', '=', 'contracts.id')
            ->select('contracts.*', 'version.name', 'version.version_no', 'version.template_id',
                'details.child_firstname', 'details.child_lastname', 'details.child_patronymic',
                'details.signer_firstname', 'details.signer_lastname', 'details.signer_patronymic')
            ->orderByDesc('contracts.signed_at')->get();
        $active = $signed->filter(fn ($row) => Carbon::parse($row->expires_at)->isFuture())
            ->mapWithKeys(fn ($row) => [$row->template_id.':'.($row->child_id ?? 0) => true]);
        $versions = DB::table('contract_template_versions')->whereNull('retired_at')->orderByDesc('published_at')->get();
        $athletes = $user->children()->where('birth_date', '>', now()->subYears(18)->toDateString())->get()
            ->mapWithKeys(fn (Child $child) => [$child->id => $child->fullName()])->prepend($user->fullName(), 0);
        $available = $versions->flatMap(fn ($version) => $athletes->filter(fn ($name, $id) => ! $active->has($version->template_id.':'.$id))
            ->map(fn ($name, $id) => ['version' => $version, 'name' => $name, 'child' => $id])->values());
        $consents = DB::table('consents')->where('user_id', $user->id)->orderByDesc('accepted_at')->get();

        return view('contracts.documents', compact('available', 'signed', 'consents'));
    }

    public function signed(Request $request, Contract $contract): View
    {
        $this->authorizeDocument($request, $contract);

        return view('contracts.signed', ['contract' => $contract]);
    }

    public function document(Request $request, Contract $contract): View
    {
        $this->authorizeDocument($request, $contract);

        return view('contracts.document', $this->contractDocument($contract));
    }

    public function pdf(Request $request, Contract $contract): Response
    {
        $this->authorizeDocument($request, $contract);
        $document = $this->contractDocument($contract);
        $filename = str_replace(' ', '_', $document['signer']).'_ДоговорНаОказаниеПлатныхУслугТАИР_'.$contract->signed_at->format('d.m.Y').'.pdf';

        return $this->download($document, $filename);
    }

    public function consent(Request $request, int $consent): View
    {
        return view('contracts.document', $this->consentDocument($request, $consent));
    }

    public function consentPdf(Request $request, int $consent): Response
    {
        $document = $this->consentDocument($request, $consent);
        $filename = str_replace(' ', '_', $document['signer']).'_СогласиеНаОбработкуПДн_'.ContractText::date($document['signedAt']).'.pdf';

        return $this->download($document, $filename);
    }

    public function policy(?int $version = null): View
    {
        $consent = $version ? DB::table('consent_versions')->find($version) : ConsentText::active()->first();

        return view('contracts.policy', compact('consent'));
    }

    private function saveUser(User $user, array $data): void
    {
        try {
            $user->update($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['phone' => 'Этот номер телефона уже используется.']);
        }
    }

    private function authorizeDocument(Request $request, Contract $contract): void
    {
        $user = $request->user();
        $guest = $request->session()->get('contracts.guest_document');
        $allowed = $user ? ($contract->signer_id === $user->id || $user->isAdmin())
            : ($guest && $guest['id'] === $contract->id && $guest['expires'] >= now()->timestamp);
        abort_unless($contract->signed_at && $allowed, 404);
    }

    private function contractDocument(Contract $contract): array
    {
        $version = DB::table('contract_template_versions')->find($contract->template_version_id);
        $details = DB::table('contract_details')->where('contract_id', $contract->id)->first();
        $signer = ContractText::fullName($details, 'signer_');

        return [
            'title' => $version->name, 'versionNo' => $version->version_no, 'body' => $contract->signed_text,
            'signedAt' => $contract->signed_at->toDateTimeString(), 'expiresAt' => $contract->expires_at->toDateTimeString(),
            'number' => $contract->contract_no, 'signer' => $signer, 'athlete' => ContractText::fullName($details, 'child_') ?: $signer,
            'download' => route('documents.pdf', $contract), 'status' => $contract->status(),
        ];
    }

    private function consentDocument(Request $request, int $id): array
    {
        $consent = DB::table('consents')->where('consents.id', $id)->join('consent_versions as version', 'version.id', '=', 'consents.consent_version_id')
            ->select('consents.*', 'version.body', 'version.version_no')->first();
        abort_unless($consent && ($consent->user_id === $request->user()->id || $request->user()->isAdmin()), 404);

        $signer = ContractText::fullName($consent);
        $details = $consent->contract_id ? DB::table('contract_details')->where('contract_id', $consent->contract_id)->first() : null;

        return [
            'title' => 'Согласие на обработку персональных данных', 'versionNo' => $consent->version_no, 'body' => $consent->body,
            'signedAt' => $consent->accepted_at, 'expiresAt' => null, 'number' => null, 'signer' => $signer,
            'athlete' => $details ? (ContractText::fullName($details, 'child_') ?: $signer) : $signer,
            'download' => route('consents.pdf', $id), 'status' => 'active',
        ];
    }

    private function download(array $document, string $filename): Response
    {
        $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]);
        $pdf->loadHtml(view('contracts.pdf', $document)->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        $disposition = HeaderUtils::makeDisposition('attachment', $filename, 'TAIR_Document_'.ContractText::date($document['signedAt']).'.pdf');

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => $disposition, 'Cache-Control' => 'private, no-store']);
    }
}
