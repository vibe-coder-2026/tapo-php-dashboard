<?php

declare(strict_types=1);

namespace Tapo;

class WorkerClient
{
    private const TIMEOUT     = 3.0;
    private const RAW_TIMEOUT = 8.0;
    private const READ_BUFFER = 65536;

    public function __construct(private readonly DeviceRegistry $registry) {}

    public function query(string $id, string $action = 'status', array $extra = []): array
    {
        $offline = $this->offline($id);
        $timeout = $action === 'raw' ? self::RAW_TIMEOUT : self::TIMEOUT;
        $sock    = @stream_socket_client('unix://' . $this->registry->socketPath($id), $errno, $errstr, $timeout);
        if ($sock === false) {
            return $offline;
        }
        stream_set_timeout($sock, (int) $timeout);
        fwrite($sock, json_encode(['action' => $action] + $extra) . "\n");
        // 'raw' does live device round-trips inside the worker and replies with a bigger payload.
        $line = fgets($sock, self::READ_BUFFER);
        fclose($sock);

        if ($line === false) {
            return $offline;
        }
        $state = json_decode(trim($line), true);
        return is_array($state) ? $state : $offline;
    }

    public function collectAll(): array
    {
        $states = [];
        foreach (array_keys($this->registry->devices()) as $id) {
            $states[] = $this->query($id, 'status');
        }
        return $states;
    }

    private function offline(string $id): array
    {
        $type = $this->registry->devices()[$id]['type'] ?? 'tapo';
        return [
            'id' => $id, 'type' => $type, 'name' => $id,
            'on' => false, 'power_w' => null,
            'brightness' => null, 'color_temp' => null,
            'online' => false, 'ts' => 0,
        ];
    }
}
