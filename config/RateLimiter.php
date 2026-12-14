<?php

class RateLimiter {
    private $limit;
    private $window;
    private $storageDir;

    public function __construct($limit = 100, $window = 60) {
        $this->limit = $limit;
        $this->window = $window;
        $this->storageDir = __DIR__ . '/../storage/rate_limit';

        // Создаем директорию если её нет
        if (!file_exists($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }

        // Очищаем старые файлы при каждом 100-м запросе
        if (rand(1, 100) === 1) {
            $this->cleanOldFiles();
        }
    }

    private function cleanOldFiles() {
        $files = glob($this->storageDir . '/*.json');
        $now = time();

        foreach ($files as $file) {
            // Если файл старше чем window * 2 (двойной период)
            if ($now - filemtime($file) > $this->window * 2) {
                unlink($file);
            }
        }
    }

    public function checkLimit($identifier) {
        $file = $this->storageDir . '/' . md5($identifier) . '.json';
        $now = time();

        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);

            // Очищаем старые записи
            $data['requests'] = array_filter($data['requests'], function($timestamp) use ($now) {
                return $now - $timestamp < $this->window;
            });

            if (count($data['requests']) >= $this->limit) {
                return false;
            }

            $data['requests'][] = $now;
        } else {
            $data = ['requests' => [$now]];
        }

        file_put_contents($file, json_encode($data));
        return true;
    }

    public function getRemainingRequests($identifier) {
        $file = $this->storageDir . '/' . md5($identifier) . '.json';

        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            $now = time();
            $data['requests'] = array_filter($data['requests'], function($timestamp) use ($now) {
                return $now - $timestamp < $this->window;
            });
            return max(0, $this->limit - count($data['requests']));
        }

        return $this->limit;
    }

    public function getLimit() {
        return $this->limit;
    }

    public function getStorageDir() {
        return $this->storageDir;
    }
}
