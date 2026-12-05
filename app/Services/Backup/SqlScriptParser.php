<?php

namespace App\Services\Backup;

class SqlScriptParser
{
    public function parse(string $sql): array
    {
        $sql = $this->quitarBom($sql);
        $statements = [];
        $current = '';
        $length = strlen($sql);
        $inString = false;
        $quote = '';
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($char === "\n" || $char === "\r") {
                    $inLineComment = false;
                    $current .= ' ';
                }

                continue;
            }

            if ($inBlockComment) {
                if ($char === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                    $current .= ' ';
                }

                continue;
            }

            if ($inString) {
                $current .= $char;

                if ($char === '\\' && $quote !== '`') {
                    if ($i + 1 < $length) {
                        $current .= $sql[++$i];
                    }

                    continue;
                }

                if ($char === $quote) {
                    if ($next === $quote) {
                        $current .= $sql[++$i];

                        continue;
                    }

                    $inString = false;
                }

                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $inString = true;
                $quote = $char;
                $current .= $char;

                continue;
            }

            if ($char === '-' && $next === '-') {
                $tercero = $i + 2 < $length ? $sql[$i + 2] : '';

                if ($tercero === '' || ctype_space($tercero)) {
                    $inLineComment = true;
                    $i++;

                    continue;
                }
            }

            if ($char === '#') {
                $inLineComment = true;

                continue;
            }

            if ($char === '/' && $next === '*') {
                $inBlockComment = true;
                $current .= ' ';
                $i++;

                continue;
            }

            if ($char === ';') {
                $this->agregar($statements, $current);
                $current = '';

                continue;
            }

            $current .= $char;
        }

        $this->agregar($statements, $current);

        return $statements;
    }

    private function agregar(array &$statements, string $statement): void
    {
        $statement = trim($statement);

        if ($statement !== '') {
            $statements[] = $statement;
        }
    }

    private function quitarBom(string $sql): string
    {
        if (str_starts_with($sql, "\xEF\xBB\xBF")) {
            return substr($sql, 3);
        }

        return $sql;
    }
}
