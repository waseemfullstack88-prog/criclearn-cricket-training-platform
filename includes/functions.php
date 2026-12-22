<?php
function get_youtube_embed_url($url): string
{
    $parts = parse_url($url);

    if ($parts === false || empty($parts['host'])) {
        return '';
    }

    $host = strtolower($parts['host']);
    $path = $parts['path'] ?? '';
    $videoId = '';

    if (($host === 'www.youtube.com' || $host === 'youtube.com') && $path === '/watch') {
        $query = [];
        parse_str($parts['query'] ?? '', $query);
        $videoId = $query['v'] ?? '';
    } elseif ($host === 'youtu.be') {
        $videoId = ltrim($path, '/');
    } elseif (($host === 'www.youtube.com' || $host === 'youtube.com') && strpos($path, '/embed/') === 0) {
        $videoId = substr($path, strlen('/embed/'));
    }

    if ($videoId === '') {
        return '';
    }

    return 'https://www.youtube.com/embed/' . $videoId;
}

function get_google_drive_embed_url($google_drive_id): string
{
    if (empty($google_drive_id)) {
        return '';
    }
    
    return 'https://drive.google.com/file/d/' . $google_drive_id . '/preview';
}
