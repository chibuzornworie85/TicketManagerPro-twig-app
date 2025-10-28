<?php
require_once __DIR__ . '/../vendor/autoload.php';

$loader = new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates');
$twig = new \Twig\Environment($loader);

session_start();

// --- Determine current route ---
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$page = $_GET['page'] ?? null;

// Normalize route
$route = $page ?: trim($path, '/'); // handles both /login and ?page=login
if ($route === '') $route = 'landing'; // default route

switch ($route) {
  case 'login':
    echo $twig->render('login.twig');
    break;

  case 'signup':
    echo $twig->render('signup.twig');
    break;

  case 'dashboard':
    $tickets = $_SESSION['tickets'] ?? [];

    $stats = [
      'total' => count($tickets),
      'open' => count(array_filter($tickets, fn($t) => $t['status'] === 'open')),
      'inProgress' => count(array_filter($tickets, fn($t) => $t['status'] === 'in_progress')),
      'closed' => count(array_filter($tickets, fn($t) => $t['status'] === 'closed')),
    ];

    echo $twig->render('dashboard.twig', ['stats' => $stats]);
    break;

  case 'tickets':
    $_SESSION['tickets'] ??= [];

    // Save or update ticket
    if (isset($_POST['save_ticket'])) {
      $id = $_POST['edit_id'] ?: uniqid('ticket_');
      $ticket = [
        'id' => $id,
        'title' => trim($_POST['title']),
        'description' => trim($_POST['description']),
        'status' => $_POST['status'] ?? 'open',
      ];

      $found = false;
      foreach ($_SESSION['tickets'] as &$t) {
        if ($t['id'] === $id) {
          $t = $ticket;
          $found = true;
          break;
        }
      }
      if (!$found) $_SESSION['tickets'][] = $ticket;
    }

    // Delete
    if (isset($_POST['delete_ticket'])) {
      $_SESSION['tickets'] = array_values(array_filter(
        $_SESSION['tickets'],
        fn($t) => $t['id'] !== $_POST['delete_ticket']
      ));
    }

    // Edit
    $form = [];
    $edit_id = null;
    if (isset($_POST['edit_ticket'])) {
      $edit_id = $_POST['edit_ticket'];
      foreach ($_SESSION['tickets'] as $t) {
        if ($t['id'] === $edit_id) {
          $form = $t;
          break;
        }
      }
    }

    echo $twig->render('tickets.twig', [
      'tickets' => $_SESSION['tickets'],
      'form' => $form,
      'edit_id' => $edit_id,
    ]);
    break;

  default:
    echo $twig->render('landing.twig');
    break;
}
