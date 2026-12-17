<?php

namespace App;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** The songs of a folder: its audio files, and the YouTube links in its youtube.txt. */
class SongList
{
    public static function in(string $folder): Collection
    {
        return File::isDirectory($folder) ? self::files($folder)->concat(self::videos("$folder/youtube.txt")) : collect();
    }

    private static function files(string $folder): Collection
    {
        return collect(File::files($folder))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['mp3', 'm4a', 'ogg']))
            ->sortBy(fn ($file) => $file->getFilename(), SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn ($file) => [
                // "Artist - Title (Official Audio) more words" becomes "Artist - Title".
                'title' => Str::of($file->getFilenameWithoutExtension())
                    ->replaceMatches('/\s*[(\[][^)\]]*\b(official|audio|lyrics?|video|visualizer)\b.*$/iu', '')
                    ->squish()->value(),
                'url' => '/music/'.rawurlencode($file->getFilename()).'?v='.$file->getMTime(),
            ])->values();
    }

    /** One link on each line, with an optional title after a "|". Lines that start with # are notes. */
    private static function videos(string $list): Collection
    {
        return collect(File::isFile($list) ? File::lines($list) : [])
            ->reject(fn ($line) => str_starts_with(trim($line), '#'))
            ->map(function ($line) {
                [$link, $title] = array_pad(explode('|', $line, 2), 2, '');

                return preg_match('~(?:[?&]v=|youtu\.be/|/shorts/|/embed/|/live/)([\w-]{11})(?![\w-])~', $link, $found)
                    ? ['title' => trim($title), 'youtube' => $found[1]]
                    : null;
            })->filter()->unique('youtube')->values();
    }
}
