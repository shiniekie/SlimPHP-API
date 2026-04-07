<?php

declare(strict_types=1);

use App\Application\Actions\User\ListUsersAction;
use App\Application\Actions\User\ViewUserAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Interfaces\RouteCollectorProxyInterface as Group;

return function (App $app) {

    $app->options('/{routes:.*}', function (Request $request, Response $response) {
        return $response;
    });

    $app->get('/', function (Request $request, Response $response) {
        $response->getBody()->write('Hello world!');
        return $response;
    });

    // ✅ TEST DB
    $app->get('/test-db', function (Request $request, Response $response) {
        require __DIR__ . '/db.php';

        if (isset($pdo)) {
            $response->getBody()->write("DB Connected!");
        } else {
            $response->getBody()->write("DB Failed!");
        }

        return $response;
    });

    // ✅ PHP INFO
    $app->get('/phpinfo', function (Request $request, Response $response) {
        ob_start();
        phpinfo();
        $output = ob_get_clean();

        $response->getBody()->write($output);
        return $response;
    });

    //  REGISTER API 
   $app->post('/api/register', function ($request, $response) {
    $data = $request->getParsedBody();

    include __DIR__ . '/db.php';

    $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->execute([
        $data['username'],
        password_hash($data['password'], PASSWORD_DEFAULT)
    ]);

    $response->getBody()->write(json_encode([
        "message" => "User registered successfully"
    ]));

    return $response->withHeader('Content-Type', 'application/json');
});
      //  LOGIN API 
    $app->post('/api/login', function ($request, $response) {
    $data = $request->getParsedBody();

    include __DIR__ . '/db.php';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$data['username']]);
    $user = $stmt->fetch();

    if ($user && password_verify($data['password'], $user['password'])) {
        $msg = "Login successful";
    } else {
        $msg = "Invalid username or password";
    }

    $response->getBody()->write(json_encode([
        "message" => $msg
    ]));

    return $response->withHeader('Content-Type', 'application/json');
});

        //LOGOUT API
    $app->post('/api/logout', function ($request, $response) {

    $response->getBody()->write(json_encode([
        "message" => "Logged out successfully"
    ]));

    return $response->withHeader('Content-Type', 'application/json');
    });

       //CREATE ACCOUNT
       $app->post('/api/account', function ($request, $response) {
    $data = $request->getParsedBody();

    include __DIR__ . '/db.php';

    $stmt = $pdo->prepare("INSERT INTO accounts (site, username, password) VALUES (?, ?, ?)");
    $stmt->execute([
        $data['site'],
        $data['username'],
        $data['password']
    ]);

    $response->getBody()->write(json_encode([
        "message" => "Account created"
    ]));

    return $response->withHeader('Content-Type', 'application/json');
    });

    //GET ALL ACCOUNTS
    $app->get('/api/account', function ($request, $response) {

    include __DIR__ . '/db.php';

    $stmt = $pdo->query("SELECT * FROM accounts");
   $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response->getBody()->write(json_encode($data));
    return $response->withHeader('Content-Type', 'application/json');
     });

        // GET BY ID
    $app->get('/api/account/{id}', function ($request, $response, $args) {

    require __DIR__ . '/db.php';

    $stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ?");
    $stmt->execute([$args['id']]); // ✅ EXECUTE

    $data = $stmt->fetch(PDO::FETCH_ASSOC); // ✅ ONLY ONCE

    if (!$data) {
        $response->getBody()->write(json_encode([
            "message" => "Account not found"
        ]));
    } else {
        $response->getBody()->write(json_encode($data));
    }

    return $response->withHeader('Content-Type', 'application/json');
});

        // UPDATE ACCOUNT
    $app->put('/api/account', function ($request, $response) {

    $data = $request->getParsedBody();

    include __DIR__ . '/db.php';

    $stmt = $pdo->prepare("UPDATE accounts SET site=?, username=?, password=? WHERE id=?");
    $stmt->execute([
        $data['site'],
        $data['username'],
        $data['password'],
        $data['id']
    ]);

    $response->getBody()->write(json_encode([
        "message" => "Account updated"
    ]));

    return $response->withHeader('Content-Type', 'application/json');
    });

        // DELETE ACCOUNT
    $app->delete('/api/account', function ($request, $response) {

    $data = $request->getParsedBody();

    include __DIR__ . '/db.php';

    $stmt = $pdo->prepare("DELETE FROM accounts WHERE id=?");
    $stmt->execute([$data['id']]);

    $response->getBody()->write(json_encode([
        "message" => "Account deleted"
    ]));

    return $response->withHeader('Content-Type', 'application/json');
    });

    // USERS GROUP (OPTIONAL TEMPLATE)
    $app->group('/users', function (Group $group) {
        $group->get('', ListUsersAction::class);
        $group->get('/{id}', ViewUserAction::class);
    });

};