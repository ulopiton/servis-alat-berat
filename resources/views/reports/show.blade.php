@extends('layouts.master')

@section('title', $title)

@section('content')
    <section class="flex-1 bg-gray-100 p-4 sm:p-5">
        <div class="mx-auto max-w-screen-2xl px-4 lg:px-12">
            <div class="mb-5">
                <span class="text-sm text-gray-600">{{ $title }}</span>
            </div>

            @include('reports._card', [
                'reportType' => $report,
                'filterPrefix' => $prefix,
                'title' => $title,
                'description' => $description,
                'searchPlaceholder' => $searchPlaceholder,
                'filters' => $filters,
                'rows' => $rows,
                'columns' => array_combine($columns, $columns),
            ])
        </div>
    </section>
@endsection
