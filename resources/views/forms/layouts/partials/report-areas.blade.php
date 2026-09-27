{{-- resources/views/forms/layouts/partials/report-areas.blade.php --}}
{{-- The termly report's learning areas: level (and marks % where used) and the subject teacher's comment. Uses $render. --}}
@if (($render['areas'] ?? []) !== [])
    <table class="teos-form-table teos-report-areas">
        <thead>
            <tr>
                <th scope="col">{{ __('forms.report.area') }}</th>
                <th scope="col">{{ __('forms.report.level') }}</th>
                <th scope="col">{{ __('forms.report.marks') }}</th>
                <th scope="col">{{ __('forms.report.comment') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($render['areas'] as $area)
                <tr>
                    <th scope="row">{{ $area['name'] }}</th>
                    <td>{{ $area['level'] ? $area['level'].' · '.__('assessments.levels.'.$area['level']) : '' }}</td>
                    <td>{{ $area['percent'] ?? '' }}</td>
                    <td>{{ $area['approved'] || $document->isLocked() ? $area['comment'] : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
