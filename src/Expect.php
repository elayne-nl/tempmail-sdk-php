<?php

namespace TempmailNl;

/** Small assertions that return what they found and throw with a readable reason. Works in any test runner. */
final class Expect
{
    public static function link(array $message, string $pattern): string
    {
        foreach ($message['links'] as $link) {
            if (self::matches($link, $pattern)) {
                return $link;
            }
        }
        throw new TempmailException("No link matching {$pattern} in: ".(implode(', ', $message['links']) ?: '(none)'));
    }

    public static function code(array $message, ?int $length = null): string
    {
        foreach ($message['codes'] as $code) {
            if ($length === null || strlen($code) === $length) {
                return $code;
            }
        }
        throw new TempmailException('No '.($length ? "{$length}-digit " : '').'code in the mail.');
    }

    public static function passesAuthentication(array $message): array
    {
        if (($message['auth']['verdict'] ?? null) === 'pass') {
            return $message['auth'];
        }
        throw new TempmailException('Sender check is "'.($message['auth']['verdict'] ?? 'not checked').'".');
    }

    public static function scoreAtLeast(array $report, float $min): float
    {
        if ($report['score'] >= $min) {
            return (float) $report['score'];
        }
        $issues = array_map(fn ($c) => trim("- [{$c['status']}] {$c['title']} ".($c['fix'] ?? '')),
            array_filter($report['checks'], fn ($c) => in_array($c['status'], ['fail', 'warn'], true)));
        throw new TempmailException("Deliverability score {$report['score']}/10 is below {$min}:\n".implode("\n", $issues));
    }

    /** Plain substring, or a regular expression when it starts and ends with "/" or "#". */
    private static function matches(string $value, string $pattern): bool
    {
        return preg_match('/^([\/#]).+\1[a-z]*$/s', $pattern) === 1 ? preg_match($pattern, $value) === 1 : str_contains($value, $pattern);
    }
}
