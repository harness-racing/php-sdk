<?php

declare(strict_types=1);

namespace HarnessRacing\Webhook;

/**
 * One event: from the stream (Server-Sent Events) or from a webhook delivery.
 */
final class Event
{
    /**
     * @param array<string, mixed>|null $data the event's payload, decoded
     */
    public function __construct(
        public readonly ?string $id,
        public readonly string $type,
        public readonly ?array $data,
        public readonly string $raw,
    ) {
    }

    /** Reads one block of an event stream (the lines between two blank lines). Null for a comment or heartbeat. */
    public static function fromSse(string $block): ?self
    {
        $id = null;
        $type = 'message';
        $data = [];
        foreach (explode("\n", $block) as $line) {
            if ($line === '' || $line[0] === ':') {
                continue;
            }
            $p = strpos($line, ':');
            $field = $p === false ? $line : substr($line, 0, $p);
            $value = $p === false ? '' : ltrim(substr($line, $p + 1), ' ');
            match ($field) {
                'id' => $id = $value,
                'event' => $type = $value,
                'data' => $data[] = $value,
                default => null,
            };
        }
        if ($data === [] && $id === null) {
            return null;
        }
        $raw = implode("\n", $data);
        $json = json_decode($raw, true);
        return new self($id, $type, is_array($json) ? $json : null, $raw);
    }

    /** A stream heartbeat: an id and a comment, no event. */
    public function isHeartbeat(): bool
    {
        return $this->type === 'message' && $this->raw === '';
    }

    /** A webhook delivery's body. */
    public static function fromWebhook(string $body): self
    {
        $json = json_decode($body, true);
        $json = is_array($json) ? $json : null;
        return new self(
            isset($json['id']) ? (string) $json['id'] : null,
            (string) ($json['event'] ?? ($json['type'] ?? 'message')),
            $json,
            $body,
        );
    }
}
