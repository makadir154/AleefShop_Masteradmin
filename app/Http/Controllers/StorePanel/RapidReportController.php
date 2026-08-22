<?php

namespace App\Http\Controllers\StorePanel;

use App\Exports\StorePanel\RapidReportExport;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\Category;
use App\Models\StorePanel\Designation;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\Supplier;
use App\Models\StorePanel\User;
use App\Models\StorePanel\Warehouse;
use App\StorePanel\Services\Reports\RapidReportService;
use App\StorePanel\Support\RapidReportCatalog;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class RapidReportController extends Controller
{
    public function __construct(private readonly RapidReportService $reports)
    {
    }

    public function show(Request $request, ?string $report = null)
    {
        if (! $report) {
            $groups = RapidReportCatalog::groups();

            return view('store-panel::reports.rapid.index', compact('groups'));
        }

        $title = RapidReportCatalog::title($report);
        $fields = RapidReportCatalog::fields($report);
        $groups = RapidReportCatalog::groups();
        $options = $this->options(RapidReportCatalog::sources($report));
        // Report pages never execute the report query during normal page rendering.
        // Every Generate/Refresh request is handled only by the AJAX data endpoint.
        $ready = false;
        $filterError = null;
        $result = null;

        return view('store-panel::reports.rapid.show', compact(
            'report',
            'title',
            'fields',
            'groups',
            'options',
            'ready',
            'filterError',
            'result'
        ));
    }

    public function data(Request $request, string $report)
    {
        RapidReportCatalog::title($report);

        if (! RapidReportCatalog::isReady($report, $request)) {
            return response()->json([
                'ok' => false,
                'message' => RapidReportCatalog::validationMessage($report),
            ], 422);
        }

        $result = $this->reports->generate($report, $request);
        $title = RapidReportCatalog::title($report);
        $rowCount = ($result['layout'] ?? 'table') === 'sections'
            ? collect($result['sections'] ?? [])->sum(fn ($section) => collect($section['rows'] ?? [])->count())
            : collect($result['rows'] ?? [])->count();

        $query = $request->query();
        unset($query['_']);

        return response()->json([
            'ok' => true,
            'paper_html' => view('store-panel::reports.rapid.partials.paper', [
                'printMode' => false,
                'result' => $result,
                'title' => $title,
                'report' => $report,
            ])->render(),
            'row_count' => $rowCount,
            'print_url' => route('store-panel.rapid_reports.print', ['report' => $report] + $query),
            'export_url' => route('store-panel.rapid_reports.export', ['report' => $report] + $query),
        ]);
    }

    public function print(Request $request, string $report)
    {
        RapidReportCatalog::title($report);
        abort_unless(
            RapidReportCatalog::isReady($report, $request),
            422,
            RapidReportCatalog::validationMessage($report)
        );

        $result = $this->reports->generate($report, $request);
        $title = RapidReportCatalog::title($report);

        return view('store-panel::reports.rapid.print', compact('report', 'title', 'result'));
    }

    public function export(Request $request, string $report)
    {
        RapidReportCatalog::title($report);
        abort_unless(
            RapidReportCatalog::isReady($report, $request),
            422,
            RapidReportCatalog::validationMessage($report)
        );

        $result = $this->reports->generate($report, $request);
        $safe = str_replace('-', '_', $report).'_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(
            new RapidReportExport(
                $result['export_headings'] ?? [],
                $result['export_rows'] ?? [],
                RapidReportCatalog::title($report)
            ),
            $safe
        );
    }

    private function options(array $sources): array
    {
        $out = [];

        foreach ($sources as $source) {
            $out[$source] = match ($source) {
                'customers' => User::forCurrentStore()->orderBy('name')->get()->map(fn ($x) => [
                    'id' => $x->id,
                    'text' => ($x->display_name ?: $x->name).' '.($x->phone ? '('.$x->phone.')' : ''),
                ]),
                'suppliers' => Supplier::query()->orderBy('name')->get()->map(fn ($x) => [
                    'id' => $x->id,
                    'text' => $x->name.($x->code ? ' ('.$x->code.')' : ''),
                ]),
                'products' => Product::query()->orderBy('name')->get()->map(fn ($x) => [
                    'id' => $x->id,
                    'text' => $x->name,
                ]),
                'categories' => Category::query()->orderBy('name')->get()->map(fn ($x) => [
                    'id' => $x->id,
                    'text' => $x->name,
                ]),
                'warehouses' => Warehouse::query()->orderBy('name')->get()->map(fn ($x) => [
                    'id' => $x->id,
                    'text' => $x->name,
                ]),
                'accounts' => Account::query()
                    ->where('allow_posting', 1)
                    ->where('status', 'active')
                    ->orderBy('code')
                    ->get()
                    ->map(fn ($x) => [
                        'id' => $x->id,
                        'text' => trim(($x->code ? $x->code.' - ' : '').$x->name),
                    ]),
                'expenseAccounts' => Account::query()->where('allow_posting', 1)->where('status', 'active')->where('type', 'expense')->orderBy('code')->orderBy('name')->get()->map(fn ($x) => [
                    'id' => $x->id,
                    'text' => trim(($x->code ? $x->code.' - ' : '').$x->name),
                ]),
                'designations' => Designation::query()->where('status', 'active')->orderBy('name')->get()->map(fn ($x) => [
                    'id' => $x->id,
                    'text' => $x->name,
                ]),
                'users', 'representatives' => User::forCurrentStore()->orderBy('name')->get()->map(fn ($x) => [
                    'id' => $x->id,
                    'text' => $x->display_name ?: $x->name,
                ]),
                default => collect(),
            };
        }

        return $out;
    }
}
