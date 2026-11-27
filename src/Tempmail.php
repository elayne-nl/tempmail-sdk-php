<?php

namespace TempmailNl;

use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/** Thin client for the tempmail.nl API (https://tempmail.nl/docs/api). Only ext-curl and ext-json. */
class Tempmail
{
    private readonly string $apiKey;

    private readonly string $baseUrl;

    /** @var Closure(string, string, array<string, string>, ?string): array{0: int, 1: string} */
    private readonly Closure $transport;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null, ?callable $transport = null)
    {
        $apiKey ??= getenv('TEMPMAIL_API_KEY') ?: null;
        if ($apiKey === null) {
            throw new TempmailException('Set the API key or TEMPMAIL_API_KEY.');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl ?? (getenv('TEMPMAIL_BASE_URL') ?: 'https://tempmail.nl'), '/');
        $this->transport = $transport !== null ? Closure::fromCallable($transport) : $this->curl(...);
    }

    /** @return array{0: int, 1: mixed} status and the "data" part of the response */
    public function request(string $method, string $path, array $query = [], ?array $body = null): array
    {
        $query = array_filter($query, fn ($v) => $v !== null);
        $url = $this->baseUrl.'/api/v1'.$path.($query === [] ? '' : '?'.http_build_query($query));
        $payload = $body === null ? null : json_encode(array_filter($body, fn ($v) => $v !== null), JSON_THROW_ON_ERROR);
        [$status, $raw] = ($this->transport)($method, $url, [
            'Authorization' => 'Bearer '.$this->apiKey, 'Accept' => 'application/json', 'Content-Type' => 'application/json',
        ], $payload);
        $json = $raw === '' ? null : json_decode($raw, true);
        if ($status >= 400) {
            throw new TempmailException($json['message'] ?? 'HTTP '.$status, $status, $json);
        }

        return [$status, is_array($json) && array_key_exists('data', $json) ? $json['data'] : $json];
    }

    public function createInbox(?string $namespace = null, ?string $localPart = null): Inbox
    {
        return new Inbox($this, $this->request('POST', '/inboxes', body: ['namespace' => $namespace, 'local_part' => $localPart])[1]);
    }

    public function deleteInbox(string $address): void
    {
        $this->request('DELETE', '/inboxes/'.rawurlencode($address));
    }

    public function listMessages(array $filters = []): array
    {
        return $this->request('GET', '/messages', $filters)[1];
    }

    public function getMessage(string $id): array
    {
        return $this->request('GET', '/messages/'.$id)[1];
    }

    public function getReport(string $id): array
    {
        return $this->request('GET', '/messages/'.$id.'/report')[1];
    }

    public function shareReport(string $id): string
    {
        return $this->request('POST', '/messages/'.$id.'/report/share')[1]['url'];
    }

    /** First mail to $to after $since matching the filters; long-polls until $timeout seconds, then throws. */
    public function waitForMessage(string $to, DateTimeInterface|string|null $since = null, ?string $subject = null, ?string $from = null, int $timeout = 60): array
    {
        $since = $since instanceof DateTimeInterface ? $since->format(DATE_ATOM)
            : ($since ?? (new DateTimeImmutable('-5 minutes', new DateTimeZone('UTC')))->format(DATE_ATOM));
        $deadline = microtime(true) + $timeout;
        while (true) {
            $left = (int) ceil($deadline - microtime(true));
            if ($left <= 0) {
                throw new TempmailException("No mail to {$to} within {$timeout} s.", 408);
            }
            [$status, $data] = $this->request('GET', '/messages/wait', [
                'to' => $to, 'since' => $since, 'subject' => $subject, 'from' => $from, 'timeout' => min(25, $left),
            ]);
            if ($status === 200) {
                return $data;
            }
        }
    }

    /** @return array{0: int, 1: string} */
    private function curl(string $method, string $url, array $headers, ?string $body): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_HTTPHEADER => array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($headers), $headers),
            CURLOPT_POSTFIELDS => $body,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new TempmailException('Request failed: '.curl_error($ch));
        }

        return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string) $raw];
    }
}
