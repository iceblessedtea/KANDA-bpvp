<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = Carbon::today('Asia/Makassar');

        $rawDate = (string) $request->query('date', '');
        $invalidDateNotice = null;

        if ($rawDate !== '') {
            try {
                $selectedDate = Carbon::createFromFormat('Y-m-d', $rawDate, 'Asia/Makassar')->startOfDay();
            } catch (\Throwable) {
                $selectedDate = $today->copy();
                $invalidDateNotice = 'Format tanggal tidak valid, menampilkan agenda hari ini.';
            }
        } else {
            $selectedDate = $today->copy();
        }

        $rawMonth = (string) $request->query('month', '');
        if ($rawMonth !== '') {
            try {
                $calendarMonth = Carbon::createFromFormat('Y-m', $rawMonth, 'Asia/Makassar')->startOfMonth();
            } catch (\Throwable) {
                $calendarMonth = $selectedDate->copy()->startOfMonth();
            }
        } else {
            $calendarMonth = $selectedDate->copy()->startOfMonth();
        }

        $dateString = $selectedDate->toDateString();
        $monthString = $calendarMonth->format('Y-m');
        $viewMode = in_array($request->query('view'), ['daily', 'weekly', 'monthly'], true)
            ? (string) $request->query('view')
            : 'daily';
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;

        // Staff hanya melihat agenda yang ia catat sendiri; Admin melihat seluruh staff (atau filter per pegawai)
        $filterUserId = ($user->isAdmin() && $request->filled('user_id')) ? (int) $request->query('user_id') : null;
        $scopedUserId = $user->isAdmin() ? $filterUserId : $user->id;

        $applySharedFilters = function ($builder) use ($scopedUserId, $search, $categoryId): void {
            if ($scopedUserId !== null) {
                $builder->where('user_id', $scopedUserId);
            }

            if ($search !== '') {
                $builder->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhereHas('guestVisit', function ($gq) use ($search): void {
                            $gq->where('company_name', 'like', "%{$search}%");
                        });
                });
            }

            if ($categoryId) {
                $builder->where('category_id', $categoryId);
            }
        };

        // 1. Daftar agenda pada tanggal terpilih (eager loaded, tanpa N+1)
        $query = Agenda::query()
            ->with([
                'user:id,name,position',
                'category:id,name,color,form_type',
                'guestVisit:id,agenda_id,company_name,has_job_vacancy',
            ])
            ->withCount(['photos', 'documents', 'jobVacancies', 'vacancyFlyers'])
            ->whereDate('started_at', $dateString);

        $applySharedFilters($query);

        $agendas = $query
            ->orderBy('started_at')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        // 2. Ringkasan jumlah agenda per kategori pada tanggal terpilih
        $summaryCounts = Agenda::query()
            ->select('category_id', DB::raw('COUNT(*) as total'))
            ->whereDate('started_at', $dateString)
            ->when($scopedUserId !== null, fn ($q) => $q->where('user_id', $scopedUserId))
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        // 3. Data grid kalender bulanan (Senin s.d. Minggu) + jumlah agenda per tanggal
        $gridStart = $calendarMonth->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $calendarMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $calendarCountsQuery = Agenda::query()
            ->select(DB::raw('DATE(started_at) as agenda_date'), DB::raw('COUNT(*) as total'))
            ->whereBetween('started_at', [
                $gridStart->copy()->startOfDay(),
                $gridEnd->copy()->endOfDay(),
            ]);

        $applySharedFilters($calendarCountsQuery);

        $calendarDayCounts = $calendarCountsQuery
            ->groupBy('agenda_date')
            ->pluck('total', 'agenda_date');

        $calendarDays = [];
        $cursor = $gridStart->copy();
        $totalInMonth = 0;

        while ($cursor->lte($gridEnd)) {
            $cursorStr = $cursor->toDateString();
            $inCurrentMonth = $cursor->month === $calendarMonth->month && $cursor->year === $calendarMonth->year;
            $count = (int) ($calendarDayCounts[$cursorStr] ?? 0);

            if ($inCurrentMonth) {
                $totalInMonth += $count;
            }

            $calendarDays[] = [
                'date' => $cursorStr,
                'day' => $cursor->day,
                'month' => $cursor->format('Y-m'),
                'in_month' => $inCurrentMonth,
                'is_today' => $cursor->isSameDay($today),
                'is_selected' => $cursor->isSameDay($selectedDate),
                'count' => $count,
                'label' => $cursor->copy()->locale('id')->translatedFormat('l, d F Y'),
            ];

            $cursor->addDay();
        }

        $categories = Category::query()->active()->ordered()->get();
        $allCategoriesForSummary = Category::query()
            ->ordered()
            ->where(function ($q) use ($summaryCounts): void {
                $q->where('is_active', true);
                if ($summaryCounts->isNotEmpty()) {
                    $q->orWhereIn('id', $summaryCounts->keys()->all());
                }
            })
            ->get();

        $totalOnDate = (int) $summaryCounts->sum();

        $users = $user->isAdmin()
            ? User::query()->orderBy('name')->get(['id', 'name', 'position', 'is_active'])
            : collect();

        $selectedFilterUser = $filterUserId ? $users->firstWhere('id', $filterUserId) : null;
        $hasActiveFilters = $search !== '' || $categoryId !== null || $filterUserId !== null;
        $vacanciesOnDate = (int) $agendas->getCollection()->sum('job_vacancies_count');

        // 4. Data tambahan hanya dimuat saat mode mingguan/bulanan (agar query default tetap ramping)
        $weekDays = [];
        $weekStart = $selectedDate->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $weekHours = range(7, 18);
        $monthlyAgendasByDate = collect();

        if ($viewMode === 'weekly') {
            $weekQuery = Agenda::query()
                ->with([
                    'user:id,name,position',
                    'category:id,name,color,form_type',
                    'guestVisit:id,agenda_id,company_name,has_job_vacancy',
                ])
                ->withCount(['photos', 'documents', 'jobVacancies', 'vacancyFlyers'])
                ->whereBetween('started_at', [
                    $weekStart->copy()->startOfDay(),
                    $weekEnd->copy()->endOfDay(),
                ]);

            $applySharedFilters($weekQuery);
            $weekAgendas = $weekQuery->orderBy('started_at')->orderBy('id')->get();
            $groupedWeek = $weekAgendas->groupBy(fn (Agenda $a): string => $a->started_at->timezone('Asia/Makassar')->toDateString());

            $minHour = 7;
            $maxHour = 18;
            foreach ($weekAgendas as $a) {
                $hStart = (int) $a->started_at->timezone('Asia/Makassar')->format('G');
                $hEnd = $a->ended_at ? (int) $a->ended_at->timezone('Asia/Makassar')->format('G') : $hStart + 1;
                $minHour = min($minHour, $hStart);
                $maxHour = max($maxHour, min(23, $hEnd));
            }
            $weekHours = range($minHour, $maxHour);

            $wCursor = $weekStart->copy();
            while ($wCursor->lte($weekEnd)) {
                $wStr = $wCursor->toDateString();
                $weekDays[] = [
                    'date' => $wStr,
                    'day_num' => $wCursor->format('d'),
                    'day_short' => $wCursor->copy()->locale('id')->translatedFormat('D'),
                    'is_today' => $wCursor->isSameDay($today),
                    'is_selected' => $wCursor->isSameDay($selectedDate),
                    'agendas' => $groupedWeek->get($wStr, collect()),
                ];
                $wCursor->addDay();
            }
        } elseif ($viewMode === 'monthly') {
            $monthAgendasQuery = Agenda::query()
                ->with(['category:id,name,color,form_type'])
                ->whereBetween('started_at', [
                    $gridStart->copy()->startOfDay(),
                    $gridEnd->copy()->endOfDay(),
                ]);

            $applySharedFilters($monthAgendasQuery);
            $monthlyAgendasByDate = $monthAgendasQuery
                ->orderBy('started_at')
                ->get()
                ->groupBy(fn (Agenda $a): string => $a->started_at->timezone('Asia/Makassar')->toDateString());
        }

        $prevDate = match ($viewMode) {
            'weekly' => $selectedDate->copy()->subWeek()->toDateString(),
            'monthly' => $calendarMonth->copy()->subMonth()->toDateString(),
            default => $selectedDate->copy()->subDay()->toDateString(),
        };
        $nextDate = match ($viewMode) {
            'weekly' => $selectedDate->copy()->addWeek()->toDateString(),
            'monthly' => $calendarMonth->copy()->addMonth()->toDateString(),
            default => $selectedDate->copy()->addDay()->toDateString(),
        };

        return view('dashboard', [
            'viewMode' => $viewMode,
            'agendas' => $agendas,
            'selectedDate' => $selectedDate,
            'dateString' => $dateString,
            'calendarMonth' => $calendarMonth,
            'monthString' => $monthString,
            'prevMonthString' => $calendarMonth->copy()->subMonth()->format('Y-m'),
            'nextMonthString' => $calendarMonth->copy()->addMonth()->format('Y-m'),
            'calendarDays' => $calendarDays,
            'totalInMonth' => $totalInMonth,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'weekDays' => $weekDays,
            'weekHours' => $weekHours,
            'monthlyAgendasByDate' => $monthlyAgendasByDate,
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
            'todayString' => $today->toDateString(),
            'todayMonthString' => $today->format('Y-m'),
            'isToday' => $selectedDate->isSameDay($today),
            'search' => $search,
            'categoryId' => $categoryId,
            'filterUserId' => $filterUserId,
            'selectedFilterUser' => $selectedFilterUser,
            'categories' => $categories,
            'summaryCategories' => $allCategoriesForSummary,
            'summaryCounts' => $summaryCounts,
            'totalOnDate' => $totalOnDate,
            'vacanciesOnDate' => $vacanciesOnDate,
            'users' => $users,
            'hasActiveFilters' => $hasActiveFilters,
            'invalidDateNotice' => $invalidDateNotice,
        ]);
    }
}
