@extends('layouts.branch')

@section('title', 'Add Passage Questions')
@section('page-title', 'Add Passage Questions')

@section('content')
    <section class="content-panel">
        <div class="panel-header">
            <div>
                <h2>{{ $exam->title }}</h2>
                <p>Add MCQ questions under this passage.</p>
            </div>
            <a href="{{ route('branch.passage-groups.edit', $passageGroup) }}" class="btn btn-soft">
                <i class="bi bi-pencil-fill"></i>
                Edit Passage
            </a>
        </div>

        <section class="question-card mb-4">
            <div class="question-card-header">
                <span class="question-card-icon accent"><i class="bi bi-file-earmark-text-fill"></i></span>
                <div>
                    <h3>{{ $passageGroup->title }}</h3>
                    <p>Passage shown to students above these questions.</p>
                </div>
            </div>
            <div class="question-card-body">
                <div class="math-content">{!! \App\Support\MathContent::sanitizeForDisplay($passageGroup->content) !!}</div>
            </div>
        </section>

            @include('questions.partials.multi-form', [
                'prefix' => 'branch',
                'action' => route('branch.passage-groups.questions.store', [$exam, $passageGroup]),
                'button' => 'Save Questions',
                'defaultMarks' => $exam->marks_per_question ?? 1,
                'existingQuestions' => $passageGroup->questions,
                'numberStart' => $exam->questionCountBefore($passageGroup),
                'categories' => $categories,
            ])
    </section>
@endsection
