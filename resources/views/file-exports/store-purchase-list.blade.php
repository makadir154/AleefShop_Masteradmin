<div class="row">
    <div class="col-lg-12 text-center "><h1 >{{ translate('purchase_list') }}</h1></div>
    <div class="col-lg-12">



    <table>
        <thead>
            <tr>
                <th>{{ translate('Analytics') }}</th>
                <th></th>
                <th></th>
                <th>
                    {{ translate('total_purchases')  }}- {{ $data['purchases']->count() }}
                    <br>
                    {{ translate('active_purchases')  }}- {{ $data['purchases']->where('status',1)->count() }}
                    <br>
                    {{ translate('inactive_purchases')  }}- {{ $data['purchases']->where('status',0)->count() }}
                </th>
                <th> </th>
                <th></th>
                <th></th>
                <th></th>
            </tr>
            <tr>
                <th>{{ translate('Search_Criteria') }}</th>
                <th></th>
                <th></th>
                <th>
                    {{ translate('Search_Bar_Content')  }}- {{ $data['search'] ??translate('N/A') }}

                </th>
                <th> </th>
                <th></th>
                <th></th>
                <th></th>
                </tr>
        <tr>
            <th>{{ translate('sl') }}</th>
            <th>{{translate('Item')}}</th>
            <th>{{translate('Supplier')}}</th>
            <th>{{translate('quantity')}}</th>
            <th>{{translate('unit_cost')}}</th>
            <th>{{translate('purchase_date')}}</th>
        </thead>
        <tbody>
        @foreach($data['purchases'] as $key => $purchase)
        <tr>
            <td>{{$key+1}}</td>
            <td>{{  $purchase['item']['name']  }}</td>
            <td>{{  $purchase['supplier']['name']  }}</td>
            <td>{{  $purchase['quantity']  }}</td>
            <td>{{  $purchase['unit_cost']  }}</td>
            <td>{{  $purchase['purchase_date']  }}</td>
          
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
