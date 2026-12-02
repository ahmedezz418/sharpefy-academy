<?php

namespace App\Support;

/** Validate PCM metadata and byte counts only; never transcode or trust a client duration. */
class WaveAudio
{
    public static function valid(string $path, int $maxSeconds): bool
    {
        $size = filesize($path);
        $h = fopen($path, 'rb');
        try {
            $head = fread($h, 12);
            if (strlen($head) !== 12 || substr($head, 0, 4) !== 'RIFF' || substr($head, 8, 4) !== 'WAVE'
                || unpack('V', substr($head, 4, 4))[1] !== $size - 8) {
                return false;
            }
            $format = false;
            $bytes = 0;
            $dataChunks = 0;
            for ($i = 0; $i < 100 && ftell($h) + 8 <= $size; $i++) {
                $chunk = fread($h, 8);
                $length = unpack('V', substr($chunk, 4, 4))[1];
                $start = ftell($h);
                if ($start + $length > $size) {
                    return false;
                }
                if (substr($chunk, 0, 4) === 'fmt ') {
                    if ($length < 16) {
                        return false;
                    }
                    $f = unpack('vformat/vchannels/Vrate/VbyteRate/valign/vbits', fread($h, 16));
                    $format = $f === ['format' => 1, 'channels' => 1, 'rate' => 16000, 'byteRate' => 32000, 'align' => 2, 'bits' => 16];
                } elseif (substr($chunk, 0, 4) === 'data') {
                    $bytes += $length;
                    $dataChunks++;
                } else {
                    return false;
                }
                fseek($h, $start + $length + ($length % 2));
            }

            return $format && $dataChunks === 1 && ftell($h) === $size && $bytes > 0 && $bytes % 2 === 0 && $bytes <= $maxSeconds * 32000;
        } finally {
            fclose($h);
        }
    }
}
