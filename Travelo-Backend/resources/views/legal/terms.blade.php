@extends('legal.layout')

@section('page_title', __('legal.terms.title'))
@section('page_subtitle', __('legal.terms.meta'))
@section('page_description', __('legal.terms.meta'))

@section('content')
    <p class="intro">{{ __('legal.terms.intro', ['entity' => $entity]) }}</p>

    @foreach ($sections as $index => $section)
        <section>
            <h2>{{ $index + 1 }}. {{ $section['heading'] }}</h2>

            @foreach ($section['paragraphs'] ?? [] as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach

            @if (! empty($section['bullets']))
                <ul>
                    @foreach ($section['bullets'] as $bullet)
                        <li>{{ $bullet }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
@endsection
