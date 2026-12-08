<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommunityAnnouncementData
{
    public static function validate(Request $request): array
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'poll_question' => ['nullable', 'string', 'max:200'],
            'poll_options' => ['nullable', 'array', 'max:5'],
            'poll_options.*' => ['nullable', 'string', 'max:100'],
        ]);
        $pollOptions = array_values(array_filter(array_map(
            static fn ($option) => trim((string) $option),
            $validated['poll_options'] ?? []
        ), static fn ($option) => $option !== ''));

        if (filled($validated['poll_question'] ?? null) !== (count($pollOptions) > 0) || (count($pollOptions) > 0 && count($pollOptions) < 2)) {
            throw ValidationException::withMessages([
                'poll_question' => 'Add a poll question and at least two poll options, or leave the poll blank.',
            ]);
        }

        $validated['poll_options'] = $pollOptions ?: null;

        return $validated;
    }
}
