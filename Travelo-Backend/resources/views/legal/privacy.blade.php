@extends('legal.layout')

@section('page_title', __('legal.privacy.title'))
@section('page_subtitle', __('legal.privacy.meta'))
@section('page_description', __('legal.privacy.meta'))

@section('content')
    <p class="intro">{{ __('legal.privacy.intro', ['entity' => $entity]) }}</p>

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
