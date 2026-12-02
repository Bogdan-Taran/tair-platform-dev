<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\DocumentTemplate;
use App\Models\SignedDocument;
use App\Models\User;
use App\Support\DocumentSnapshot;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function registry(Request $request): View
    {
        $filters = $this->registryFilters($request);
        $documents = $this->registryQuery($filters)->paginate(20)->withQueryString();

        return view('admin.documents', compact('documents', 'filters'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->registryFilters($request);
        $query = $this->registryQuery($filters);
        AuditLog::record('document_registry.exported', 'signed_document', details: [
            'filters' => array_keys(array_filter($filters)),
        ]);

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Номер', 'Тип', 'Статус', 'Субъект', 'Подписант', 'Подтверждён', 'Способ'], ';', '"', '');

            foreach ($query->lazy(250) as $document) {
                $row = [
                    $document->snapshot['number'] ?? (string)$document->id,
                    $document->kind === 'contract' ? 'Договор' : 'Согласие на ПДн',
                    $document->statusLabel(),
                    $document->athleteName(),
                    $document->signerName(),
                    $document->signed_at->copy()->setTimezone(config('documents.club_timezone'))->format('d.m.Y H:i:s'),
                    $document->confirmationMethodLabel(),
                ];
                $row = array_map(static fn(string $value): string => preg_match('/^\s*[=+@-]|^[\t\r\n]/u', $value) ? "'" . $value : $value, $row);
                fputcsv($output, $row, ';', '"', '');
            }

            fclose($output);
        }, 'tair-documents.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function registryFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'kind' => ['nullable', Rule::in(['contract', 'consent'])],
            'status' => ['nullable', Rule::in(['active', 'expired', 'revoked'])],
            'method' => ['nullable', Rule::in(array_keys(SignedDocument::CONFIRMATION_METHODS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'sort' => ['nullable', Rule::in(['signed', 'updated', 'status'])],
        ]);
    }

    /** @return Builder<SignedDocument> */
    private function registryQuery(array $filters): Builder
    {
        $query = SignedDocument::with(['user', 'child']);
        foreach (['kind' => 'kind', 'method' => 'confirmation_method'] as $filter => $column) {
            if (!empty($filters[$filter])) {
                $query->where($column, $filters[$filter]);
            }
        }

        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $phone = preg_match('/^[+\d()\s-]+$/D', $search) ? preg_replace('/\D/', '', $search) : '';
            $terms = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY);
            $nameMatches = static function (Builder $people) use ($terms): void {
                foreach ($terms as $term) {
                    $people->where(fn(Builder $names) => $names->whereLike('lastname', '%' . $term . '%')
                        ->orWhereLike('firstname', '%' . $term . '%')->orWhereLike('patronymic', '%' . $term . '%'));
                }
            };
            $query->where(function (Builder $documents) use ($phone, $nameMatches) {
                if ($phone !== '') {
                    $documents->whereHas('user', fn(Builder $people) => $people->whereLike('phone', '%' . $phone . '%'));
                } else {
                    $documents->whereHas('child', $nameMatches)
                        ->orWhere(fn(Builder $self) => $self->whereNull('child_id')->whereHas('user', $nameMatches));
                }
            });
        }

        $now = now();
        match ($filters['status'] ?? null) {
            'active' => $query->activeAt($now),
            'expired' => $query->whereNull('revoked_at')->where('expires_at', '<=', $now),
            'revoked' => $query->whereNotNull('revoked_at'),
            default => null,
        };

        foreach (['from' => '>=', 'to' => '<'] as $filter => $operator) {
            if (!empty($filters[$filter])) {
                $boundary = Carbon::parse($filters[$filter], config('documents.club_timezone'))->startOfDay();
                if ($filter === 'to') {
                    $boundary->addDay();
                }
                $query->where('signed_at', $operator, $boundary->setTimezone(config('app.timezone')));
            }
        }

        if (($filters['sort'] ?? null) === 'status') {
            $query->orderByRaw('CASE WHEN revoked_at IS NOT NULL THEN 0 WHEN expires_at <= ? THEN 1 ELSE 2 END', [$now]);
        }

        return $query->latest(($filters['sort'] ?? null) === 'updated' ? 'updated_at' : 'signed_at')->latest('id');
    }

    public function index(Request $request): View
    {
        $templates = DocumentTemplate::whereNotNull('published_at')->orderByDesc('id')->get()->unique('kind');
        $documents = SignedDocument::with(['child', 'user'])->where('user_id', $request->user()->id)
            ->orderBy('subject_key')->latest('signed_at')->latest('id')->paginate(20);
        $documentGroups = $documents->getCollection()->groupBy('subject_key');
        $legacyContracts = $request->user()->contracts()->whereDoesntHave('signedDocument')->latest('sign_date')->get();

        return view('documents', compact('templates', 'documents', 'documentGroups', 'legacyContracts'));
    }

    public function preview(Request $request, DocumentTemplate $template): View
    {
        abort_unless($template->published_at, 404);
        $data = $request->validate(['child_id' => ['nullable', 'integer'], 'representation' => ['nullable', 'string', 'max:500']]);
        $children = $request->user()->children()->whereNull('athlete_user_id')->whereNull('archived_at')->where('birthdate', '>', Child::majorityCutoff())->with('branch')->get();
        $child = empty($data['child_id']) ? null : $request->user()->children()->whereNull('athlete_user_id')->whereNull('archived_at')->findOrFail($data['child_id']);
        abort_if($child?->isAdult(), 403);
        $representation = $data['representation'] ?? null;
        $athleteCard = $child ?? $request->user()->athleteCard;
        $snapshot = DocumentSnapshot::build($template, $request->user(), $child, $representation, $athleteCard);
        $previous = $template->kind === 'contract'
            ? $this->athleteContracts($request->user(), $child, $athleteCard)->latest('id')->first()
            : null;
        $checksum = DocumentSnapshot::checksum($snapshot, $previous?->id);

        return view('documents.preview', compact('template', 'children', 'child', 'representation', 'snapshot', 'checksum'));
    }

    public function store(Request $request, DocumentTemplate $template): RedirectResponse
    {
        abort_unless($template->published_at, 404);
        if (!config('documents.signing_enabled')) {
            return back()->withErrors(['agreement' => 'Подписание станет доступно после утверждения способа подтверждения клубом.']);
        }
        $data = $request->validate(['agreement' => ['accepted'], 'preview_checksum' => ['required', 'string', 'size:64'], 'child_id' => ['nullable', 'integer'], 'representation' => ['nullable', 'string', 'max:500']]);
        $document = DB::transaction(function () use ($request, $template, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $child = empty($data['child_id']) ? null : $user->children()->whereNull('athlete_user_id')->whereNull('archived_at')->lockForUpdate()->findOrFail($data['child_id']);
            abort_if($child?->isAdult(), 403);
            if ($child && empty($data['representation'])) {
                throw ValidationException::withMessages(['representation' => 'Укажите основание законного представительства.']);
            }
            $athleteCard = $child ?? $user->athleteCard()->lockForUpdate()->first();
            if ($template->kind === 'contract') {
                abort_if($athleteCard?->archived_at, 409);
            }
            $subject = $child ? 'child:' . $child->id : 'self';
            $previous = null;
            if ($template->kind === 'contract') {
                $contracts = $this->athleteContracts($user, $child, $athleteCard);
                $existing = (clone $contracts)->activeAt(now())->latest('id')->lockForUpdate()->first();
                $previous = $contracts->latest('id')->lockForUpdate()->first();
            } else {
                $existing = SignedDocument::where('user_id', $user->id)
                    ->where('document_template_id', $template->id)->where('subject_key', $subject)->first();
            }

            if ($existing) {
                if ($existing->user_id !== $user->id) {
                    throw ValidationException::withMessages(['agreement' => 'У спортсмена уже есть действующий договор.']);
                }

                return $existing;
            }
            if ($template->kind === 'contract' && !$user->passportDetail) {
                throw ValidationException::withMessages(['agreement' => 'Сначала заполните паспортные данные в профиле.']);
            }
            $snapshot = DocumentSnapshot::build($template, $user, $child, $data['representation'] ?? null, $athleteCard);
            if (!hash_equals(DocumentSnapshot::checksum($snapshot, $previous?->id), $data['preview_checksum'])) {
                throw ValidationException::withMessages(['agreement' => 'Данные изменились. Обновите предварительный просмотр документа перед подтверждением.']);
            }
            $signedAt = now();
            $reference = $signedAt->format('Ymd') . '-' . $user->id . '-' . Str::upper(Str::random(8));
            $snapshot['body'] = str_replace('Номер будет присвоен при подтверждении', $reference, $snapshot['body']);
            $snapshot['number'] = $reference;
            $document = SignedDocument::create(['user_id' => $user->id, 'document_template_id' => $template->id, 'child_id' => ($template->kind === 'contract' ? $athleteCard : $child)?->id, 'subject_key' => $subject,
                'kind' => $template->kind, 'title' => $template->title, 'version' => $template->version, 'snapshot' => $snapshot, 'checksum' => hash('sha256', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
                'confirmation_method' => 'authenticated_checkbox', 'ip_address' => $request->ip(), 'signed_at' => $signedAt, 'expires_at' => $template->expiresAt($signedAt)]);
            if ($template->kind === 'contract') {
                $contract = $user->contracts()->create(['sign_date' => $document->signed_at, 'ip_address' => $request->ip()]);
                $document->update(['contract_id' => $contract->id]);
            }
            AuditLog::record('document.confirmed', 'signed_document', $document->id);

            return $document;
        });

        return redirect()->route('documents.show', $document)->with('status', 'Подтверждение сохранено.');
    }

    /** @return Builder<SignedDocument> */
    private function athleteContracts(User $user, ?Child $child, ?Child $athleteCard): Builder
    {
        $contracts = SignedDocument::where('kind', 'contract');

        if ($child) {
            return $contracts->where('child_id', $child->id);
        }

        return $contracts->where(function (Builder $query) use ($user, $athleteCard): void {
            $query->where(fn(Builder $self) => $self->where('user_id', $user->id)->where('subject_key', 'self'));
            if ($athleteCard) {
                $query->orWhere('child_id', $athleteCard->id);
            }
        });
    }

    private function authorizeDocument(Request $request, SignedDocument $document): void
    {
        abort_unless($document->user_id === $request->user()->id || $request->user()->canManageClub(), 404);
    }

    public function show(Request $request, SignedDocument $document): View
    {
        $this->authorizeDocument($request, $document);

        return view('documents.show', compact('document'));
    }

    public function pdf(Request $request, SignedDocument $document): Response
    {
        $this->authorizeDocument($request, $document);
        $options = new Options;
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot(base_path('vendor/dompdf/dompdf'));
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('documents.pdf', compact('document'))->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        AuditLog::record('document.downloaded', 'signed_document', $document->id);

        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => $disposition . '; filename="tair-document-' . $document->id . '.pdf"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function revoke(Request $request, SignedDocument $document): RedirectResponse
    {
        $this->authorizeDocument($request, $document);
        abort_unless($document->kind === 'consent' || $request->user()->canManageClub(), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($document, $data) {
            $document = SignedDocument::lockForUpdate()->findOrFail($document->id);
            if (!$document->revoked_at) {
                $document->forceFill(['revoked_at' => now(), 'revocation_reason' => $data['reason']])->save();
                AuditLog::record('document.revoked', 'signed_document', $document->id);
            }
        });

        return back()->with('status', 'Статус документа изменён. Сохранённый экземпляр оставлен в истории.');
    }
}
