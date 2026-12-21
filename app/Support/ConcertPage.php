<?php

namespace App\Support;

class ConcertPage
{
    public static function response(array $data, bool $preview = false, ?string $backUrl = null, ?array $ticket = null, ?string $previewLabel = null, ?array $popup = null)
    {
        $data = ConcertDefaults::display($data);
        $sections = array_values(array_filter($data['sections'], fn ($s) => $s['visible'] && ($s['key'] !== 'officials' || array_filter(array_column($data['officials'] ?? [], 'people')))));

        return response()
            ->view('concert', [
                'data' => $data,
                'sections' => $sections,
                'theme' => $data['theme'],
                'fontsUrl' => ConcertDefaults::fontsUrl($data['theme']),
                'youtubeId' => $data['hero']['videoType'] === 'youtube'
                    ? ConcertDefaults::youtubeId($data['hero']['youtubeUrl'])
                    : null,
                'preview' => $preview,
                'backUrl' => $backUrl,
                'ticket' => $ticket,
                'previewLabel' => $previewLabel,
                'popup' => $popup && Popup::visible($popup) ? $popup : null,
            ])
            ->header('Cache-Control', 'no-cache, must-revalidate');
    }
}
