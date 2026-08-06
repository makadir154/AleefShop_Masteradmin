<div class="row">
    <div class="col-lg-12 text-center "><h1 >{{ translate('supplier_list') }}</h1></div>
    <div class="col-lg-12">



    <table>
        <thead>
            <tr>
                <th>{{ translate('Analytics') }}</th>
                <th></th>
                <th></th>
                <th>
                    {{ translate('total_suppliers')  }}- {{ $data['suppliers']->count() }}
                    <br>
                    {{ translate('active_suppliers')  }}- {{ $data['suppliers']->where('status',1)->count() }}
                    <br>
                    {{ translate('inactive_suppliers')  }}- {{ $data['suppliers']->where('status',0)->count() }}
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
            <th>{{translate('name')}}</th>
            <th>{{translate('phone')}}</th>
            <th>{{translate('email')}}</th>
            <th>{{translate('address')}}</th>
            <th>{{translate('is_active')}}</th>
        </thead>
        <tbody>
        @foreach($data['suppliers'] as $key => $supplier)
        <tr>
            <td>{{$key+1}}</td>
            <td>{{  $supplier['name']  }}</td>
            <td>{{  $supplier['phone']  }}</td>
            <td>{{  $supplier['email']  }}</td>
            <td>{{  $supplier['address']  }}</td>
            <td>{{  $supplier['status'] ? 'active' : 'In-active'  }}</td>
          
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
