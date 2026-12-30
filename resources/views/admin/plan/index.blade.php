@extends('admin.layout')

@section('content')
    <div class="ad-head"><h1>{{ trans('main.plans') }}</h1></div>

    @allowed('admin.plan.store')
    <div class="ad-card">
        <form action="{{ route('admin.plan.store') }}" method="POST">
            @csrf
            @include('admin.plan._form', ['plan' => null])
        </form>
    </div>
    @endallowed

    <div class="ad-card">
        <div class="table-responsive">
            <table id="file-datatable" class="table text-nowrap w-100">
                <thead>
                    <tr><th>#</th><th>{{ trans('main.arabic_name') }}</th><th>{{ trans('main.english_name') }}</th><th>{{ trans('main.st_price') }}</th><th>{{ trans('main.st_period_days') }}</th><th>{{ trans('main.st_max_projects') }}</th><th>{{ trans('main.st_max_pages') }}</th><th>APK</th><th>{{ trans('main.st_visible') }}</th><th>{{ trans('main.action') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($plans as $plan)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $plan->name_ar }}</td>
                            <td>{{ $plan->name_en }}</td>
                            <td>{{ number_format($plan->price, 2) }}</td>
                            <td>{{ $plan->period_days }}</td>
                            <td>{{ $plan->max_projects }}</td>
                            <td>{{ $plan->max_pages }}</td>
                            <td><i class="fa {{ $plan->allow_apk ? 'fa-check' : 'fa-minus' }}"></i></td>
                            <td><i class="fa {{ $plan->is_active ? 'fa-check' : 'fa-minus' }}"></i></td>
                            <td>
                                @include('admin.partials.row-actions', ['resource' => 'plan', 'edit' => route('admin.plan.edit', $plan->id), 'delete' => route('admin.plan.destroy', $plan->id), 'name' => $plan->localName()])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
