{{-- resources/views/admin/scan-accuracy.blade.php --}}
{{-- How often teachers correct what the AI read, per kind of scan and model (last 90 days). --}}
@extends('layouts.app')

@section('title', __('admin.accuracy.title'))

@section('content')
    <p class="mb-1"><a href="{{ route('admin.home') }}">{{ __('admin.accuracy.back') }}</a></p>
    <h1 class="teos-page-title">{{ __('admin.accuracy.title') }}</h1>
    <p class="text-muted">{{ __('admin.accuracy.intro') }}</p>

    @if ($rows->isEmpty())
        <x-empty-state :title="__('admin.accuracy.none')" />
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th scope="col">{{ __('admin.accuracy.kind') }}</th>
                        <th scope="col">{{ __('admin.accuracy.reader') }}</th>
                        <th scope="col" class="text-end">{{ __('admin.accuracy.scans') }}</th>
                        <th scope="col" class="text-end">{{ __('admin.accuracy.values') }}</th>
                        <th scope="col" class="text-end">{{ __('admin.accuracy.corrected') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row->kind->label() }}</td>
                            <td class="small">{{ $row->provider === 'file' ? __('admin.accuracy.file') : trim($row->provider.' · '.$row->model, ' ·') }}</td>
                            <td class="text-end">{{ $row->scans }}</td>
                            <td class="text-end">{{ number_format((int) $row->fields_read) }}</td>
                            <td class="text-end fw-semibold">{{ (int) $row->fields_read > 0 ? round(100 * (int) $row->fields_corrected / (int) $row->fields_read, 1).'%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted">{{ __('admin.accuracy.help') }}</p>
    @endif
@endsection
