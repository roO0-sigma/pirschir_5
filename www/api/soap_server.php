<?php
require_once '../session_config.php'; 


class PawnshopSOAPService
{
    private $pdo;
    public function __construct()
    {
        $host = $_ENV['DB_HOST'] ?? 'mysql';
        $db   = $_ENV['DB_NAME'] ?? 'pawnshop';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? 'rootpass123';
        $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка подключения к БД: " . $e->getMessage());
        }
    }

    // === Методы для работы с Users ===

    public function getAllUsers()
    {
        try {
            $stmt = $this->pdo->query("SELECT id, username FROM users");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка получения пользователей: " . $e->getMessage());
        }
    }

    public function getUserById($id)
    {
        try {
            $stmt = $this->pdo->prepare("SELECT id, username FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new SoapFault("Client", "Пользователь не найден");
            }

            return $user;
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка получения пользователя: " . $e->getMessage());
        }
    }

    public function createUser($username, $password)
    {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $result = $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка создания пользователя: " . $e->getMessage());
        }
    }

    public function updateUser($id, $username, $password = null)
    {
        try {
            if ($password) {
                $stmt = $this->pdo->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
                $result = $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                $stmt = $this->pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
                $result = $stmt->execute([$username, $id]);
            }

            if ($stmt->rowCount() === 0) {
                throw new SoapFault("Client", "Пользователь не найден");
            }

            return ['success' => true];
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка обновления пользователя: " . $e->getMessage());
        }
    }

    public function deleteUser($id)
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
            $result = $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                throw new SoapFault("Client", "Пользователь не найден");
            }

            return ['success' => true];
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка удаления пользователя: " . $e->getMessage());
        }
    }

    // === Методы для работы с Items ===

    public function getAllItems()
    {
        try {
            $stmt = $this->pdo->query("SELECT * FROM items");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка получения вещей: " . $e->getMessage());
        }
    }

    public function getItemById($id)
    {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM items WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                throw new SoapFault("Client", "Вещь не найдена");
            }

            return $item;
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка получения вещи: " . $e->getMessage());
        }
    }

    public function createItem($name, $value, $status = 'pledged', $description = null)
    {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO items (name, value, status, description) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$name, $value, $status, $description]);
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка создания вещи: " . $e->getMessage());
        }
    }

    public function updateItem($id, $name = null, $value = null, $status = null, $description = null)
    {
        try {
            $updates = [];
            $params = [];
            if ($name !== null) {
                $updates[] = "name = ?";
                $params[] = $name;
            }
            if ($value !== null) {
                $updates[] = "value = ?";
                $params[] = $value;
            }
            if ($status !== null) {
                $updates[] = "status = ?";
                $params[] = $status;
            }
            if ($description !== null) {
                $updates[] = "description = ?";
                $params[] = $description;
            }

            if (empty($updates)) {
                throw new SoapFault("Client", "Нет данных для обновления");
            }

            $params[] = $id;
            $sql = "UPDATE items SET " . implode(", ", $updates) . " WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute($params);

            if ($stmt->rowCount() === 0) {
                throw new SoapFault("Client", "Вещь не найдена");
            }

            return ['success' => true];
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка обновления вещи: " . $e->getMessage());
        }
    }

    public function deleteItem($id)
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM items WHERE id = ?");
            $result = $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                throw new SoapFault("Client", "Вещь не найдена");
            }

            return ['success' => true];
        } catch (PDOException $e) {
            throw new SoapFault("Server", "Ошибка удаления вещи: " . $e->getMessage());
        }
    }
}

// WSDL
if (isset($_GET['wsdl'])) {
    header('Content-Type: application/xml');
    readfile(__DIR__ . '/soap.wsdl');
    exit;
}

// POST-запрос обработка SOAP
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $server = new SoapServer(null, [
        'uri' => 'http://localhost/api/soap_server.php',
        'location' => 'http://localhost/api/soap_server.php',
        'encoding' => 'utf-8',
        'soap_version' => SOAP_1_1,
        'cache_wsdl' => WSDL_CACHE_NONE
    ]);

    $server->setClass('PawnshopSOAPService');
    $server->handle();
} else {
    echo "<h2>SOAP-сервис ломбарда</h2>";
    echo "<p>WSDL: <a href='?wsdl'>http://localhost:8080/api/soap_server.php?wsdl</a></p>";
    echo "<p>Доступные методы: getAllItems, getItemById, createItem, updateItem, deleteItem, getAllUsers, getUserById, createUser, updateUser, deleteUser</p>";
}
?>