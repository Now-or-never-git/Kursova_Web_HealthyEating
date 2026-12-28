<?php

declare(strict_types=1);

namespace app\models;

use JsonException;
use Yii;
use yii\helpers\FileHelper;

/**
 * JSON-копія таблиці reviews у файлі data/comments.json.
 * Головне сховище — база даних, тому файл щоразу перезаписується з неї.
 */
class ReviewJsonFile
{
    private string $path;

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? Yii::getAlias('@app/data/comments.json');
    }

    /**
     * Відгуки з файлу. Відсутній або пошкоджений файл дає порожній масив.
     */
    public function read(): array
    {
        if (!is_file($this->path) || ($handle = fopen($this->path, 'r')) === false) {
            return [];
        }

        flock($handle, LOCK_SH);
        $json = (string) stream_get_contents($handle);
        flock($handle, LOCK_UN);
        fclose($handle);

        return $this->decode($json) ?? [];
    }

    /**
     * Порівнює файл із таблицею reviews: кількість записів і набір їхніх ID.
     *
     * @return array{db: int, file: int, match: bool}
     */
    public function compare(): array
    {
        $records = $this->read();
        $fileIds = array_map('intval', array_column($records, 'id'));
        $dbIds = array_map('intval', Review::find()->select('id')->column());
        sort($fileIds);
        sort($dbIds);

        return [
            'db' => count($dbIds),
            'file' => count($records),
            'match' => count($records) === count($dbIds) && $fileIds === $dbIds,
        ];
    }

    /**
     * Переписує файл усіма відгуками з бази. Повертає false, якщо записати не вдалося.
     */
    public function sync(): bool
    {
        FileHelper::createDirectory(dirname($this->path));

        $handle = fopen($this->path, 'c+');
        if ($handle === false) {
            Yii::error("Не вдалося відкрити {$this->path}", __METHOD__);
            return false;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                Yii::error("Не вдалося заблокувати {$this->path}", __METHOD__);
                return false;
            }

            $old = (string) stream_get_contents($handle);
            if ($old !== '' && $this->decode($old) === null) {
                Yii::warning("Файл {$this->path} пошкоджений, копію збережено у .bak", __METHOD__);
                file_put_contents($this->path . '.bak', $old);
            }

            $json = json_encode(
                $this->loadFromDb(),
                JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
            );

            ftruncate($handle, 0);
            rewind($handle);
            $written = fwrite($handle, $json) === strlen($json);
            fflush($handle);

            return $written;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    private function decode(string $json): ?array
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    private function loadFromDb(): array
    {
        return array_map(
            static fn(Review $review): array => [
                'id' => (int) $review->id,
                'post_id' => (int) $review->post_id,
                'author_name' => $review->author_name,
                'rating' => (int) $review->rating,
                'content' => $review->content,
                'moderation_status' => $review->moderation_status,
                'created_at' => $review->created_at,
            ],
            Review::find()->orderBy(['id' => SORT_ASC])->all(),
        );
    }
}
