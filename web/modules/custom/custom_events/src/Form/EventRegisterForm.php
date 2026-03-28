<?php

namespace Drupal\custom_events\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\node\Entity\Node;
use Symfony\Component\DependencyInjection\ContainerInterface;

class EventRegisterForm extends FormBase {

  public function __construct(
    protected Connection $database,
    protected AccountProxyInterface $currentUser
  ) {}

  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('database'),
      $container->get('current_user')
    );
  }

  public function getFormId(): string {
    return 'event_register_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, $node = NULL): array {
    if (is_numeric($node)) {
      $node = Node::load($node);
    }

    if (!$node || $node->bundle() !== 'event') {
      $this->messenger()->addError($this->t('Evento no válido.'));
      return $form;
    }

    $form['event_id'] = [
      '#type' => 'hidden',
      '#value' => $node->id(),
    ];

    $form['event_title'] = [
      '#type' => 'markup',
      '#markup' => '<h2>' . $this->t('Registrarse para: @title', ['@title' => $node->getTitle()]) . '</h2>',
    ];

    $already = $this->database->select('custom_event_registrations', 'r')
      ->fields('r', ['id'])
      ->condition('event_id', $node->id())
      ->condition('user_id', $this->currentUser->id())
      ->execute()
      ->fetchField();

    if ($already) {
      $form['message'] = [
        '#type' => 'markup',
        '#markup' => '<p>' . $this->t('Ya estás registrado en este evento.') . '</p>',
      ];
      return $form;
    }

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Registrarse'),
    ];

    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $event_id = $form_state->getValue('event_id');

    $this->database->insert('custom_event_registrations')
      ->fields([
        'event_id' => $event_id,
        'user_id'  => $this->currentUser->id(),
        'created'  => \Drupal::time()->getRequestTime(),
      ])
      ->execute();

    $this->messenger()->addStatus($this->t('Te has registrado exitosamente en este evento.'));
    $form_state->setRedirect('entity.node.canonical', ['node' => $event_id]);
  }

}