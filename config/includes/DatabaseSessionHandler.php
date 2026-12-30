<?php
declare(strict_types=1);

final class DatabaseSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;
    private ?string $lockName = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->lockName === null) {
            return true;
        }

        $statement = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
        $statement->execute([$this->lockName]);
        $released = (int)$statement->fetchColumn() === 1;
        if ($released) {
            $this->lockName = null;
        }

        return $released;
    }

    public function read(string $id): string|false
    {
        $this->lockName = 'sms_' . substr(hash('sha256', $id), 0, 60);
        $lock = $this->pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lock->execute([$this->lockName]);

        if ((int)$lock->fetchColumn() !== 1) {
            $this->lockName = null;
            throw new RuntimeException('Unable to acquire the database session lock.');
        }

        $statement = $this->pdo->prepare(
            'SELECT session_data
             FROM app_sessions
             WHERE session_id = ? AND last_activity >= ?'
        );
        $statement->execute([$id, time() - (int)ini_get('session.gc_maxlifetime')]);
        $data = $statement->fetchColumn();

        if (is_string($data)) {
            $update = $this->pdo->prepare(
                'UPDATE app_sessions
                 SET last_activity = ?
                 WHERE session_id = ?'
            );
            $update->execute([time(), $id]);
            return $data;
        }

        return '';
    }

    public function write(string $id, string $data): bool
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO app_sessions (session_id, session_data, last_activity)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
                session_data = VALUES(session_data),
                last_activity = VALUES(last_activity)'
        );
        $statement->bindValue(1, $id, PDO::PARAM_STR);
        $statement->bindValue(2, $data, PDO::PARAM_LOB);
        $statement->bindValue(3, time(), PDO::PARAM_INT);
        $statement->execute();

        return true;
    }

    public function destroy(string $id): bool
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM app_sessions WHERE session_id = ?'
        );
        $statement->execute([$id]);

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM app_sessions WHERE last_activity < ?'
        );
        $statement->execute([time() - $max_lifetime]);

        return $statement->rowCount();
    }
}
