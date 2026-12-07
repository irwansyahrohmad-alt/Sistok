<?php
/**
 * Penyimpan sesi PHP di database (tabel "sessions").
 * Dipakai bila SESSION_DRIVER=database, mis. di hosting serverless seperti Vercel
 * yang tidak menyimpan file sesi antar request.
 *
 * Tabel dibuat otomatis saat pertama kali dibutuhkan, tapi sebaiknya jalankan
 * database/migrasi_serverless.sql agar RLS Supabase juga ikut aktif.
 */
class DbSessionHandler implements SessionHandlerInterface
{
    private $pdo;
    private $driver;
    private $lifetime;

    public function __construct(PDO $pdo, $driver, $lifetime)
    {
        $this->pdo      = $pdo;
        $this->driver   = $driver;
        $this->lifetime = (int)$lifetime;
    }

    #[\ReturnTypeWillChange]
    public function open($path, $name)
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function close()
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function read($id)
    {
        $stmt = $this->jalankan(
            'SELECT data FROM sessions WHERE id = :id AND last_activity > :batas',
            ['id' => $id, 'batas' => time() - $this->lifetime]
        );
        $data = $stmt->fetchColumn();
        if ($data === false || $data === null) {
            return '';
        }
        $decoded = base64_decode($data, true);
        return $decoded === false ? '' : $decoded;
    }

    #[\ReturnTypeWillChange]
    public function write($id, $data)
    {
        $params = ['id' => $id, 'data' => base64_encode($data), 'waktu' => time()];

        if ($this->driver === 'pgsql') {
            $sql = 'INSERT INTO sessions (id, data, last_activity) VALUES (:id, :data, :waktu)
                    ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, last_activity = EXCLUDED.last_activity';
        } else {
            $sql = 'INSERT INTO sessions (id, data, last_activity) VALUES (:id, :data, :waktu)
                    ON DUPLICATE KEY UPDATE data = VALUES(data), last_activity = VALUES(last_activity)';
        }
        $this->jalankan($sql, $params);
        return true;
    }

    #[\ReturnTypeWillChange]
    public function destroy($id)
    {
        $this->jalankan('DELETE FROM sessions WHERE id = :id', ['id' => $id]);
        return true;
    }

    #[\ReturnTypeWillChange]
    public function gc($max_lifetime)
    {
        $stmt = $this->jalankan('DELETE FROM sessions WHERE last_activity < :batas', ['batas' => time() - $this->lifetime]);
        return $stmt->rowCount();
    }

    /**
     * Jalankan query; jika tabel sessions belum ada, buat lalu ulangi sekali.
     */
    private function jalankan($sql, array $params)
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            // 42P01 = tabel tidak ada (PostgreSQL), 42S02 = tabel tidak ada (MySQL)
            if (!in_array($e->getCode(), ['42P01', '42S02'], true)) {
                throw $e;
            }
            $this->buatTabel();
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        }
    }

    private function buatTabel()
    {
        if ($this->driver === 'pgsql') {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS sessions (
                id VARCHAR(128) PRIMARY KEY,
                data TEXT NOT NULL,
                last_activity BIGINT NOT NULL
            )');
            $this->pdo->exec('ALTER TABLE sessions ENABLE ROW LEVEL SECURITY');
        } else {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS sessions (
                id VARCHAR(128) PRIMARY KEY,
                data TEXT NOT NULL,
                last_activity BIGINT NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        }
    }
}
