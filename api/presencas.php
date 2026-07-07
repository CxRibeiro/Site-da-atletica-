<?php
declare(strict_types=1);

const BASE_DIR = __DIR__ . DIRECTORY_SEPARATOR . '..';
const DATA_DIR = BASE_DIR . DIRECTORY_SEPARATOR . 'data';
const UPLOADS_DIR = BASE_DIR . DIRECTORY_SEPARATOR . 'uploads';
const DB_PATH = DATA_DIR . DIRECTORY_SEPARATOR . 'presencas.db';
const MAX_IMAGE_BYTES = 4 * 1024 * 1024;
const MAX_REQUEST_BYTES = 7 * 1024 * 1024;

try {
    initializeStorage();

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($method === 'GET') {
        handleListAttendees();
    }

    if ($method === 'POST') {
        handleCreateAttendee();
    }

    sendJson(405, ['error' => 'Metodo nao permitido.']);
} catch (InvalidArgumentException $exception) {
    sendJson(400, ['error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    sendJson(500, ['error' => 'Erro interno ao processar a requisicao.']);
}

function initializeStorage(): void
{
    if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0777, true) && !is_dir(DATA_DIR)) {
        throw new RuntimeException('Nao foi possivel criar a pasta de dados.');
    }

    if (!is_dir(UPLOADS_DIR) && !mkdir(UPLOADS_DIR, 0777, true) && !is_dir(UPLOADS_DIR)) {
        throw new RuntimeException('Nao foi possivel criar a pasta de uploads.');
    }

    $connection = getConnection();
    $connection->exec(
        'CREATE TABLE IF NOT EXISTS presencas (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            evento TEXT NOT NULL,
            nome_completo TEXT NOT NULL,
            telefone TEXT NOT NULL,
            matricula TEXT,
            foto_path TEXT,
            created_at TEXT NOT NULL
        )'
    );
}

function getConnection(): PDO
{
    $connection = new PDO('sqlite:' . DB_PATH);
    $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $connection;
}

function handleListAttendees(): void
{
    $evento = trim((string) ($_GET['evento'] ?? ''));
    $connection = getConnection();

    if ($evento !== '') {
        $statement = $connection->prepare(
            'SELECT id, evento, nome_completo, telefone, matricula, foto_path, created_at
             FROM presencas
             WHERE evento = :evento
             ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['evento' => $evento]);
        $rows = $statement->fetchAll();
    } else {
        $rows = $connection->query(
            'SELECT id, evento, nome_completo, telefone, matricula, foto_path, created_at
             FROM presencas
             ORDER BY created_at DESC, id DESC'
        )->fetchAll();
    }

    $attendees = array_map('serializeAttendee', $rows);
    $withPhoto = 0;

    foreach ($attendees as $attendee) {
        if ($attendee['tem_foto']) {
            $withPhoto++;
        }
    }

    sendJson(200, [
        'evento' => $evento,
        'presencas' => $attendees,
        'estatisticas' => [
            'total' => count($attendees),
            'com_foto' => $withPhoto,
            'sem_foto' => count($attendees) - $withPhoto,
        ],
    ]);
}

function handleCreateAttendee(): void
{
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);

    if ($contentLength <= 0) {
        sendJson(400, ['error' => 'Nenhum dado foi enviado.']);
    }

    if ($contentLength > MAX_REQUEST_BYTES) {
        sendJson(413, ['error' => 'O envio ficou grande demais. Reduza a foto e tente novamente.']);
    }

    $rawBody = file_get_contents('php://input');

    if ($rawBody === false || $rawBody === '') {
        sendJson(400, ['error' => 'Nenhum dado foi enviado.']);
    }

    $payload = json_decode($rawBody, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        sendJson(400, ['error' => 'Formato de envio invalido.']);
    }

    if (!is_array($payload)) {
        sendJson(400, ['error' => 'O corpo da requisicao precisa ser um objeto JSON.']);
    }

    $evento = trim((string) ($payload['evento'] ?? ''));
    $nomeCompleto = trim((string) ($payload['nome_completo'] ?? ''));
    $telefone = trim((string) ($payload['telefone'] ?? ''));
    $matricula = trim((string) ($payload['matricula'] ?? ''));
    $fotoDataUrl = $payload['foto_data_url'] ?? null;

    if ($evento === '' || $nomeCompleto === '' || $telefone === '') {
        sendJson(400, ['error' => 'Evento, nome completo e telefone sao obrigatorios.']);
    }

    if (stringLength($nomeCompleto) > 120 || stringLength($telefone) > 40 || stringLength($matricula) > 40) {
        sendJson(400, ['error' => 'Um dos campos ficou maior do que o permitido.']);
    }

    $fotoPath = savePhoto(is_string($fotoDataUrl) ? $fotoDataUrl : null);
    $createdAt = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);

    $connection = getConnection();
    $statement = $connection->prepare(
        'INSERT INTO presencas (evento, nome_completo, telefone, matricula, foto_path, created_at)
         VALUES (:evento, :nome_completo, :telefone, :matricula, :foto_path, :created_at)'
    );
    $statement->execute([
        'evento' => $evento,
        'nome_completo' => $nomeCompleto,
        'telefone' => $telefone,
        'matricula' => $matricula !== '' ? $matricula : null,
        'foto_path' => $fotoPath,
        'created_at' => $createdAt,
    ]);

    $attendeeId = (int) $connection->lastInsertId();
    $attendeeStatement = $connection->prepare(
        'SELECT id, evento, nome_completo, telefone, matricula, foto_path, created_at
         FROM presencas
         WHERE id = :id'
    );
    $attendeeStatement->execute(['id' => $attendeeId]);
    $attendee = $attendeeStatement->fetch();

    sendJson(201, [
        'message' => 'Presenca confirmada com sucesso.',
        'presenca' => serializeAttendee($attendee ?: []),
    ]);
}

function savePhoto(?string $dataUrl): ?string
{
    if ($dataUrl === null || trim($dataUrl) === '') {
        return null;
    }

    if (!preg_match('/^data:(image\/(?:jpeg|png|webp));base64,(.+)$/s', $dataUrl, $matches)) {
        throw new InvalidArgumentException('A foto precisa estar em JPG, PNG ou WEBP.');
    }

    $mimeType = $matches[1];
    $encodedData = $matches[2];
    $imageBytes = base64_decode($encodedData, true);

    if ($imageBytes === false) {
        throw new InvalidArgumentException('Nao foi possivel ler a foto enviada.');
    }

    if (strlen($imageBytes) > MAX_IMAGE_BYTES) {
        throw new InvalidArgumentException('A foto precisa ter no maximo 4 MB.');
    }

    if ($mimeType === 'image/jpeg') {
        $extension = '.jpg';
    } elseif ($mimeType === 'image/png') {
        $extension = '.png';
    } elseif ($mimeType === 'image/webp') {
        $extension = '.webp';
    } else {
        throw new InvalidArgumentException('A foto precisa estar em JPG, PNG ou WEBP.');
    }

    $filename = 'presenca-' . bin2hex(random_bytes(16)) . $extension;
    $relativePath = 'uploads/' . $filename;
    $destination = BASE_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $filename;

    if (file_put_contents($destination, $imageBytes) === false) {
        throw new RuntimeException('Nao foi possivel salvar a foto enviada.');
    }

    return $relativePath;
}

function serializeAttendee(array $row): array
{
    $fotoPath = trim((string) ($row['foto_path'] ?? ''));
    $hasPhoto = false;

    if ($fotoPath !== '') {
        $absolutePhotoPath = BASE_DIR . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $fotoPath);
        $hasPhoto = is_file($absolutePhotoPath);
    }

    return [
        'id' => isset($row['id']) ? (int) $row['id'] : 0,
        'evento' => (string) ($row['evento'] ?? ''),
        'nome_completo' => (string) ($row['nome_completo'] ?? ''),
        'telefone' => (string) ($row['telefone'] ?? ''),
        'matricula' => (string) ($row['matricula'] ?? ''),
        'foto_url' => $hasPhoto ? str_replace('\\', '/', $fotoPath) : null,
        'tem_foto' => $hasPhoto,
        'created_at' => (string) ($row['created_at'] ?? ''),
    ];
}

function stringLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value);
    }

    return strlen($value);
}

function sendJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
