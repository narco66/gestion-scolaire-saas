<?php

namespace App\Http\Controllers;

use App\Exports\TimetableGridExport;
use App\Models\Classe;
use App\Models\EmploiDuTemps;
use App\Models\Enseignant;
use App\Models\Salle;
use App\Models\Timetable;
use App\Models\TimetableEntry;
use App\Models\TimetableException;
use App\Models\TimetableReplacement;
use App\Models\TimeSlot;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;

class TimetableGridController extends Controller
{
    private const DAYS = [
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
        7 => 'Dimanche',
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function byClasse(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);

        $classes = Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);
        $selectedClasse = $classes->where('id', (int) $request->input('classe_id'))->first() ?? $classes->first();

        [$grid, $timeSlots, $stats, $dateContext] = $this->buildGridDatasetCached(
            $tenantId,
            $selectedTimetable,
            'classe',
            $selectedClasse?->id,
            $request->input('schedule_date')
        );

        return view('timetables.grids.classe', [
            'title' => 'Emploi du temps par classe',
            'classes' => $classes,
            'selectedClasse' => $selectedClasse,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'days' => self::DAYS,
            'timeSlots' => $timeSlots,
            'grid' => $grid,
            'stats' => $stats,
            'dateContext' => $dateContext,
        ]);
    }

    public function exportWeekly(Request $request, string $scope, string $format)
    {
        [$viewData, $meta] = $this->resolveScopeGridData($request, $scope, false);
        return $this->exportGridResponse($format, 'weekly', $scope, $viewData, $meta);
    }

    public function exportDaily(Request $request, string $scope, string $format)
    {
        [$viewData, $meta] = $this->resolveScopeGridData($request, $scope, true);
        return $this->exportGridResponse($format, 'daily', $scope, $viewData, $meta);
    }

    public function byClasseDaily(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);

        $classes = Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);
        $selectedClasse = $classes->where('id', (int) $request->input('classe_id'))->first() ?? $classes->first();
        $scheduleDate = $request->input('schedule_date', now()->toDateString());

        [$grid, $timeSlots, $stats, $dateContext] = $this->buildGridDatasetCached(
            $tenantId,
            $selectedTimetable,
            'classe',
            $selectedClasse?->id,
            $scheduleDate
        );

        $daily = $this->extractDailyRows($grid, $timeSlots, (int) ($dateContext['selected_day_of_week'] ?? 0));

        return view('timetables.daily.classe', [
            'title' => 'Vue journaliere par classe',
            'classes' => $classes,
            'selectedClasse' => $selectedClasse,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'days' => self::DAYS,
            'dailyRows' => $daily,
            'stats' => $stats,
            'dateContext' => $dateContext,
        ]);
    }

    public function bySalle(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);

        $rooms = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);
        $selectedSalle = $rooms->where('id', (int) $request->input('salle_id'))->first() ?? $rooms->first();

        [$grid, $timeSlots, $stats, $dateContext] = $this->buildGridDatasetCached(
            $tenantId,
            $selectedTimetable,
            'salle',
            $selectedSalle?->id,
            $request->input('schedule_date')
        );

        return view('timetables.grids.salle', [
            'title' => 'Emploi du temps par salle',
            'rooms' => $rooms,
            'selectedSalle' => $selectedSalle,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'days' => self::DAYS,
            'timeSlots' => $timeSlots,
            'grid' => $grid,
            'stats' => $stats,
            'dateContext' => $dateContext,
        ]);
    }

    public function bySalleDaily(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);

        $rooms = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);
        $selectedSalle = $rooms->where('id', (int) $request->input('salle_id'))->first() ?? $rooms->first();
        $scheduleDate = $request->input('schedule_date', now()->toDateString());

        [$grid, $timeSlots, $stats, $dateContext] = $this->buildGridDatasetCached(
            $tenantId,
            $selectedTimetable,
            'salle',
            $selectedSalle?->id,
            $scheduleDate
        );

        $daily = $this->extractDailyRows($grid, $timeSlots, (int) ($dateContext['selected_day_of_week'] ?? 0));

        return view('timetables.daily.salle', [
            'title' => 'Vue journaliere par salle',
            'rooms' => $rooms,
            'selectedSalle' => $selectedSalle,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'days' => self::DAYS,
            'dailyRows' => $daily,
            'stats' => $stats,
            'dateContext' => $dateContext,
        ]);
    }

    public function byEnseignant(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);

        $teachers = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);

        $selectedTeacher = $teachers->where('id', (int) $request->input('enseignant_id'))->first();
        if (! $selectedTeacher && Auth::user()->hasAnyRole(['enseignant'])) {
            $selectedTeacher = $teachers->firstWhere('email', Auth::user()->email);
        }
        $selectedTeacher ??= $teachers->first();

        [$grid, $timeSlots, $stats, $dateContext] = $this->buildGridDatasetCached(
            $tenantId,
            $selectedTimetable,
            'enseignant',
            $selectedTeacher?->id,
            $request->input('schedule_date')
        );

        // Restriction enseignant: ne proposer que soi-meme si mapping par email existe.
        if (Auth::user()->hasAnyRole(['enseignant']) && $selectedTeacher) {
            $teachers = $teachers->where('id', $selectedTeacher->id)->values();
        }

        return view('timetables.grids.enseignant', [
            'title' => 'Emploi du temps par enseignant',
            'teachers' => $teachers,
            'selectedTeacher' => $selectedTeacher,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'days' => self::DAYS,
            'timeSlots' => $timeSlots,
            'grid' => $grid,
            'stats' => $stats,
            'dateContext' => $dateContext,
        ]);
    }

    public function byEnseignantDaily(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);

        $teachers = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);
        $selectedTeacher = $teachers->where('id', (int) $request->input('enseignant_id'))->first();
        if (! $selectedTeacher && Auth::user()->hasAnyRole(['enseignant'])) {
            $selectedTeacher = $teachers->firstWhere('email', Auth::user()->email);
        }
        $selectedTeacher ??= $teachers->first();
        $scheduleDate = $request->input('schedule_date', now()->toDateString());

        [$grid, $timeSlots, $stats, $dateContext] = $this->buildGridDatasetCached(
            $tenantId,
            $selectedTimetable,
            'enseignant',
            $selectedTeacher?->id,
            $scheduleDate
        );

        $daily = $this->extractDailyRows($grid, $timeSlots, (int) ($dateContext['selected_day_of_week'] ?? 0));

        if (Auth::user()->hasAnyRole(['enseignant']) && $selectedTeacher) {
            $teachers = $teachers->where('id', $selectedTeacher->id)->values();
        }

        return view('timetables.daily.enseignant', [
            'title' => 'Vue journaliere par enseignant',
            'teachers' => $teachers,
            'selectedTeacher' => $selectedTeacher,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'days' => self::DAYS,
            'dailyRows' => $daily,
            'stats' => $stats,
            'dateContext' => $dateContext,
        ]);
    }

    public function freeSlotsTeacher(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);

        $teachers = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);

        $selectedTeacher = $teachers->where('id', (int) $request->input('enseignant_id'))->first();
        if (! $selectedTeacher && Auth::user()->hasAnyRole(['enseignant'])) {
            $selectedTeacher = $teachers->firstWhere('email', Auth::user()->email);
        }
        $selectedTeacher ??= $teachers->first();
        if (Auth::user()->hasAnyRole(['enseignant']) && $selectedTeacher) {
            $teachers = $teachers->where('id', $selectedTeacher->id)->values();
        }

        [$results, $dateContext] = $this->computeFreeSlotsMatrix(
            $tenantId,
            $selectedTimetable,
            'teacher',
            $selectedTeacher?->id,
            (string) $request->input('schedule_date', now()->toDateString())
        );

        return view('timetables.free-slots.enseignant', [
            'title' => 'Creneaux libres par enseignant',
            'teachers' => $teachers,
            'selectedTeacher' => $selectedTeacher,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'results' => $results,
            'dateContext' => $dateContext,
        ]);
    }

    public function freeSlotsRoom(Request $request)
    {
        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);

        $rooms = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);
        $selectedSalle = $rooms->where('id', (int) $request->input('salle_id'))->first() ?? $rooms->first();

        [$results, $dateContext] = $this->computeFreeSlotsMatrix(
            $tenantId,
            $selectedTimetable,
            'room',
            $selectedSalle?->id,
            (string) $request->input('schedule_date', now()->toDateString())
        );

        return view('timetables.free-slots.salle', [
            'title' => 'Creneaux libres par salle',
            'rooms' => $rooms,
            'selectedSalle' => $selectedSalle,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'results' => $results,
            'dateContext' => $dateContext,
        ]);
    }

    private function resolveTimetable(Request $request, $timetables): ?Timetable
    {
        $requestedId = (int) $request->input('timetable_id');
        return $timetables->where('id', $requestedId)->first()
            ?? $timetables->firstWhere('status', 'published')
            ?? $timetables->first();
    }

    private function resolveScopeGridData(Request $request, string $scope, bool $daily): array
    {
        $scope = strtolower($scope);
        if (! in_array($scope, ['classes', 'salles', 'enseignants'], true)) {
            abort(404);
        }

        $tenantId = (int) Auth::user()->tenant_id;
        $this->authorize('viewAny', TimetableEntry::class);
        $timetables = Timetable::query()->forTenant($tenantId)->with(['schoolYear', 'academicPeriod'])->orderByDesc('id')->get();
        $selectedTimetable = $this->resolveTimetable($request, $timetables);
        $scheduleDate = $request->input('schedule_date', now()->toDateString());

        if ($scope === 'classes') {
            $entities = Classe::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
            $selected = $entities->where('id', (int) $request->input('classe_id'))->first() ?? $entities->first();
            $mode = 'classe';
            $entityKey = 'classes';
            $selectedKey = 'selectedClasse';
            $viewTitle = $daily ? 'Vue journaliere par classe' : 'Emploi du temps par classe';
            $entityLabel = $selected ? 'Classe: '.$selected->nom : 'Aucune classe selectionnee';
        } elseif ($scope === 'salles') {
            $entities = Salle::query()->where('tenant_id', $tenantId)->orderBy('nom')->get();
            $selected = $entities->where('id', (int) $request->input('salle_id'))->first() ?? $entities->first();
            $mode = 'salle';
            $entityKey = 'rooms';
            $selectedKey = 'selectedSalle';
            $viewTitle = $daily ? 'Vue journaliere par salle' : 'Emploi du temps par salle';
            $entityLabel = $selected ? 'Salle: '.$selected->nom : 'Aucune salle selectionnee';
        } else {
            $entities = Enseignant::query()->where('tenant_id', $tenantId)->orderBy('nom')->orderBy('prenom')->get();
            $selected = $entities->where('id', (int) $request->input('enseignant_id'))->first();
            if (! $selected && Auth::user()->hasAnyRole(['enseignant'])) {
                $selected = $entities->firstWhere('email', Auth::user()->email);
            }
            $selected ??= $entities->first();
            if (Auth::user()->hasAnyRole(['enseignant']) && $selected) {
                $entities = $entities->where('id', $selected->id)->values();
            }
            $mode = 'enseignant';
            $entityKey = 'teachers';
            $selectedKey = 'selectedTeacher';
            $viewTitle = $daily ? 'Vue journaliere par enseignant' : 'Emploi du temps par enseignant';
            $entityLabel = $selected ? 'Enseignant: '.trim($selected->nom.' '.$selected->prenom) : 'Aucun enseignant selectionne';
        }

        [$grid, $timeSlots, $stats, $dateContext] = $this->buildGridDatasetCached(
            $tenantId,
            $selectedTimetable,
            $mode,
            $selected?->id,
            $request->input('schedule_date')
        );

        $viewData = [
            'title' => $viewTitle,
            $entityKey => $entities,
            $selectedKey => $selected,
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'days' => self::DAYS,
            'timeSlots' => $timeSlots,
            'grid' => $grid,
            'stats' => $stats,
            'dateContext' => $dateContext,
            'dailyRows' => $daily ? $this->extractDailyRows($grid, $timeSlots, (int) ($dateContext['selected_day_of_week'] ?? 0)) : [],
            'entityLabel' => $entityLabel,
        ];

        $meta = [
            'scope' => $scope,
            'daily' => $daily,
            'entityLabel' => $entityLabel,
            'selectedTimetableName' => $selectedTimetable?->name,
            'selectedDate' => $dateContext['selected_date'] ?? $scheduleDate,
        ];

        return [$viewData, $meta];
    }

    private function exportGridResponse(string $format, string $kind, string $scope, array $viewData, array $meta)
    {
        $format = strtolower($format);
        if (! in_array($format, ['pdf', 'xlsx'], true)) {
            abort(404);
        }

        if ($format === 'pdf') {
            $view = $kind === 'daily' ? 'timetables.exports.daily_pdf' : 'timetables.exports.weekly_pdf';
            $pdf = Pdf::loadView($view, $viewData);
            return $pdf->download($this->exportFilename($kind, $scope, $meta, 'pdf'));
        }

        [$headings, $rows] = $kind === 'daily'
            ? $this->flattenDailyExportRows($viewData)
            : $this->flattenWeeklyExportRows($viewData);

        return Excel::download(new TimetableGridExport($headings, collect($rows)), $this->exportFilename($kind, $scope, $meta, 'xlsx'));
    }

    private function flattenWeeklyExportRows(array $viewData): array
    {
        $headings = ['Jour', 'Creneau', 'Debut', 'Fin', 'Matiere', 'Classe', 'Enseignant', 'Salle', 'Statut', 'Tags', 'Remplacement', 'Legacy'];
        $rows = [];

        foreach (($viewData['timeSlots'] ?? []) as $slot) {
            foreach (($viewData['days'] ?? []) as $dayNumber => $dayLabel) {
                $cells = $viewData['grid'][$slot->id][$dayNumber] ?? [];
                if ($cells === []) {
                    continue;
                }
                foreach ($cells as $cell) {
                    $rows[] = [
                        $dayLabel,
                        $slot->label,
                        $cell['start'] ?? '',
                        $cell['end'] ?? '',
                        $cell['subject'] ?? '',
                        $cell['classe'] ?? '',
                        $cell['enseignant'] ?? '',
                        $cell['salle'] ?? '',
                        strtoupper((string) ($cell['status'] ?? '')),
                        collect($cell['tags'] ?? [])->pluck('label')->implode(' | '),
                        ! empty($cell['is_replacement']) ? 'Oui' : 'Non',
                        ! empty($cell['legacy']) ? 'Oui' : 'Non',
                    ];
                }
            }
        }

        return [$headings, $rows];
    }

    private function flattenDailyExportRows(array $viewData): array
    {
        $headings = ['Date', 'Jour', 'Creneau', 'Debut', 'Fin', 'Matiere', 'Classe', 'Enseignant', 'Salle', 'Statut', 'Tags', 'Remplacement', 'Motif'];
        $rows = [];
        $date = (string) (($viewData['dateContext']['selected_date'] ?? '') ?: '');
        $dayLabel = ($viewData['days'][($viewData['dateContext']['selected_day_of_week'] ?? 0)] ?? '');

        foreach (($viewData['dailyRows'] ?? []) as $row) {
            $slot = $row['slot'];
            foreach (($row['cells'] ?? []) as $cell) {
                $rows[] = [
                    $date,
                    $dayLabel,
                    $slot->label,
                    $cell['start'] ?? '',
                    $cell['end'] ?? '',
                    $cell['subject'] ?? '',
                    $cell['classe'] ?? '',
                    $cell['enseignant'] ?? '',
                    $cell['salle'] ?? '',
                    strtoupper((string) ($cell['status'] ?? '')),
                    collect($cell['tags'] ?? [])->pluck('label')->implode(' | '),
                    ! empty($cell['is_replacement']) ? 'Oui' : 'Non',
                    $cell['replacement_reason'] ?? '',
                ];
            }
        }

        return [$headings, $rows];
    }

    private function exportFilename(string $kind, string $scope, array $meta, string $ext): string
    {
        $date = preg_replace('/[^0-9\-]/', '', (string) ($meta['selectedDate'] ?? now()->toDateString()));
        return sprintf('edt-%s-%s-%s.%s', $kind, $scope, $date ?: now()->format('Y-m-d'), $ext);
    }

    private function buildGridDatasetCached(int $tenantId, ?Timetable $timetable, string $mode, ?int $entityId, ?string $scheduleDate = null): array
    {
        if (! $timetable || ! $entityId) {
            return $this->buildGridDataset($tenantId, $timetable, $mode, $entityId, $scheduleDate);
        }

        $version = (int) Cache::get('timetable:grid:version:'.$timetable->id, 1);
        $cacheKey = implode(':', [
            'timetable',
            'grid',
            'dataset',
            'v'.$version,
            'tenant'.$tenantId,
            'tt'.$timetable->id,
            $mode,
            'entity'.$entityId,
            'date'.($scheduleDate ?: 'none'),
        ]);

        return Cache::remember($cacheKey, now()->addMinutes(10), fn () => $this->buildGridDataset($tenantId, $timetable, $mode, $entityId, $scheduleDate));
    }

    private function buildGridDataset(int $tenantId, ?Timetable $timetable, string $mode, ?int $entityId, ?string $scheduleDate = null): array
    {
        $selectedDate = $this->parseScheduleDate($scheduleDate);
        $selectedIsoDay = $selectedDate ? (int) $selectedDate->isoWeekday() : null;

        $timeSlots = TimeSlot::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        $grid = [];
        foreach ($timeSlots as $slot) {
            $grid[$slot->id] = array_fill_keys(array_keys(self::DAYS), []);
        }

        $entries = collect();
        if ($timetable && $entityId) {
            $entriesQuery = TimetableEntry::query()
                ->where('tenant_id', $tenantId)
                ->where('timetable_id', $timetable->id)
                ->with(['classe', 'enseignant', 'salle', 'matiere', 'timeSlot'])
                ->orderBy('day_of_week')
                ->orderBy('start_time');

            if ($mode === 'classe') {
                $entriesQuery->where('classe_id', $entityId);
            } elseif ($mode === 'salle') {
                $entriesQuery->where('salle_id', $entityId);
            } else {
                $entriesQuery->where('enseignant_id', $entityId);
            }

            $entries = $entriesQuery->get();
        }

        // Fallback lecture sur le module legacy si V2 vide.
        $replacementsByEntry = collect();
        $exceptions = collect();
        if ($timetable && $entityId && $selectedDate) {
            $replacementsQuery = TimetableReplacement::query()
                ->forTenant($tenantId)
                ->active()
                ->where('timetable_id', $timetable->id)
                ->whereDate('replacement_date', $selectedDate->toDateString())
                ->with(['timetableEntry', 'replacementTeacher', 'replacementRoom', 'replacementSubject']);

            if ($mode === 'classe') {
                $replacementsQuery->whereHas('timetableEntry', fn ($q) => $q->where('classe_id', $entityId));
            } elseif ($mode === 'salle') {
                $replacementsQuery->where(function ($q) use ($entityId) {
                    $q->where('replacement_salle_id', $entityId)
                        ->orWhere(function ($qq) use ($entityId) {
                            $qq->whereNull('replacement_salle_id')
                                ->whereHas('timetableEntry', fn ($q3) => $q3->where('salle_id', $entityId));
                        });
                });
            } else {
                $replacementsQuery->where(function ($q) use ($entityId) {
                    $q->where('replacement_enseignant_id', $entityId)
                        ->orWhere(function ($qq) use ($entityId) {
                            $qq->whereNull('replacement_enseignant_id')
                                ->whereHas('timetableEntry', fn ($q3) => $q3->where('enseignant_id', $entityId));
                        });
                });
            }
            $replacementsByEntry = $replacementsQuery->get()->keyBy('timetable_entry_id');

            $exceptionsQuery = TimetableException::query()
                ->forTenant($tenantId)
                ->active()
                ->whereDate('exception_date', $selectedDate->toDateString())
                ->where(function ($q) use ($timetable) {
                    $q->whereNull('timetable_id')->orWhere('timetable_id', $timetable->id);
                });

            $exceptionsQuery->where(function ($q) use ($mode, $entityId) {
                $q->where('scope', 'all');
                if ($mode === 'classe') {
                    $q->orWhere(fn ($qq) => $qq->where('scope', 'class')->where('classe_id', $entityId));
                } elseif ($mode === 'salle') {
                    $q->orWhere(fn ($qq) => $qq->where('scope', 'room')->where('salle_id', $entityId));
                } else {
                    $q->orWhere(fn ($qq) => $qq->where('scope', 'teacher')->where('enseignant_id', $entityId));
                }
            });

            $exceptions = $exceptionsQuery->get();
        }

        if ($entries->isEmpty() && $entityId) {
            $legacy = EmploiDuTemps::query()
                ->where('tenant_id', $tenantId)
                ->with(['classe', 'enseignant', 'salle'])
                ->orderBy('jour')
                ->orderBy('heure_debut');

            if ($mode === 'classe') {
                $legacy->where('classe_id', $entityId);
            } elseif ($mode === 'salle') {
                $legacy->where('salle_id', $entityId);
            } else {
                $legacy->where('enseignant_id', $entityId);
            }

            $legacyRows = $legacy->get();
            foreach ($legacyRows as $row) {
                $slot = $timeSlots->first(fn ($s) => substr((string) $s->start_time, 0, 5) === substr((string) $row->heure_debut, 0, 5) && substr((string) $s->end_time, 0, 5) === substr((string) $row->heure_fin, 0, 5));
                if (! $slot) {
                    continue;
                }
                $day = $this->dayNameToNumber((string) $row->jour);
                if (! $day) {
                    continue;
                }
                $grid[$slot->id][$day][] = [
                    'subject' => $row->matiere,
                    'classe' => $row->classe?->nom,
                    'enseignant' => trim(($row->enseignant?->nom ?? '').' '.($row->enseignant?->prenom ?? '')),
                    'salle' => $row->salle?->nom,
                    'start' => $row->heure_debut,
                    'end' => $row->heure_fin,
                    'status' => 'legacy',
                    'legacy' => true,
                    'tags' => [],
                ];
            }
        } else {
            foreach ($entries as $entry) {
                $slotId = $entry->time_slot_id ?: $timeSlots->first(fn ($s) => substr((string) $s->start_time, 0, 5) === substr((string) $entry->start_time, 0, 5) && substr((string) $s->end_time, 0, 5) === substr((string) $entry->end_time, 0, 5))?->id;
                if (! $slotId || ! isset($grid[$slotId][$entry->day_of_week])) {
                    continue;
                }
                $replacement = $selectedDate ? $replacementsByEntry->get($entry->id) : null;
                $effectiveTeacher = $replacement?->replacementTeacher ?? $entry->enseignant;
                $effectiveRoom = $replacement?->replacementRoom ?? $entry->salle;
                $effectiveSubject = $replacement?->replacementSubject ?? $entry->matiere;
                $effectiveStart = $replacement?->start_time ?? $entry->start_time;
                $effectiveEnd = $replacement?->end_time ?? $entry->end_time;
                $entryDay = (int) $entry->day_of_week;
                $entryExceptions = collect();
                if ($selectedDate && $selectedIsoDay === $entryDay) {
                    $entryExceptions = $exceptions->filter(function (TimetableException $ex) use ($effectiveStart, $effectiveEnd) {
                        if (! $ex->start_time || ! $ex->end_time) {
                            return true;
                        }
                        return ((string) $ex->start_time < (string) $effectiveEnd) && ((string) $ex->end_time > (string) $effectiveStart);
                    })->values();
                }

                $grid[$slotId][$entry->day_of_week][] = [
                    'subject' => $effectiveSubject?->nom ?? $entry->subject_label ?? 'Matiere',
                    'classe' => $entry->classe?->nom,
                    'enseignant' => trim(($effectiveTeacher?->nom ?? '').' '.($effectiveTeacher?->prenom ?? '')),
                    'salle' => $effectiveRoom?->nom,
                    'start' => $effectiveStart,
                    'end' => $effectiveEnd,
                    'status' => $entry->status,
                    'legacy' => false,
                    'entry_id' => $entry->id,
                    'is_replacement' => (bool) $replacement,
                    'replacement_reason' => $replacement?->reason,
                    'tags' => $entryExceptions->map(fn (TimetableException $ex) => [
                        'type' => 'exception',
                        'label' => $ex->label,
                        'blocks' => (bool) $ex->blocks_scheduling,
                    ])->all(),
                ];
            }
        }

        if ($selectedDate && $selectedIsoDay && $exceptions->isNotEmpty()) {
            foreach ($timeSlots as $slot) {
                $slotStart = substr((string) $slot->start_time, 0, 8);
                $slotEnd = substr((string) $slot->end_time, 0, 8);
                $slotExceptions = $exceptions->filter(function (TimetableException $ex) use ($slotStart, $slotEnd) {
                    if (! $ex->start_time || ! $ex->end_time) {
                        return true;
                    }
                    return ((string) $ex->start_time < (string) $slotEnd) && ((string) $ex->end_time > (string) $slotStart);
                })->values();

                if ($slotExceptions->isEmpty()) {
                    continue;
                }

                if (empty($grid[$slot->id][$selectedIsoDay])) {
                    foreach ($slotExceptions as $ex) {
                        $grid[$slot->id][$selectedIsoDay][] = [
                            'subject' => $ex->label,
                            'classe' => null,
                            'enseignant' => null,
                            'salle' => null,
                            'start' => substr((string) $slot->start_time, 0, 5),
                            'end' => substr((string) $slot->end_time, 0, 5),
                            'status' => $ex->blocks_scheduling ? 'blocked' : 'info',
                            'legacy' => false,
                            'is_exception_notice' => true,
                            'tags' => [[
                                'type' => 'exception',
                                'label' => $ex->label,
                                'blocks' => (bool) $ex->blocks_scheduling,
                            ]],
                        ];
                    }
                }
            }
        }

        $cellCount = count(self::DAYS) * max(1, $timeSlots->count());
        $occupied = collect($grid)->sum(fn ($days) => collect($days)->sum(fn ($cell) => count($cell) > 0 ? 1 : 0));
        $sessionCount = collect($grid)->sum(fn ($days) => collect($days)->sum(fn ($cell) => count($cell)));
        $stats = [
            'occupied_cells' => $occupied,
            'total_cells' => $cellCount,
            'occupancy_rate' => $cellCount > 0 ? round(($occupied / $cellCount) * 100, 1) : 0,
            'sessions' => $sessionCount,
            'weekly_hours' => round(collect($grid)->sum(function ($days) {
                return collect($days)->sum(function ($cell) {
                    return collect($cell)->sum(function ($row) {
                        $start = strtotime('1970-01-01 '.$row['start']);
                        $end = strtotime('1970-01-01 '.$row['end']);
                        return max(0, ($end - $start) / 3600);
                    });
                });
            }), 2),
        ];

        $dateContext = [
            'selected_date' => $selectedDate?->toDateString(),
            'selected_day_of_week' => $selectedIsoDay,
            'exceptions_count' => $exceptions->count(),
            'replacements_count' => $replacementsByEntry->count(),
        ];

        return [$grid, $timeSlots, $stats, $dateContext];
    }

    private function parseScheduleDate(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function extractDailyRows(array $grid, $timeSlots, int $dayOfWeek): array
    {
        $rows = [];
        foreach ($timeSlots as $slot) {
            $rows[] = [
                'slot' => $slot,
                'cells' => $dayOfWeek > 0 ? ($grid[$slot->id][$dayOfWeek] ?? []) : [],
            ];
        }

        return $rows;
    }

    private function computeFreeSlotsMatrix(int $tenantId, ?Timetable $timetable, string $scope, ?int $entityId, string $scheduleDate): array
    {
        $date = $this->parseScheduleDate($scheduleDate) ?? now()->startOfDay();
        $dayOfWeek = (int) $date->isoWeekday();
        $timeSlots = TimeSlot::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        /** @var \App\Services\TimetableConflictService $conflictService */
        $conflictService = app(\App\Services\TimetableConflictService::class);

        $results = $timeSlots->map(function (TimeSlot $slot) use ($tenantId, $timetable, $scope, $entityId, $date, $dayOfWeek, $conflictService) {
            $payload = [
                'tenant_id' => $tenantId,
                'timetable_id' => $timetable?->id,
                'entry_date' => $date->toDateString(),
                'day_of_week' => $dayOfWeek,
                'time_slot_id' => $slot->id,
                'start_time' => substr((string) $slot->start_time, 0, 5),
                'end_time' => substr((string) $slot->end_time, 0, 5),
            ];

            if ($scope === 'teacher' && $entityId) {
                $payload['enseignant_id'] = $entityId;
            }
            if ($scope === 'room' && $entityId) {
                $payload['salle_id'] = $entityId;
            }

            $conflicts = $conflictService->detectConflicts($payload);
            unset($conflicts['time_slot_alignment']);
            $messages = $conflictService->conflictMessages($conflicts);

            $status = count($conflicts) === 0 ? 'free' : 'blocked';
            $kind = $status === 'free' ? 'Libre' : 'Indisponible';

            return [
                'slot' => $slot,
                'status' => $status,
                'label' => $kind,
                'messages' => $messages,
                'conflict_keys' => array_keys($conflicts),
            ];
        })->values();

        $dateContext = [
            'selected_date' => $date->toDateString(),
            'selected_day_of_week' => $dayOfWeek,
            'free_count' => $results->where('status', 'free')->count(),
            'blocked_count' => $results->where('status', 'blocked')->count(),
        ];

        return [$results, $dateContext];
    }

    private function dayNameToNumber(string $jour): ?int
    {
        $map = [
            'lundi' => 1,
            'mardi' => 2,
            'mercredi' => 3,
            'jeudi' => 4,
            'vendredi' => 5,
            'samedi' => 6,
            'dimanche' => 7,
        ];
        return $map[mb_strtolower($jour)] ?? null;
    }
}
