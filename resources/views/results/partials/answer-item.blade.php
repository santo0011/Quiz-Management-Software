{{-- $questionNumber: the question's exam-wide serial (Exam::questionNumbers()), numbering Summary child questions 1, 2, 3... in line with standalone ones, exactly as on the exam's question list. --}}
@php($numberLabel = $questionNumber ?? ($question->passage_group_id ? chr(65 + $itemIndex) : $itemIndex + 1))

<article class="question-admin-item {{ $question->passage_group_id ? 'passage-child-item' : '' }}">
    <div class="question-item-header">
        <div class="question-number-badge">
            {{ $numberLabel }}
        </div>
        <div class="question-item-content">
            <div class="question-item-meta">
                <span class="question-marks-badge {{ $answer?->is_correct ? 'correct' : ($answer?->question_option_id ? 'wrong' : 'unanswered') }}">
                    <i class="bi {{ $answer?->is_correct ? 'bi-check-circle-fill' : ($answer?->question_option_id ? 'bi-x-circle-fill' : 'bi-dash-circle-fill') }}"></i>
                    {{ $answer?->is_correct ? 'Correct' : ($answer?->question_option_id ? 'Wrong' : 'Unanswered') }} · {{ $answer?->marks_awarded ?? 0 }} marks
                </span>
                @if ($question->category)
                    <span class="question-marks-badge question-category-badge">
                        <i class="bi bi-tag-fill"></i>
                        {{ $question->category->name }}
                    </span>
                @endif
            </div>
            <div class="math-content passage-preview question-item-text">{!! \App\Support\MathContent::sanitizeForDisplay($question->question_text) !!}</div>
        </div>
    </div>
    <div class="option-preview">
        <div class="option-preview-item {{ $answer?->is_correct ? 'correct' : '' }}">
            <span class="option-letter">
                <i class="bi bi-person-check-fill"></i>
            </span>
            <div class="math-content option-text option-html option-html-labeled"><strong>{{ $selectedLabel ?? 'Selected' }}:</strong> @if ($answer?->selectedOption){!! $answer->selectedOption->option_html !!}@else Not answered @endif</div>
        </div>
        @if (! $answer?->is_correct)
            <div class="option-preview-item correct">
                <span class="option-letter">
                    <i class="bi bi-check2-circle"></i>
                </span>
                <div class="math-content option-text option-html option-html-labeled"><strong>Correct:</strong> {!! $question->options->firstWhere('is_correct', true)?->option_html !!}</div>
            </div>
        @endif
    </div>

    {{-- Explanations are for staff only: shown on the Branch and Teacher result
         pages (they pass showExplanation => true), never to Students/Guardians. --}}
    @if (($showExplanation ?? false) && $question->explanation)
        <div class="question-explanation">
            <div class="explanation-icon">
                <i class="bi bi-lightbulb-fill"></i>
            </div>
            <div>
                <strong>Explanation</strong>
                <div class="math-content mb-0">{!! \App\Support\MathContent::sanitizeForDisplay($question->explanation) !!}</div>
            </div>
        </div>
    @endif
</article>
