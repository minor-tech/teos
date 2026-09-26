{{-- resources/views/admin/scan-accuracy.blade.php --}}
{{-- How often teachers correct what each reader read, per kind of scan (last 90 days): lower is better.
     A table on larger screens, cards on phones; the corrected share as a small bar. --}}
@extends('layouts.app')

@section('title', __('admin.accuracy.title'))

@section('content')
    <x-page-header :title="__('admin.accuracy.title')" :back="route('admin.home')" :back-label="__('admin.accuracy.back')" :description="__('admin.accuracy.intro')" />
    @if ($rows->isEmpty())
        <x-empty-state icon="scan" :title="__('admin.accuracy.none')" />
    @else
        <div class="teos-card teos-table-card">
            <table class="teos-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('admin.accuracy.kind') }}</th>
                        <th scope="col">{{ __('admin.accuracy.reader') }}</th>
                        <th scope="col" class="text-end">{{ __('admin.accuracy.scans') }}</th>
                        <th scope="col" class="text-end">{{ __('admin.accuracy.values') }}</th>
                        <th scope="col">{{ __('admin.accuracy.corrected') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $rate = (int) $row->fields_read > 0 ? round(100 * (int) $row->fields_corrected / (int) $row->fields_read, 1) : null;
                        @endphp
                        <tr>
                            <th scope="row" class="teos-table-name">{{ $row->kind->label() }}</th>
                            <td data-label="{{ __('admin.accuracy.reader') }}" class="teos-reader">{{ $row->provider === 'file' ? __('admin.accuracy.file') : trim($row->provider.' · '.$row->model, ' ·') }}</td>
                            <td data-label="{{ __('admin.accuracy.scans') }}" class="text-md-end">{{ $row->scans }}</td>
                            <td data-label="{{ __('admin.accuracy.values') }}" class="text-md-end">{{ number_format((int) $row->fields_read) }}</td>
                            <td data-label="{{ __('admin.accuracy.corrected') }}">
                                @if ($rate !== null)
                                    <span class="teos-rate">
                                        <span class="fw-semibold teos-num">{{ $rate }}%</span>
                                        <span class="progress" aria-hidden="true"><span @class(['progress-bar', 'bg-warning' => $rate >= 10]) style="width: {{ min(100, $rate) }}%"></span></span>
                                    </span>
                                @else
                                    –
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-2">{{ __('admin.accuracy.help') }}</p>
    @endif
@endsection
