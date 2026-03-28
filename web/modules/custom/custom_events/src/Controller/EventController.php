<?php

namespace Drupal\custom_events\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\node\Entity\Node;
use Symfony\Component\DependencyInjection\ContainerInterface;

class EventController extends ControllerBase {

  public function __construct(
    protected Connection $database,
    EntityTypeManagerInterface $entityTypeManager,
    AccountProxyInterface $currentUser,
    protected TimeInterface $time
  ) {
    $this->entityTypeManager = $entityTypeManager;
    $this->currentUser = $currentUser;
  }

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('database'),
      $container->get('entity_type.manager'),
      $container->get('current_user'),
      $container->get('datetime.time')
    );
  }

  private function formatDate(?string $date): string {
    if (!$date) return '';
    $months = [
      '01' => 'enero', '02' => 'febrero', '03' => 'marzo',
      '04' => 'abril', '05' => 'mayo', '06' => 'junio',
      '07' => 'julio', '08' => 'agosto', '09' => 'septiembre',
      '10' => 'octubre', '11' => 'noviembre', '12' => 'diciembre',
    ];
    [$year, $month, $day] = explode('-', $date);
    return ltrim($day, '0') . ' de ' . $months[$month] . ' de ' . $year;
  }

  public function listEvents(): array {
    $storage = $this->entityTypeManager->getStorage('node');

    $query = $storage->getQuery()
      ->condition('type', 'event')
      ->condition('status', 1)
      ->sort('created', 'DESC')
      ->accessCheck(TRUE);

    $nids = $query->execute();
    $nodes = $storage->loadMultiple($nids);

    $user_id = $this->currentUser->id();
    $registered_events = [];

    if ($user_id) {
      $result = $this->database->select('custom_event_registrations', 'r')
        ->fields('r', ['event_id'])
        ->condition('user_id', $user_id)
        ->execute()
        ->fetchCol();
      $registered_events = $result ?: [];
    }

    $events = [];
    foreach ($nodes as $node) {
      $count = $this->database->select('custom_event_registrations', 'r')
        ->condition('event_id', $node->id())
        ->countQuery()
        ->execute()
        ->fetchField();

      $events[] = [
        'id'              => $node->id(),
        'title'           => $node->getTitle(),
        'description'     => $node->get('field_event_description')->value,
        'date'            => $this->formatDate($node->get('field_event_date')->value),
        'country'         => $node->get('field_event_country')->value,
        'registered'      => (int) $count,
        'user_registered' => in_array($node->id(), $registered_events),
        'user_logged_in'  => $this->currentUser->isAuthenticated(),
      ];
    }

    return [
      '#theme' => 'custom_events_list',
      '#events' => $events,
      '#cache' => ['max-age' => 0],
    ];
  }

  public function eventDetail($node): array {
    if (is_numeric($node)) {
      $node = Node::load($node);
    }

    if (!$node || $node->bundle() !== 'event') {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    $user_id = $this->currentUser->id();
    $event_id = $node->id();

    $count = $this->database->select('custom_event_registrations', 'r')
      ->condition('event_id', $event_id)
      ->countQuery()
      ->execute()
      ->fetchField();

    $already = $this->database->select('custom_event_registrations', 'r')
      ->fields('r', ['id'])
      ->condition('event_id', $event_id)
      ->condition('user_id', $user_id)
      ->execute()
      ->fetchField();

    return [
      '#theme' => 'custom_event_detail',
      '#event' => [
        'id'              => $event_id,
        'title'           => $node->getTitle(),
        'description'     => $node->get('field_event_description')->value,
        'date'            => $this->formatDate($node->get('field_event_date')->value),
        'country'         => $node->get('field_event_country')->value,
        'registered'      => (int) $count,
        'user_registered' => (bool) $already,
        'user_logged_in'  => $this->currentUser->isAuthenticated(),
      ],
      '#cache' => ['max-age' => 0],
    ];
  }

  public function registerAjax($node): \Symfony\Component\HttpFoundation\JsonResponse {
    if (is_numeric($node)) {
      $node = Node::load($node);
    }

    if (!$node || $node->bundle() !== 'event') {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success' => false,
        'message' => 'Evento no válido.',
      ], 400);
    }

    $user_id = $this->currentUser->id();
    $event_id = $node->id();

    $already = $this->database->select('custom_event_registrations', 'r')
      ->fields('r', ['id'])
      ->condition('event_id', $event_id)
      ->condition('user_id', $user_id)
      ->execute()
      ->fetchField();

    if ($already) {
      return new \Symfony\Component\HttpFoundation\JsonResponse([
        'success'            => false,
        'already_registered' => true,
        'message'            => 'Ya estás registrado en este evento.',
      ]);
    }

    $this->database->insert('custom_event_registrations')
      ->fields([
        'event_id' => $event_id,
        'user_id'  => $user_id,
        'created'  => $this->time->getRequestTime(),
      ])
      ->execute();

    $count = $this->database->select('custom_event_registrations', 'r')
      ->condition('event_id', $event_id)
      ->countQuery()
      ->execute()
      ->fetchField();

    return new \Symfony\Component\HttpFoundation\JsonResponse([
      'success' => true,
      'message' => '¡Te has registrado exitosamente!',
      'count'   => (int) $count,
    ]);
  }

}