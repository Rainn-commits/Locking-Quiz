<?php

namespace App\Services;

use InvalidArgumentException;

class QuestionCsvParser
{
    private const OPTION_KEYS = ['a', 'b', 'c', 'd', 'e'];

    /**
     * @return array{questions: array<int, array{prompt: string, options: array<int, array{text: string, is_correct: bool}>}>, errors: array<int, string>}
     */
    public function parseFile(string $path): array
    {
        $content = file_get_contents($path);

        if ($content === false) {
            throw new InvalidArgumentException('File CSV tidak dapat dibaca.');
        }

        return $this->parseString($content);
    }

    /**
     * @return array{questions: array<int, array{prompt: string, options: array<int, array{text: string, is_correct: bool}>}>, errors: array<int, string>}
     */
    public function parseString(string $content): array
    {
        $content = $this->toUtf8($content);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // buang BOM dari Excel
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        $lines = $this->readRows($content, $this->detectDelimiter($content));

        if ($lines === []) {
            throw new InvalidArgumentException('File CSV kosong.');
        }

        $header = array_map(fn ($h) => strtolower($this->toText($h)), array_shift($lines));

        if (! in_array('soal', $header, true) || ! in_array('jawaban', $header, true)) {
            throw new InvalidArgumentException('Header CSV harus berisi kolom "soal", "a", "b", ..., dan "jawaban".');
        }

        $questions = [];
        $errors = [];

        $nomor = 0;

        foreach ($lines as $row) {
            $row = array_map(fn ($cell) => $this->toText($cell), $row);

            if (implode('', $row) === '') {
                continue; 
            }

            $nomor++;

            $data = [];
            foreach ($header as $col => $name) {
                $data[$name] = $row[$col] ?? '';
            }

            $prompt = $data['soal'];
            $answer = strtolower($data['jawaban']);

            if ($prompt === '') {
                $errors[] = "Soal no. {$nomor}: kolom soal kosong.";
                continue;
            }

            $options = [];
            $answerFound = false;

            foreach (self::OPTION_KEYS as $key) {
                $text = $data[$key] ?? '';
                if ($text === '') {
                    continue;
                }

                $isCorrect = $key === $answer;
                $answerFound = $answerFound || $isCorrect;

                $options[] = ['text' => mb_substr($text, 0, 255), 'is_correct' => $isCorrect];
            }

            if (count($options) < 2) {
                $errors[] = "Soal no. {$nomor}: minimal dua pilihan jawaban.";
                continue;
            }

            if (! $answerFound) {
                $errors[] = "Soal no. {$nomor}: jawaban \"{$data['jawaban']}\" tidak cocok dengan pilihan yang terisi.";
                continue;
            }

            $poin = $data['poin'] ?? ($data['points'] ?? '');
            if ($poin === '') {
                $poin = 1;
            } elseif (! ctype_digit($poin) || (int) $poin < 1 || (int) $poin > 100) {
                $errors[] = "Soal no. {$nomor}: poin \"{$poin}\" harus angka bulat 1–100.";
                continue;
            }

            $questions[] = ['prompt' => $prompt, 'options' => $options, 'points' => (int) $poin];
        }

        return ['questions' => $questions, 'errors' => $errors];
    }

    public function toText(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }

        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 10, '.', ''), '0'), '.');
        }

        $text = (string) $value;
        $text = str_replace("\u{00A0}", ' ', $text);  
        $text = preg_replace('/[ \t]+/u', ' ', $text);  

        return trim($text);
    }

    private function detectDelimiter(string $content): string
    {
        $firstLine = strtok($content, "\n") ?: '';

        return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    }

    /**
     * @return array<int, array<int, string|null>>
     */
    private function readRows(string $content, string $delimiter): array
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    private function toUtf8(string $content): string
    {
        if (mb_check_encoding($content, 'UTF-8')) {
            return $content;
        }

        return mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    }
}
