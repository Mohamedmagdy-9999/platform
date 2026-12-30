@extends('admin.layout')

@section('content')
    <div class="ad-head"><h1>{{ trans('main.platform') }}</h1></div>

    <div class="row g-3 mb-3">
        @foreach($cards as $key => $value)
            <div class="col-6 col-lg-2">
                <div class="ad-card h-100 mb-0"><div class="text-muted">{{ trans('main.' . $key) }}</div><h3 class="m-0">{{ $value }}</h3></div>
            </div>
        @endforeach
    </div>

    @if($missing)
        <div class="alert alert-warning">{{ trans('main.st_apk_missing') }} <span dir="ltr">{{ implode(', ', $missing) }}</span></div>
    @endif

    <div class="ad-card">
        <form action="{{ route('admin.platform.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="payment_ar">{{ trans('main.st_payment_ar') }}</label>
                    <textarea id="payment_ar" name="payment_ar" class="form-control" rows="4" dir="rtl">{{ old('payment_ar', $payment_ar) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="payment_en">{{ trans('main.st_payment_en') }}</label>
                    <textarea id="payment_en" name="payment_en" class="form-control" rows="4" dir="ltr">{{ old('payment_en', $payment_en) }}</textarea>
                </div>
            </div>
            @allowed('admin.platform.update')
                <div class="ad-actions justify-content-end mt-3"><button class="btn btn-primary px-4">{{ trans('main.save') }}</button></div>
            @endallowed
        </form>
    </div>

    <div class="ad-card">
        <div class="table-responsive">
            <table id="file-datatable" class="table text-nowrap w-100">
                <thead>
                    <tr><th>#</th><th>{{ trans('main.st_project_name') }}</th><th>{{ trans('main.st_member') }}</th><th>{{ trans('main.st_type') }}</th><th>{{ trans('main.st_status') }}</th><th>{{ trans('main.action') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($projects as $project)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $project->name }}</td>
                            <td>{{ optional($project->member)->name }}</td>
                            <td>{{ trans('main.st_type_' . $project->type) }}</td>
                            <td>{{ trans($project->is_blocked ? 'main.st_state_blocked' : ($project->is_published ? 'main.st_online' : 'main.st_draft')) }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    @if($project->isLive())
                                        <a href="{{ $project->url }}" target="_blank" class="ad-icon-btn" title="{{ trans('main.st_preview') }}"><i class="fa fa-eye"></i></a>
                                    @endif
                                    @allowed('admin.platform.toggle')
                                        <form action="{{ route('admin.platform.toggle', $project->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <button class="ad-icon-btn" title="{{ trans($project->is_blocked ? 'main.st_unblock' : 'main.st_block') }}"><i class="fa {{ $project->is_blocked ? 'fa-unlock' : 'fa-ban' }}"></i></button>
                                        </form>
                                    @endallowed
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
