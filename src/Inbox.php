<?php

namespace TempmailNl;

use DateTimeImmutable;
use DateTimeZone;

class Inbox
{
    public readonly string $address;

    private readonly DateTimeImmutable $createdAt;

    public function __construct(private readonly Tempmail $client, public readonly array $data)
    {
        $this->address = $data['address'];
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function waitForMessage(?string $subject = null, ?string $from = null, int $timeout = 60): array
    {
        return $this->client->waitForMessage($this->address, $this->createdAt, $subject, $from, $timeout);
    }

    public function messages(): array
    {
        return $this->client->listMessages(['to' => $this->address]);
    }

    public function delete(): void
    {
        $this->client->deleteInbox($this->address);
    }
}
