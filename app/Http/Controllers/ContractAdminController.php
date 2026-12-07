<?php

namespace App\Http\Controllers;

use App\Support\ConsentText;
use App\Support\ContractInput;
use App\Support\ContractText;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContractAdminController extends Controller
{
    public function registry(Request $request): View
    {
        $filter = ContractInput::validate($request, [
            'q' => 'nullable|string|max:182', 'status' => 'nullable|in:pending,active,expired', 'sort' => 'nullable|in:date,name',
        ]);
        $contracts = DB::table('contracts as c')->join('contract_details as d', 'd.contract_id', '=', 'c.id')
            ->selectRaw("'contract' as kind, c.id, c.signed_at, d.signer_search, d.athlete_search,
                d.signer_firstname, d.signer_lastname, d.signer_patronymic,
                coalesce(d.child_firstname, d.signer_firstname) as athlete_firstname,
                coalesce(d.child_lastname, d.signer_lastname) as athlete_lastname,
                coalesce(d.child_patronymic, d.signer_patronymic) as athlete_patronymic,
                case when c.signed_at is null then 'pending' when c.expires_at <= ? then 'expired' else 'active' end as status", [now()]);
        $consents = DB::table('consents as c')->leftJoin('contract_details as d', 'd.contract_id', '=', 'c.contract_id')
            ->selectRaw("'consent' as kind, c.id, c.accepted_at as signed_at, c.name_search as signer_search,
                coalesce(d.athlete_search, c.name_search) as athlete_search,
                c.firstname as signer_firstname, c.lastname as signer_lastname, c.patronymic as signer_patronymic,
                coalesce(d.child_firstname, c.firstname) as athlete_firstname,
                coalesce(d.child_lastname, c.lastname) as athlete_lastname,
                coalesce(d.child_patronymic, c.patronymic) as athlete_patronymic, 'active' as status");
        $records = DB::query()->fromSub($contracts->unionAll($consents), 'registry');
        if (isset($filter['q'])) {
            $words = preg_split('/\s+/u', mb_strtolower($filter['q']), -1, PREG_SPLIT_NO_EMPTY);
            $records->where(function ($query) use ($words): void {
                foreach (['signer_search', 'athlete_search'] as $column) {
                    $query->orWhere(function ($name) use ($words, $column): void {
                        foreach ($words as $word) {
                            $name->whereRaw("$column like ? escape '!'", ['%'.strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']).'%']);
                        }
                    });
                }
            });
        }
        if (isset($filter['status'])) {
            $records->where('status', $filter['status']);
        }

        if (($filter['sort'] ?? 'date') === 'name') {
            $records->orderBy('athlete_search');
        } else {
            $records->orderByRaw('signed_at is null')->orderByDesc('signed_at');
        }

        $records = $records->orderByDesc('kind')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('contracts.registry', compact('records', 'filter'));
    }

    public function templates(): View
    {
        $versions = DB::table('contract_template_versions as versions')->select('versions.*')
            ->selectSub(DB::table('contracts')->whereColumn('template_version_id', 'versions.id')->selectRaw('count(*)'), 'contract_count')
            ->orderByRaw('retired_at is not null')->orderByDesc('id')->paginate(15);
        $consent = ConsentText::active()->first();

        return view('contracts.templates', compact('versions', 'consent'));
    }

    public function version(int $version): View
    {
        $version = $this->findVersion($version);
        $version->contract_count = DB::table('contracts')->where('template_version_id', $version->id)->count();

        return view('contracts.template-view', compact('version'));
    }

    public function editor(?int $version = null): View
    {
        $version = $version ? $this->findVersion($version) : null;
        abort_if($version?->retired_at, 409, 'Эта версия уже выведена из эксплуатации.');

        return view('contracts.template-editor', ['version' => $version, 'variables' => ContractText::VARIABLES]);
    }

    public function publish(Request $request, ?int $version = null): RedirectResponse
    {
        $data = ContractInput::validate($request, [
            'name' => 'required|string|max:255', 'body' => 'required|string|max:50000',
            'numbering_rule' => 'required|string|max:120', 'validity_days' => 'required|integer|min:1|max:3650',
            ...($version ? [] : ['version_no' => 'required|integer|min:1|max:1000000']),
        ]);
        $rule = $data['numbering_rule'];
        if (substr_count($rule, '{номер}') !== 1 || preg_match('/[{}]/u', str_replace(['{номер}', '{год}'], '', $rule))) {
            throw ValidationException::withMessages(['numbering_rule' => 'Добавьте {номер} один раз. Для года используйте {год}.']);
        }
        preg_match_all('/\{\{\s*([^{}]+?)\s*\}\}/u', $data['body'], $tokens);
        $unknown = array_diff($tokens[1], array_keys(ContractText::VARIABLES));
        if ($unknown) {
            throw ValidationException::withMessages(['body' => 'Неизвестные переменные: '.implode(', ', array_unique($unknown)).'.']);
        }
        $data['body'] = preg_replace_callback('/\{\{\s*([^{}]+?)\s*\}\}/u', fn (array $token) => '{{'.$token[1].'}}', $data['body']);

        $id = DB::transaction(function () use ($data, $version): int {
            if ($version) {
                $active = $this->findVersion($version);
                $template = DB::table('contract_templates')->where('id', $active->template_id)->lockForUpdate()->first();
                $current = $this->findVersion($version, true);
                if ($current->retired_at) {
                    throw ValidationException::withMessages(['body' => 'У шаблона уже появилась новая версия или он выведен из эксплуатации.']);
                }
                $templateId = $template->id;
                $versionNumber = $template->last_version_no + 1;
                DB::table('contract_template_versions')->where('id', $version)->update(['retired_at' => now()]);
                DB::table('contract_templates')->where('id', $templateId)->update(['name' => $data['name'], 'last_version_no' => $versionNumber]);
            } else {
                $versionNumber = (int) $data['version_no'];
                $templateId = DB::table('contract_templates')->insertGetId([
                    'name' => $data['name'], 'last_version_no' => $versionNumber, 'created_at' => now(),
                ]);
            }

            return DB::table('contract_template_versions')->insertGetId([
                ...$data, 'template_id' => $templateId, 'version_no' => $versionNumber,
                'public_link_key' => Str::random(48), 'published_at' => now(),
            ]);
        }, 3);

        return to_route('admin.templates.show', $id)->with('status', 'Версия шаблона опубликована.');
    }

    public function retire(int $version): RedirectResponse
    {
        DB::table('contract_template_versions')->where('id', $this->findVersion($version)->id)->whereNull('retired_at')
            ->update(['retired_at' => now()]);

        return to_route('admin.templates.index')->with('status', 'Шаблон выведен из эксплуатации.');
    }

    public function delete(int $version): RedirectResponse
    {
        DB::transaction(function () use ($version): void {
            $record = $this->findVersion($version);
            DB::table('contract_templates')->where('id', $record->template_id)->lockForUpdate()->first();
            $record = $this->findVersion($version, true);
            if (DB::table('contracts')->where('template_version_id', $version)->exists()) {
                throw ValidationException::withMessages(['version' => 'С этой версией связаны договоры. Её можно вывести из эксплуатации.']);
            }
            DB::table('contract_template_versions')->where('id', $version)->delete();
            if (! DB::table('contract_template_versions')->where('template_id', $record->template_id)->exists()) {
                DB::table('contract_templates')->where('id', $record->template_id)->delete();
            }
        }, 3);

        return to_route('admin.templates.index')->with('status', 'Версия шаблона удалена.');
    }

    public function publishConsent(Request $request): RedirectResponse
    {
        $data = ContractInput::validate($request, ['body' => 'required|string|max:50000']);
        ConsentText::publish($data['body']);

        return to_route('admin.templates.index')->with('status', 'Новая версия согласия опубликована.');
    }

    private function findVersion(int $id, bool $lock = false): object
    {
        $version = DB::table('contract_template_versions')->where('id', $id)->when($lock, fn ($query) => $query->lockForUpdate())->first();
        abort_unless($version, 404);

        return $version;
    }
}
