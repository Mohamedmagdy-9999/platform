@extends('admin.layout')

@section('content')
    <div class="ad-head"><h1>{{ trans('main.members') }}</h1></div>

    <div class="ad-card">
        <div class="table-responsive">
            <table id="file-datatable" class="table text-nowrap w-100">
                <thead>
                    <tr><th>#</th><th>{{ trans('main.st_name') }}</th><th>{{ trans('main.st_email') }}</th><th>{{ trans('main.st_phone') }}</th><th>{{ trans('main.st_projects') }}</th><th>{{ trans('main.st_status') }}</th><th>{{ trans('main.action') }}</th></tr>
                </thead>
                <tbody>
                    @foreach($members as $member)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->email }}</td>
                            <td>{{ $member->phone }}</td>
                            <td>{{ $member->projects_count }}</td>
                            <td>{{ trans('main.st_state_' . $member->status) }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('admin.member.show', $member->id) }}" class="ad-icon-btn" title="{{ trans('main.st_manage') }}"><i class="fa fa-eye"></i></a>
                                    @allowed('admin.member.toggle')
                                        <form action="{{ route('admin.member.toggle', $member->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <button class="ad-icon-btn" title="{{ trans($member->status === 'active' ? 'main.st_suspend' : 'main.st_activate') }}"><i class="fa {{ $member->status === 'active' ? 'fa-pause' : 'fa-play' }}"></i></button>
                                        </form>
                                    @endallowed
                                    @include('admin.partials.row-actions', ['resource' => 'member', 'delete' => route('admin.member.destroy', $member->id), 'name' => $member->name])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
