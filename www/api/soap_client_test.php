<?php
require_once '../session_config.php'; 


try {
    $client = new SoapClient(null, [
        'location' => 'http://localhost/api/soap_server.php',
        'uri' => 'http://localhost/api/soap_server.php',
        'trace' => 1,
        'exceptions' => true,
        'cache_wsdl' => WSDL_CACHE_NONE
    ]);
    
    echo "<h2>Тестирование SOAP API</h2>";

    echo "<h3>Пользователи:</h3>";

    echo "<h4>Все пользователи:</h4>";
    $users = $client->getAllUsers();
    print_r($users);

    echo "<h4>Создание нового пользователя:</h4>";
    $newUser = $client->createUser("testuser", "password123");
    print_r($newUser);

    if (isset($newUser->id)) {
        echo "<h4>Получить пользователя по ID:</h4>";
        $user = $client->getUserById($newUser->id);
        print_r($user);
    }

    echo "<h3>Вещи:</h3>";

    echo "<h4>Все вещи:</h4>";
    $items = $client->getAllItems();
    print_r($items);

    echo "<h4>Создание новой вещи:</h4>";
    $newItem = $client->createItem("Тестовая вещь", 5000.00, "pledged", "Описание тестовой вещи");
    print_r($newItem);

    if (isset($newItem->id)) {
        echo "<h4>Получить вещь по ID:</h4>";
        $item = $client->getItemById($newItem->id);
        print_r($item);
    }

} catch (SoapFault $e) {
    echo "Ошибка SOAP: " . $e->getMessage();
}
?>