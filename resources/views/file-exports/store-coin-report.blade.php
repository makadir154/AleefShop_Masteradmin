<div class="row">
    <div class="col-lg-12 text-center "><h1 >{{ translate('store_coin_report') }}</h1></div>
    <div class="col-lg-12">
    <table>
        <thead>
            <tr>
                <th>{{ translate('Search_Criteria') }}</th>
                <th></th>
                <th></th>
                <th>
                    {{ translate('zone' )}} - {{ $data['zone']??translate('all') }}
                    <br>
                    {{ translate('store' )}} - {{ $data['store']??translate('all') }}
                    @if ($data['from'])
                    <br>
                    {{ translate('from' )}} - {{ $data['from']?Carbon\Carbon::parse($data['from'])->format('d M Y'):'' }}
                    @endif
                    @if ($data['to'])
                    <br>
                    {{ translate('to' )}} - {{ $data['to']?Carbon\Carbon::parse($data['to'])->format('d M Y'):'' }}
                    @endif
                    <br>
                    {{ translate('filter')  }}- {{  translate($data['filter']) }}
                    <br>
                    {{ translate('Search_Bar_Content')  }}- {{ $data['search'] ??translate('N/A') }}

                </th>
                <th> </th>
                <th></th>
                <th></th>
                <th></th>
                </tr>
        <tr>
            <th>{{ translate('sl') }}</th>
            <th>{{translate('messages.store')}}</th>
            <th>{{translate('messages.user')}}</th>
            <th>{{translate('messages.credit')}}</th>
            <th>{{translate('messages.debit')}}</th>
            <th>{{translate('messages.action')}}</th>
            <th>{{translate('messages.status')}}</th>
        </thead>
        <tbody>
        @foreach($data['transactions'] as $key => $item)
            <tr>
                <td>{{ $key+1}}</td>
                <td>{{$item->store->name}}</td>
                <td>{{$item?->user?->full_name}}</td>
                <td>{{$item['credit']}}</td>
                <td>{{$item['debit']}}</td>
                <td>{{strtoupper($item['action'])}}</td>
                <td>{{$item['status'] == 1 ? 'done' : 'hold'}}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
