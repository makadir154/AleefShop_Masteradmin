<?php

namespace App\Services;

use App\CentralLogics\Helpers;
use App\Exports\StoreCoinExport;
use App\Exports\UserCoinExport;
use App\Models\LoyaltyPointTransaction;
use App\Models\Store;
use App\Models\StoreCoinTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportCoinService
{
    public function __construct() {}

    public function getStoreCoinTransactions(Request $request)
    {
        if (session()->has('from_date') == false) {
            session()->put('from_date', now()->firstOfMonth()->format('Y-m-d'));
            session()->put('to_date', now()->lastOfMonth()->format('Y-m-d'));
        }
        $from = session('from_date');
        $to = session('to_date');

        $zone_id = $request->query('zone_id', isset(auth('admin')->user()->zone_id) ? auth('admin')->user()->zone_id : 'all');
        $store_id = $request->query('store_id', 'all');
        $filter = $request->query('filter', 'all_time');
        $zone = is_numeric($zone_id) ? Zone::findOrFail($zone_id) : null;
        $store = is_numeric($store_id) ? Store::findOrFail($store_id) : null;

        $transactions = StoreCoinTransaction::query()
            ->with('user', 'store')
            ->when(isset($zone), function ($query) use ($zone) {
                return $query->whereIn('store_id', $zone->stores->pluck('id'));
            })
            ->when(isset($store), function ($query) use ($store) {
                return $query->where('store_id', $store->id);
            })
            ->when($filter != 'all_time', function ($query) use ($filter, $to, $from) {
                return $query->applyDateFilter($filter, $from, $to);
            }, function ($query) {

                $query->orderBy('created_at', 'desc');
            });

        return $transactions;
    }

    public function getUserCoinTransactions(Request $request)
    {
        if (session()->has('from_date') == false) {
            session()->put('from_date', now()->firstOfMonth()->format('Y-m-d'));
            session()->put('to_date', now()->lastOfMonth()->format('Y-m-d'));
        }
        $from = session('from_date');
        $to = session('to_date');

        $user_id = $request->query('user_id', 'all');
        $filter = $request->query('filter', 'all_time');
        $user = is_numeric($user_id) ? User::findOrFail($user_id) : null;

        $transactions = LoyaltyPointTransaction::query()
            ->with('user')

            ->when(isset($user), function ($query) use ($user) {
                return $query->where('user_id', $user->id);
            })
            ->when($filter != 'all_time', function ($query) use ($filter, $to, $from) {
                return $query->applyDateFilter($filter, $from, $to);
            }, function ($query) {

                $query->orderBy('created_at', 'desc');
            });

        return $transactions;
    }

    public function storeReportExport(Request $request)
    {
        if (session()->has('from_date') == false) {
            session()->put('from_date', now()->firstOfMonth()->format('Y-m-d'));
            session()->put('to_date', now()->lastOfMonth()->format('Y-m-d'));
        }
        $from = session('from_date');
        $to = session('to_date');

        $zone_id = $request->query('zone_id', isset(auth('admin')->user()->zone_id) ? auth('admin')->user()->zone_id : 'all');
        $store_id = $request->query('store_id', 'all');
        $filter = $request->query('filter', 'all_time');
        $transactions = $this->getStoreCoinTransactions($request);
        $transactions =  $transactions->get();

        $data = [
            'transactions' => $transactions,
            'search' => $request->search ?? null,
            'from' => (($filter == 'custom') && $from) ? $from : null,
            'to' => (($filter == 'custom') && $to) ? $to : null,
            'zone' => is_numeric($zone_id) ? Helpers::get_zones_name($zone_id) : null,
            'store' => is_numeric($store_id) ? Helpers::get_stores_name($store_id) : null,
            'filter' => $filter,
        ];

        if ($request->type == 'excel') {
            return Excel::download(new StoreCoinExport($data), 'StoreCoinReport.xlsx');
        } else if ($request->type == 'csv') {
            return Excel::download(new StoreCoinExport($data), 'StoreCoinReport.csv');
        }
    }
    public function userReportExport(Request $request)
    {
        if (session()->has('from_date') == false) {
            session()->put('from_date', now()->firstOfMonth()->format('Y-m-d'));
            session()->put('to_date', now()->lastOfMonth()->format('Y-m-d'));
        }
        $from = session('from_date');
        $to = session('to_date');

        $filter = $request->query('filter', 'all_time');
        $transactions = $this->getUserCoinTransactions($request);
        $transactions =  $transactions->get();

        $data = [
            'transactions' => $transactions,
            'search' => $request->search ?? null,
            'from' => (($filter == 'custom') && $from) ? $from : null,
            'to' => (($filter == 'custom') && $to) ? $to : null,
            'filter' => $filter,
        ];

        if ($request->type == 'excel') {
            return Excel::download(new UserCoinExport($data), 'UserCoinReport.xlsx');
        } else if ($request->type == 'csv') {
            return Excel::download(new UserCoinExport($data), 'UserCoinReport.csv');
        }
    }
}